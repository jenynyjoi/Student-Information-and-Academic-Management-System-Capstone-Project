<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DataCorrectionRequest;
use App\Models\Student;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A family raising a correction against a locked field.
 *
 * Serves both portals — a student and a parent file the identical ticket, and
 * the only difference is how the learner is resolved. The rules are enforced
 * here rather than in the modal, because the modal is a convenience and this is
 * the boundary: the form disables a field with an open ticket, and this refuses
 * one regardless of what the request body claims.
 */
class CorrectionRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $validated = $request->validate([
            'field_key' => ['required', 'string', Rule::in(array_keys(DataCorrectionRequest::FIELDS))],
            'requested_value' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            // Mandatory, and mandatory here rather than only in the browser:
            // a correction to a DepEd-matched field without evidence is not a
            // request the Registrar can act on.
            'document' => [
                'required', 'file',
                'mimes:'.implode(',', DataCorrectionRequest::ALLOWED_MIMES),
                'max:'.DataCorrectionRequest::MAX_UPLOAD_KB,
            ],
        ], [
            'document.required' => 'A supporting document (PSA Birth Certificate or a government ID) is required.',
            'reason.min' => 'Please explain the correction in a little more detail.',
        ]);

        $fieldKey = $validated['field_key'];

        // One open ticket per field. Without this a family can file the same
        // correction five times while waiting, and the Registrar reviews the
        // same PSA certificate five times.
        if (in_array($fieldKey, DataCorrectionRequest::openFieldKeys($student), true)) {
            throw ValidationException::withMessages([
                'field_key' => 'You already have a request awaiting review for '.DataCorrectionRequest::FIELDS[$fieldKey]['label'].'.',
            ]);
        }

        $current = DataCorrectionRequest::currentValue($student, $fieldKey);

        if (trim((string) $current) === trim($validated['requested_value'])) {
            throw ValidationException::withMessages([
                'requested_value' => 'That is what the record already says — there is nothing to correct.',
            ]);
        }

        // Private disk: these are PSA birth certificates and government IDs.
        $file = $request->file('document');
        $path = $file->store('correction-requests/'.$student->id, 'local');

        $correction = DataCorrectionRequest::create([
            'student_id' => $student->id,
            'requested_by' => $request->user()->id,
            'requester_role' => $request->user()->role,
            'requester_name' => $request->user()->name,
            'field_key' => $fieldKey,
            'current_value' => $current,
            'requested_value' => $validated['requested_value'],
            'reason' => $validated['reason'],
            'document_path' => $path,
            'document_name' => $file->getClientOriginalName(),
            'document_mime' => $file->getClientMimeType(),
            'document_size' => $file->getSize(),
            'status' => DataCorrectionRequest::PENDING,
        ]);

        AuditLog::record(
            'Correction requested — '.$correction->fieldLabel().' for '.$student->fullName(),
            $student->student_no,
            'records',
            'info'
        );

        RealtimeSync::registrar([RealtimeSync::CORRECTIONS]);
        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return response()->json([
            'ok' => true,
            'message' => 'Your request has been sent to the Registrar\'s Office for review.',
            'request_id' => $correction->id,
        ]);
    }

    /**
     * The learner this request is about.
     *
     * A student account resolves to itself and ignores any id in the body; a
     * parent account must name a child, and it is checked against their own
     * linkage rather than taken at face value.
     */
    private function resolveStudent(Request $request): Student
    {
        if ($request->user()->role === 'parent') {
            $request->validate(['student_id' => ['required', 'integer']]);

            return ParentPortalController::childFor($request, $request->integer('student_id'));
        }

        $student = StudentPortalController::studentFor($request);

        if ($student === null) {
            throw ValidationException::withMessages([
                'student' => 'Your learner record is not linked to this account yet. Please contact the Registrar\'s Office.',
            ]);
        }

        return $student;
    }

    /**
     * The family's own copy of what they uploaded.
     *
     * Scoped to their own tickets — the file lives on the private disk and is
     * only ever served through a check that the caller is the one who filed it,
     * or a Registrar reviewing it through their own route.
     */
    public function download(Request $request, DataCorrectionRequest $correction)
    {
        $owns = $request->user()->role === 'parent'
            ? $correction->student->parent_user_id === $request->user()->id
            : $correction->student->user_id === $request->user()->id;

        abort_unless($owns, 404);

        abort_unless(Storage::disk('local')->exists($correction->document_path), 404);

        return Storage::disk('local')->download($correction->document_path, $correction->document_name);
    }
}
