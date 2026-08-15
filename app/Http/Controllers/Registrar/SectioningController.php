<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Section;
use App\Models\Student;
use App\Support\ClassRosterPresenter;
use App\Support\PdfRenderer;
use App\Support\RealtimeSync;
use App\Support\SectioningPresenter;
use App\Support\Sf1Exporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class sectioning: putting enrolled learners into sections, then finalizing.
 *
 * Three rules run through everything here.
 *
 * A learner may only join a section of their own grade and strand — the UI
 * won't offer a mismatch, and the server refuses one anyway.
 *
 * Sectioning is a DRAFT until the Registrar finalizes it, and nothing outside
 * this office may see a draft placement. Finalizing is what publishes.
 *
 * Finalizing is gated on the school's own capacity rules. An under-filled
 * section is a staffing decision the school has to take deliberately, not
 * something to discover after the class lists have gone out — so the block is
 * on the server, and the reason travels with it.
 */
class SectioningController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'grade_level' => ['required', 'string', 'max:30'],
            'strand' => ['nullable', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1', 'max:80'],
            'min_students' => ['nullable', 'integer', 'min:1', 'max:80'],
            'adviser_id' => ['nullable', 'exists:users,id'],
        ]);

        $year = $this->academicYear();

        $exists = Section::where('academic_year', $year)
            ->where('grade_level', $validated['grade_level'])
            ->where('name', $validated['name'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'A section by that name already exists for '.$validated['grade_level'].'.',
            ]);
        }

        $section = Section::create($validated + ['academic_year' => $year]);

        $this->log('Created section '.$section->displayName());

        return $this->fresh('Section created');
    }

    /**
     * Edit a section's name, capacity or adviser.
     *
     * Grade level is deliberately not editable here: it decides which learners
     * the section can hold, so changing it from an edit dialog would silently
     * invalidate every placement already made. That belongs to the sectioning
     * workflow — dissolve and rebuild — not to a text field.
     */
    public function update(Request $request, Section $section): JsonResponse
    {
        $this->assertDraft($section);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:60'],
            'capacity' => ['sometimes', 'integer', 'min:1', 'max:80'],
            'min_students' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:80'],
            'adviser_id' => ['sometimes', 'nullable', 'exists:users,id'],
        ]);

        $assigned = $section->students()->count();

        // Capacity may not be cut below the learners already in the room.
        if (isset($validated['capacity']) && $validated['capacity'] < $assigned) {
            throw ValidationException::withMessages([
                'capacity' => "Capacity cannot be lower than the number of students currently assigned to this section ({$assigned}).",
            ]);
        }

        if (isset($validated['name']) && $validated['name'] !== $section->name) {
            $clash = Section::where('academic_year', $section->academic_year)
                ->where('grade_level', $section->grade_level)
                ->where('name', $validated['name'])
                ->whereKeyNot($section->id)
                ->exists();

            if ($clash) {
                throw ValidationException::withMessages([
                    'name' => 'A section by that name already exists for '.$section->grade_level.'.',
                ]);
            }
        }

        $previousName = $section->displayName();
        $previousAdviser = $section->adviser?->name ?? 'Unassigned';
        $previousCapacity = $section->capacity;

        $section->forceFill($validated)->save();
        $section->refresh()->load('adviser');

        // An advisory is a person's responsibility for a class of children.
        // Who handed it over, and when, is its own audit entry rather than a
        // line inside a generic "section updated".
        if (array_key_exists('adviser_id', $validated)) {
            $newAdviser = $section->adviser?->name ?? 'Unassigned';

            if ($newAdviser !== $previousAdviser) {
                $this->log(
                    "Section adviser changed for {$section->displayName()}: {$previousAdviser} → {$newAdviser}",
                    'warning'
                );
            }
        }

        $changes = [];

        if ($section->displayName() !== $previousName) {
            $changes[] = "renamed {$previousName} → {$section->displayName()}";
        }

        if ($section->capacity !== $previousCapacity) {
            $changes[] = "capacity {$previousCapacity} → {$section->capacity}";
        }

        if ($changes !== []) {
            $this->log('Updated section '.$section->displayName().' — '.implode(', ', $changes));
        }

        return $this->fresh('Section updated');
    }

    public function destroy(Section $section): JsonResponse
    {
        $this->assertDraft($section);

        $name = $section->displayName();

        // Its learners are not deleted, only returned to the unassigned pool.
        $returned = $section->students()->update(['section_id' => null]);
        $section->delete();

        $this->log("Dissolved section {$name} — {$returned} learner(s) returned to unassigned", 'warning');

        return $this->fresh(
            "{$name} dissolved — its learners are back in the unassigned pool",
            [RealtimeSync::STUDENT_RECORDS]
        );
    }

    /**
     * Dissolve an undersized section and move its learners straight into
     * another one, rather than dropping them back in the pool to be re-placed
     * by hand.
     *
     * Offered as a resolution when finalization is blocked, which is exactly
     * when the Registrar knows where those learners should go.
     */
    public function dissolveAndMerge(Request $request, Section $section): JsonResponse
    {
        $this->assertDraft($section);

        $validated = $request->validate([
            'into_section_id' => ['required', 'integer', 'exists:sections,id'],
        ]);

        /** @var Section $target */
        $target = Section::with('students')->findOrFail($validated['into_section_id']);

        if ($target->id === $section->id) {
            throw ValidationException::withMessages([
                'into_section_id' => 'Choose a different section to merge into.',
            ]);
        }

        $this->assertDraft($target);

        $learners = $section->students()->get();

        foreach ($learners as $student) {
            if (! $target->accepts($student)) {
                throw ValidationException::withMessages([
                    'into_section_id' => $student->fullName().' cannot join '.$target->displayName()
                        .' — a learner may only be placed in a section of their own grade and strand.',
                ]);
            }
        }

        $room = $target->capacity - $target->students->count();

        if ($learners->count() > $room) {
            throw ValidationException::withMessages([
                'into_section_id' => $target->displayName().' has room for '.$room.' more, not '.$learners->count()
                    .'. Raise its capacity first, or merge into a different section.',
            ]);
        }

        $name = $section->displayName();

        DB::transaction(function () use ($section, $target, $learners) {
            Student::whereIn('id', $learners->pluck('id'))->update(['section_id' => $target->id]);
            $section->delete();
        });

        $this->log(
            "Merged {$name} into {$target->displayName()} — {$learners->count()} learner(s) moved, section dissolved",
            'warning'
        );

        return $this->fresh(
            "{$name} merged into {$target->displayName()}",
            [RealtimeSync::STUDENT_RECORDS]
        );
    }

    /**
     * Assign one or more learners to a section.
     *
     * Silently skipping a mismatch would leave the Registrar thinking a
     * learner moved when they didn't, so a wrong grade/strand is an error,
     * and over-capacity is refused outright rather than partially applied.
     */
    public function assign(Request $request, Section $section): JsonResponse
    {
        $this->assertDraft($section);

        $validated = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ]);

        $students = Student::whereIn('id', $validated['student_ids'])->get();

        foreach ($students as $student) {
            if (! $section->accepts($student)) {
                throw ValidationException::withMessages([
                    'student_ids' => $student->fullName().' is '.$student->grade_level
                        .($student->strand ? ' '.strtoupper($student->strand) : '')
                        .' and cannot join '.$section->displayName().'.',
                ]);
            }
        }

        $room = $section->capacity - $section->students()->count();

        if ($students->count() > $room) {
            throw ValidationException::withMessages([
                'student_ids' => $section->displayName().' has room for '.$room.' more, not '.$students->count().'.',
            ]);
        }

        DB::transaction(fn () => Student::whereIn('id', $students->pluck('id'))
            ->update(['section_id' => $section->id]));

        $this->log($students->count().' learner(s) assigned to '.$section->displayName());

        return $this->fresh(
            $students->count().' learner(s) assigned to '.$section->displayName(),
            [RealtimeSync::STUDENT_RECORDS]
        );
    }

    /** Return a learner to the unassigned pool. */
    public function unassign(Student $student): JsonResponse
    {
        if ($student->section && $student->section->is_finalized) {
            throw ValidationException::withMessages([
                'student' => 'Sectioning is finalized — moving a learner now needs the section reopened, or a Section Transfer request.',
            ]);
        }

        $from = $student->section?->displayName();
        $student->forceFill(['section_id' => null])->save();

        $this->log($student->fullName().' removed from '.($from ?? 'their section'));

        return $this->fresh(
            $student->fullName().' returned to the unassigned pool',
            [RealtimeSync::STUDENT_RECORDS]
        );
    }

    /**
     * Even out the learners across sections that share a grade and strand.
     *
     * Offered as the remedy when finalization is blocked by an undersized
     * section. Only shuffles within a matching group, so nobody ever lands in
     * a section for a grade or strand that isn't theirs.
     */
    public function rebalance(): JsonResponse
    {
        $year = $this->academicYear();

        $groups = Section::with('students')
            ->where('academic_year', $year)
            ->where('is_finalized', false)
            ->get()
            ->groupBy(fn (Section $s) => $s->grade_level.'|'.($s->strand ?? ''));

        $moved = 0;

        DB::transaction(function () use ($groups, &$moved) {
            foreach ($groups as $group) {
                if ($group->count() < 2) {
                    continue;
                }

                $learners = $group->flatMap->students->values();
                $perSection = intdiv($learners->count(), $group->count());
                $remainder = $learners->count() % $group->count();
                $cursor = 0;

                foreach ($group as $i => $section) {
                    // The first few sections absorb the remainder, so the split
                    // never leaves a learner unplaced.
                    $take = $perSection + ($i < $remainder ? 1 : 0);
                    $slice = $learners->slice($cursor, $take);
                    $cursor += $take;

                    foreach ($slice as $student) {
                        if ($student->section_id !== $section->id) {
                            $student->forceFill(['section_id' => $section->id])->save();
                            $moved++;
                        }
                    }
                }
            }
        });

        $this->log("Auto-balanced sections — {$moved} learner(s) moved");

        return $this->fresh(
            $moved
                ? "Auto-Balance applied — {$moved} learner(s) moved"
                : 'Sections are already evenly balanced',
            $moved ? [RealtimeSync::STUDENT_RECORDS] : []
        );
    }

    /**
     * DRAFT → FINALIZED.
     *
     * This is the moment a placement stops being provisional and starts being
     * the class a child is in, so every blocking warning has to be gone first.
     * The gate is re-derived here rather than trusted from the request — a
     * replayed call cannot finalize a board the screen had blocked.
     */
    public function finalize(Request $request): JsonResponse
    {
        $year = $this->academicYear();

        $sections = Section::with('students')->where('academic_year', $year)->get();

        $unassigned = Student::where('academic_year', $year)
            ->whereNull('section_id')
            ->whereIn('enrollment_status', [Student::TEMPORARILY_ENROLLED, Student::OFFICIALLY_ENROLLED])
            ->get();

        $blockers = SectioningPresenter::blockers($sections, $unassigned);

        if ($blockers['blocked']) {
            throw ValidationException::withMessages([
                'sectioning' => $this->blockerMessage($blockers),
            ]);
        }

        $count = Section::where('academic_year', $year)->update([
            'is_finalized' => true,
            'finalized_at' => now(),
            'finalized_by' => $request->user()->id,
        ]);

        $this->log("Sectioning finalized for {$year} — {$count} section(s) published to Teacher, Student and Parent portals");

        return $this->fresh(
            'Sectioning finalized — sections are now official and visible to advisers and families',
            [RealtimeSync::STUDENT_RECORDS]
        );
    }

    /**
     * FINALIZED → DRAFT.
     *
     * Reopening is not an undo: the roster has already gone out, and families
     * have already read it. It is allowed, because a real correction sometimes
     * has to happen — but it is a deliberate act with its own audit entry, and
     * the sections leave the downstream portals again while it lasts.
     */
    public function reopen(Request $request): JsonResponse
    {
        $year = $this->academicYear();

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Give a reason — reopening changes official placements that have already been published.',
        ]);

        $finalized = Section::where('academic_year', $year)->where('is_finalized', true)->count();

        if ($finalized === 0) {
            throw ValidationException::withMessages([
                'sectioning' => 'Sectioning is already a draft.',
            ]);
        }

        Section::where('academic_year', $year)->update([
            'is_finalized' => false,
            'finalized_at' => null,
            'finalized_by' => null,
        ]);

        $this->log(
            "Sectioning reopened for {$year} — {$finalized} section(s) withdrawn from downstream portals — {$validated['reason']}",
            'warning'
        );

        return $this->fresh(
            'Sectioning reopened — sections are drafts again and no longer visible downstream',
            [RealtimeSync::STUDENT_RECORDS]
        );
    }

    /* ------------------------------------------------------------------
     | The class roster — the same one Student Records opens
     |----------------------------------------------------------------- */

    public function roster(Section $section): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'roster' => ClassRosterPresenter::payload($section),
            'merge_targets' => $this->mergeTargets($section),
        ]);
    }

    /** DepEd School Form 1, written into DepEd's own workbook. */
    public function exportSf1(Section $section): Response
    {
        $section->load('students');

        try {
            $bytes = Sf1Exporter::render($section);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['export' => $e->getMessage()]);
        }

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.ms-excel',
            'Content-Disposition' => 'attachment; filename="'.Sf1Exporter::filename($section).'"',
        ]);
    }

    /** The printable class roster. Rendered to PDF when Chromium is available. */
    public function exportRoster(Section $section)
    {
        $roster = ClassRosterPresenter::payload($section);

        $html = view('registrar.class-roster', [
            'roster' => $roster,
            'school' => config('mmsc.school.name'),
            'academicYear' => $section->academic_year,
        ])->render();

        $pdf = PdfRenderer::render($html);

        if ($pdf === null) {
            // Same degradation as the E-Application sheet: without Chromium the
            // printable page is served instead of failing the download.
            return response($html, 200, ['Content-Type' => 'text/html']);
        }

        $slug = preg_replace('/[^A-Za-z0-9]+/', '-', $section->displayName());

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Class-Roster-'.trim((string) $slug, '-').'.pdf"',
        ]);
    }

    /* ------------------------------------------------------------------ */

    /**
     * Sections this one could legitimately be merged into — same grade, same
     * strand, still a draft, and with room.
     *
     * @return array<int, array<string, mixed>>
     */
    private function mergeTargets(Section $section): array
    {
        return Section::with('students')
            ->where('academic_year', $section->academic_year)
            ->where('grade_level', $section->grade_level)
            ->where('strand', $section->strand)
            ->where('is_finalized', false)
            ->whereKeyNot($section->id)
            ->get()
            ->map(fn (Section $s) => [
                'id' => $s->id,
                'name' => $s->displayName(),
                'room' => $s->capacity - $s->students->count(),
                'fits' => ($s->capacity - $s->students->count()) >= $section->students()->count(),
            ])
            ->values()
            ->all();
    }

    /** @param  array<string, mixed>  $blockers */
    private function blockerMessage(array $blockers): string
    {
        if ($blockers['no_sections']) {
            return 'There are no sections to finalize yet.';
        }

        if ($blockers['unassigned_count'] > 0) {
            return $blockers['unassigned_count'].' enrolled learner(s) still have no section. Assign them before finalizing.';
        }

        $count = count($blockers['undersized']);

        return $count." section(s) do not meet the school's capacity criteria. "
            .'Run Auto-Balance, dissolve and merge them, or fix the placements by hand.';
    }

    private function assertDraft(Section $section): void
    {
        if ($section->is_finalized) {
            throw ValidationException::withMessages([
                'section' => 'This section is finalized and has been published to the Teacher, Student and Parent portals. Reopen sectioning to change it.',
            ]);
        }
    }

    private function academicYear(): string
    {
        return config('mmsc.academic_year', '2026-2027');
    }

    private function log(string $action, string $severity = 'info'): void
    {
        AuditLog::record($action, 'Sectioning · '.$this->academicYear(), 'sectioning', $severity);
    }

    /**
     * Every mutating action in this controller returns through here — the
     * one place a real-time sync trigger belongs. `$extraTopics` covers
     * finalize/reopen, whose effect on `officialSection()` reaches into
     * Student Records too, not just this screen.
     *
     * @param  array<int, string>  $extraTopics
     */
    private function fresh(?string $message = null, array $extraTopics = []): JsonResponse
    {
        RealtimeSync::registrar([RealtimeSync::SECTIONING, ...$extraTopics]);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'sectioning' => SectioningPresenter::payload($this->academicYear()),
        ]);
    }
}
