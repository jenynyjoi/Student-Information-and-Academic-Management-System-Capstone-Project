<?php

namespace App\Http\Controllers\Escalations;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ClearanceEscalation;
use App\Models\Student;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * The department side of the escalation channel: raising a request, and saying
 * afterwards that the approval was used.
 *
 * Shared by every office that can need School Head authority rather than
 * duplicated into each portal, because the request is the same object whoever
 * raises it — and because one implementation is the only way the School Head's
 * queue can be sure every request carries the same fields.
 *
 * **AN OFFICE MAY ONLY RAISE ITS OWN KINDS.** `mmsc.school_head.escalation_kinds`
 * names the department behind every kind, and this controller refuses anything
 * else. Without that check the escalation channel would be a way for the Library
 * to ask for a tuition arrangement — a decision about money it does not handle,
 * dressed up as a request — and the boundaries the rest of the system enforces
 * would have a hole in them exactly where authority is highest.
 *
 * **ONE OPEN REQUEST PER LEARNER PER KIND.** Otherwise a department that hears
 * nothing back files the same waiver four times and the School Head reads the
 * same hardship letter four times, which is how a real one stops being read.
 */
class EscalationRequestController extends Controller
{
    public function store(Request $request, Student $student): JsonResponse
    {
        $department = (string) $request->user()->role;
        $allowed = ClearanceEscalation::kindsFor($department);

        if ($allowed === []) {
            throw ValidationException::withMessages([
                'kind' => 'Your office has no exceptions it may raise to the School Head.',
            ]);
        }

        $data = $request->validate([
            'kind' => ['required', 'string', 'in:'.implode(',', array_keys($allowed))],
            'reason' => ['required', 'string', 'min:20', 'max:2000'],
            'amount' => ['nullable', 'integer', 'min:0'],
            'origin' => ['nullable', 'string', 'max:40'],
            'origin_id' => ['nullable', 'integer'],
            'attachment' => [
                'nullable', 'file', 'mimes:pdf,jpg,jpeg,png',
                'max:'.(int) config('mmsc.school_head.attachment_max_kb', 5120),
            ],
        ], [
            'kind.in' => 'That exception belongs to another office. Each department may only raise its own.',
            'reason.min' => 'Give the School Head enough to decide on — a request they cannot weigh is one they '
                .'have to come back and ask about.',
        ]);

        $kind = $allowed[$data['kind']];
        $carriesMoney = (bool) ($kind['money'] ?? false);

        if ($carriesMoney && ! array_key_exists('amount', $data)) {
            throw ValidationException::withMessages([
                'amount' => 'This exception carries a peso figure — say what it is.',
            ]);
        }

        $open = $student->escalations()
            ->where('kind', $data['kind'])
            ->where('status', ClearanceEscalation::PENDING)
            ->first();

        if ($open !== null) {
            throw ValidationException::withMessages([
                'kind' => $open->reference.' is already with the School Head for this learner and is awaiting a '
                    .'decision. Raise a new one only once that has been answered.',
            ]);
        }

        $path = null;
        $originalName = null;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');

            // Private disk. These carry a family's circumstances — a hardship
            // letter, a medical certificate — and never go to public storage.
            $path = $file->store('escalations/'.$student->id, 'local');
            $originalName = $file->getClientOriginalName();
        }

        $escalation = ClearanceEscalation::create([
            'reference' => ClearanceEscalation::generateReference(),
            'student_id' => $student->id,
            'academic_year' => $student->academic_year,
            'department' => $department,
            'kind' => $data['kind'],
            'title' => $kind['label'],
            'amount' => $carriesMoney ? ($data['amount'] ?? null) : null,
            'reason' => $data['reason'],
            'origin' => $data['origin'] ?? null,
            'origin_id' => $data['origin_id'] ?? null,
            'attachment_path' => $path,
            'attachment_original_name' => $originalName,
            'status' => ClearanceEscalation::PENDING,
            'requested_by' => $request->user()->id,
            'requested_at' => now(),
        ]);

        AuditLog::record(
            'Exception raised to the School Head — '.$escalation->reference.' · '.$escalation->kindLabel()
                .($carriesMoney && $escalation->amount !== null ? ', '.$escalation->amountLabel() : ''),
            $student->student_no.' — '.$student->fullName(),
            'clearance',
        );

