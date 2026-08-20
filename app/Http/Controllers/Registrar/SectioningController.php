<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Section;
use App\Models\Student;
use App\Support\AcademicTerm;
use App\Support\ClassRosterPresenter;
use App\Support\PdfRenderer;
use App\Support\RealtimeSync;
use App\Support\SectioningPresenter;
use App\Support\Sf1Exporter;
use App\Support\Strand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
    /**
     * Create a section under the active school year.
     *
     * The school year is never taken from the request — it comes from
     * `mmsc.academic_year`, so a section cannot be filed under a year the
     * Registrar mistyped or a stale tab still had open.
     *
     * Every refusal below is keyed to the field it belongs to, because a
     * form that reports "validation failed" at the top and leaves the
     * Registrar to find which of five inputs is wrong is a form that gets
     * abandoned.
     */
    public function store(Request $request): JsonResponse
    {
        /*
         * MMSC class sizes are 20 to 30. The floor is deliberately the same
         * number as `min_students` — the roster a section must *reach* before
         * sectioning can be finalized — and is derived from it rather than
         * merely configured alongside it. A capacity below that floor would
         * create a section that could never be finalized however full it got,
         * which is a dead end the Registrar would only discover at the end of
         * the exercise.
         */
        $floor = (int) config('mmsc.sectioning.min_students', 20);
        $min = max((int) config('mmsc.sectioning.capacity_min', 1), $floor);
        $max = max($min, (int) config('mmsc.sectioning.capacity_max', 80));

        $validated = $request->validate([
            'grade_level' => ['required', 'string', Rule::in(self::gradeLevels())],
            // Long enough for DepEd's longhand and for a combined
            // "ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS";
            // Strand::normalise() reduces whatever arrives to the code.
            'strand' => ['nullable', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:60'],
            'adviser_id' => ['nullable', 'exists:users,id'],
            'capacity' => ['required', 'integer', 'min:'.$min, 'max:'.$max],
        ], [
            'grade_level.required' => 'Choose a grade level.',
            'grade_level.in' => 'MMSC runs Grade 1 to Grade 12.',
            'name.required' => 'Give the section a name.',
            'capacity.required' => 'Set a capacity limit.',
            'capacity.integer' => 'The capacity limit must be a whole number.',
            'capacity.min' => self::capacityFloorMessage($min, $floor),
            'capacity.max' => 'The capacity limit cannot exceed '.$max.'.',
        ]);

        $validated['name'] = trim($validated['name']);
        $strand = $this->sectionStrand($validated['grade_level'], $validated['strand'] ?? null);
        $year = $this->academicYear();

        /*
         * Uniqueness is per (year, grade, strand) — not per (year, grade).
         * "Grade 11 — A" can legitimately exist once under STEM and once under
         * HUMSS, and refusing the second would force the school to invent a
         * name to work around the system.
         *
         * Compared in PHP rather than in SQL because both sides need
         * normalising: a row written before strand codes existed holds `stem`,
         * the new one holds `STEM`, and a column comparison would call them
         * different and let a real duplicate through.
         */
        $duplicate = Section::query()
            ->where('academic_year', $year)
            ->where('grade_level', $validated['grade_level'])
            ->get()
            ->contains(fn (Section $existing) => Strand::matches($existing->strand, $strand)
                && mb_strtolower(trim($existing->name)) === mb_strtolower($validated['name']));

        if ($duplicate) {
            throw ValidationException::withMessages([
                'name' => 'A section called "'.$validated['name'].'" already exists for '
                    .$validated['grade_level'].($strand ? ' '.$strand : '').' this school year.',
            ]);
        }

        $section = Section::create([
            'academic_year' => $year,
            'grade_level' => $validated['grade_level'],
            'strand' => $strand,
            'name' => $validated['name'],
            'adviser_id' => $validated['adviser_id'] ?? null,
            'capacity' => $validated['capacity'],
        ]);

        $this->log('Created section '.$section->displayName()
            .' (capacity '.$section->capacity
            .($section->adviser_id ? ', adviser '.$section->adviser?->name : ', no adviser yet').')');

        return $this->fresh('Section created successfully.');
    }

    /**
     * The strand a section is actually created under.
     *
     * Required from Grade 11 up and refused below it — the two halves of the
     * same rule. Elementary and Junior High do not stream, so a strand there is
     * either a mis-click or a value that would quietly stop every learner in
     * that grade from being placeable.
     */
    private function sectionStrand(string $gradeLevel, ?string $strand): ?string
    {
        if (! AcademicTerm::isTermBased($gradeLevel)) {
            return null;
        }

        $code = Strand::normalise($strand);

        if ($code === null) {
            throw ValidationException::withMessages([
                'strand' => 'Senior High sections are created per strand — choose one. '
                    .'MMSC offers '.implode(', ', Strand::codes()).'.',
            ]);
        }

        return $code;
    }

    /**
     * Why a capacity is too low.
     *
     * When the finalize minimum is the number doing the work, the refusal says
     * so — "at least 20" on its own leaves the Registrar to wonder where that
     * came from, and the answer (a smaller section could never be finalized)
     * is the part they can act on.
     */
    private static function capacityFloorMessage(int $min, int $floor): string
    {
        return $floor >= $min
            ? 'The capacity limit must be at least '.$min
                .' — a section cannot be finalized until it reaches '.$floor.' learners.'
            : 'The capacity limit must be at least '.$min.'.';
    }

    /** Grade 1 to Grade 12. MMSC has no Kinder. */
    private static function gradeLevels(): array
    {
        return collect(range(1, 12))->map(fn (int $n) => 'Grade '.$n)->all();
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

        /*
         * The same bounds the create form uses, except the floor comes from
         * *this* section's own finalize minimum rather than the school-wide
         * one — a section carrying a deliberate `min_students` override for a
         * small strand cohort may legitimately be sized to match it.
         */
        $floor = $section->minimumStudents();
        $min = max((int) config('mmsc.sectioning.capacity_min', 1), $floor);
        $max = max($min, (int) config('mmsc.sectioning.capacity_max', 30));

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:60'],
            'capacity' => ['sometimes', 'integer', 'min:'.$min, 'max:'.$max],
            'min_students' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:'.$max],
            'adviser_id' => ['sometimes', 'nullable', 'exists:users,id'],
        ], [
            'capacity.integer' => 'The capacity limit must be a whole number.',
            'capacity.min' => self::capacityFloorMessage($min, $floor),
            'capacity.max' => 'The capacity limit cannot exceed '.$max.'.',
        ]);

        $assigned = $section->students()->count();

        // Capacity may not be cut below the learners already in the room.
        if (isset($validated['capacity']) && $validated['capacity'] < $assigned) {
            throw ValidationException::withMessages([
                'capacity' => "Capacity cannot be lower than the number of students currently assigned to this section ({$assigned}).",
            ]);
        }

        if (isset($validated['name']) && $validated['name'] !== $section->name) {
            // Scoped to the strand as well, and compared normalised, exactly
            // as store() does — "Grade 11 — A" is a legitimate name under both
            // STEM and HUMSS, and a bare grade+name check would refuse the
            // rename of one because the other exists.
            $clash = Section::where('academic_year', $section->academic_year)
                ->where('grade_level', $section->grade_level)
                ->whereKeyNot($section->id)
                ->get()
                ->contains(fn (Section $other) => Strand::matches($other->strand, $section->strand)
                    && mb_strtolower(trim($other->name)) === mb_strtolower(trim($validated['name'])));

            if ($clash) {
                throw ValidationException::withMessages([
                    'name' => 'A section called "'.$validated['name'].'" already exists for '
                        .$section->grade_level.($section->strand ? ' '.$section->strand : '').' this school year.',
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

        $this->log("Deleted section {$name} — {$returned} learner(s) returned to unassigned", 'warning');

        return $this->fresh(
            $returned > 0
                ? "{$name} deleted — {$returned} learner(s) returned to the unassigned pool"
                : "{$name} deleted",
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

        /*
         * Say exactly why, per learner. A refusal that reads "cannot be
         * assigned" leaves the Registrar guessing between a wrong grade, a
         * wrong strand, a full room and a finalized board — four problems with
         * four different remedies. Section::rejectionReason() names the one
         * they actually have.
         */
        $refusals = $students
            ->map(fn (Student $student) => $section->rejectionReason($student))
            ->filter()
            ->values();

        if ($refusals->isNotEmpty()) {
            throw ValidationException::withMessages([
                'student_ids' => $refusals->take(3)->implode(' ')
                    .($refusals->count() > 3 ? ' (and '.($refusals->count() - 3).' more.)' : ''),
            ]);
        }

        // Capacity is checked once for the batch as well as per learner: three
        // learners can each fit individually into a section with two places
        // left, and assigning them together must not overfill it.
        $room = $section->remainingCapacity();

        if ($students->count() > $room) {
            throw ValidationException::withMessages([
                'student_ids' => $section->displayName().' has '.$room.' place'.($room === 1 ? '' : 's')
                    .' left and you are assigning '.$students->count().'. Raise its capacity limit above '
                    .$section->capacity.', or split the group across another '.$section->grade_level.' section.',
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
        $this->notifyAdvisers();

        return response()->json([
            'ok' => true,
            'message' => $message,
            'sectioning' => SectioningPresenter::payload($this->academicYear()),
        ]);
    }

    /**
     * Tell the Class Advisers their rosters may have moved.
     *
     * Fanned out per *section*, never per learner: a school has a handful of
     * sections and several hundred learners, and `SyncBroadcast` is
     * `ShouldBroadcastNow` — one synchronous HTTP call to Reverb each. Per
     * learner, a single finalize would fire hundreds inside one request, which
     * is exactly the cost the family-side bulk actions already avoid.
     *
     * Sent on every sectioning mutation rather than only on finalize, because
     * assigning a learner into an already-finalized section changes a live
     * roster just as much as publishing one does.
     */
    private function notifyAdvisers(): void
    {
        $sections = Section::query()
            ->with('adviser')
            ->where('academic_year', $this->academicYear())
            ->whereNotNull('adviser_id')
            ->get();

        RealtimeSync::advisersOf($sections, [
            RealtimeSync::ADVISER_ROSTER,
            RealtimeSync::ADVISER_CLEARANCE,
        ]);
    }
}