        RealtimeSync::schoolHead([RealtimeSync::SCHOOL_HEAD_ESCALATIONS]);

        return response()->json([
            'ok' => true,
            'message' => $escalation->reference.' raised to the School Head. '
                .'The obligation stands until it is decided.',
            'escalation' => [
                'reference' => $escalation->reference,
                'status' => $escalation->status,
                'status_label' => $escalation->statusLabel(),
            ],
        ]);
    }

    /**
     * The raising office confirming it has applied an approved exception.
     *
     * Kept explicit rather than inferred, because "approved" and "applied" are
     * genuinely different states and the School Head's queue needs to show the
     * gap between them: an authorisation nobody acted on is a learner still
     * held, with a decision already made that would have released them.
     */
    public function markActed(Request $request, ClearanceEscalation $escalation): JsonResponse
    {
        abort_unless($escalation->department === $request->user()->role, 403);

        if (! $escalation->isApproved()) {
            throw ValidationException::withMessages([
                'escalation' => 'Only an approved exception can be marked as applied. This one is '
                    .strtolower($escalation->statusLabel()).'.',
            ]);
        }

        if ($escalation->acted_at !== null) {
            throw ValidationException::withMessages([
                'escalation' => 'This authorisation has already been applied.',
            ]);
        }

        $escalation->forceFill(['acted_at' => now()])->save();

        AuditLog::record(
            'School Head authorisation applied — '.$escalation->reference.' · '.$escalation->kindLabel(),
            $escalation->student->student_no.' — '.$escalation->student->fullName(),
            'clearance',
        );

        RealtimeSync::schoolHead([RealtimeSync::SCHOOL_HEAD_ESCALATIONS]);

        return response()->json([
            'ok' => true,
            'message' => $escalation->reference.' marked as applied.',
        ]);
    }

    /**
     * The raising office reading back its own attachment.
     *
     * Scoped to the department that filed it — the Library has no reason to read
     * a hardship letter the Canteen collected, and the School Head has their own
     * route for the same file.
     */
    public function attachment(Request $request, ClearanceEscalation $escalation)
    {
        abort_unless($escalation->department === $request->user()->role, 403);

        abort_if(
            blank($escalation->attachment_path) || ! Storage::disk('local')->exists($escalation->attachment_path),
            404,
        );

        return Storage::disk('local')->response(
            $escalation->attachment_path,
            $escalation->attachment_original_name ?: 'supporting-document',
        );
    }

    /**
     * What an office may raise, and what it already has open on a learner.
     *
     * Read by each department portal so the request form offers only that
     * office's own kinds rather than the whole list — the server refuses the
     * rest anyway, but a form that offers a choice it will reject is a bad form.
     */
    public function options(Request $request, Student $student): JsonResponse
    {
        $department = (string) $request->user()->role;

        return response()->json([
            'kinds' => collect(ClearanceEscalation::kindsFor($department))
                ->map(fn (array $k, string $key) => [
                    'key' => $key,
                    'label' => $k['label'],
                    'money' => (bool) ($k['money'] ?? false),
                ])
                ->values()->all(),

            'open' => $student->escalations()
                ->where('department', $department)
                ->where('status', ClearanceEscalation::PENDING)
                ->get()
                ->map(fn (ClearanceEscalation $e) => [
                    'reference' => $e->reference,
                    'kind' => $e->kind,
                    'kind_label' => $e->kindLabel(),
                    'amount_label' => $e->amountLabel(),
                ])->all(),

            // Approved but not yet applied — the office's own to-do, and the
            // reason SchoolHeadPortalController::ownedStudent is not involved
            // here: this is the department's view of its own requests.
            'approved' => $student->escalations()
                ->where('department', $department)
                ->where('status', ClearanceEscalation::APPROVED)
                ->whereNull('acted_at')
                ->get()
                ->map(fn (ClearanceEscalation $e) => [
                    'id' => $e->id,
                    'reference' => $e->reference,
                    'kind_label' => $e->kindLabel(),
                    'amount_label' => $e->amountLabel(),
                    'decided_by' => $e->decidedBy?->name,
                    'decision_reason' => $e->decision_reason,
                ])->all(),
        ]);
    }
}
