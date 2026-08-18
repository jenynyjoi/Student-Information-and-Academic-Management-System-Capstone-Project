<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LibraryMaterial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The catalog — accessioning a copy and taking one out of circulation.
 *
 * Deliberately small. This module is about accountability and clearance, not
 * cataloguing: there is no MARC record, no subject headings, no acquisitions
 * workflow, because none of that bears on whether a learner may be signed off.
 *
 * `replacement_value` is the one field here that matters downstream, and it is
 * nullable on purpose. A copy with no value recorded can still be declared
 * lost; the learner owes the book, and the school does not have a peso figure
 * asserted on its behalf that nobody approved.
 */
class LibraryMaterialController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'accession_no' => ['required', 'string', 'max:40', 'unique:library_materials,accession_no'],
            'title' => ['required', 'string', 'max:200'],
            'author' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:60'],
            'replacement_value' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        $material = LibraryMaterial::create($data + ['status' => LibraryMaterial::AVAILABLE]);

        AuditLog::record(
            'Library accessioned '.$material->accession_no.' — '.$material->title,
            $material->accession_no,
            'library',
        );

        return LibraryPortalController::fresh($request, $material->title.' accessioned as '.$material->accession_no.'.');
    }

    public function update(Request $request, LibraryMaterial $material): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'author' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:60'],
            'replacement_value' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        $material->forceFill($data)->save();

        AuditLog::record(
            'Library updated catalog entry '.$material->accession_no,
            $material->accession_no,
            'library',
        );

        return LibraryPortalController::fresh($request, $material->accession_no.' updated.');
    }

    /**
     * Take a copy out of circulation, or bring one back in.
     *
     * Refused while the copy is on loan: a learner is holding it, and marking
     * it withdrawn would leave a live obligation pointing at a material the
     * catalog says the school no longer lends.
     */
    public function updateStatus(Request $request, LibraryMaterial $material): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([LibraryMaterial::AVAILABLE, LibraryMaterial::WITHDRAWN])],
        ]);

        if ($material->status === LibraryMaterial::ON_LOAN) {
            throw ValidationException::withMessages([
                'status' => $material->accession_no.' is out with a learner. Take it back in first.',
            ]);
        }

        $was = $material->statusLabel();
        $material->forceFill(['status' => $data['status']])->save();

        AuditLog::record(
            'Library moved '.$material->accession_no.' from '.$was.' to '.$material->statusLabel(),
            $material->accession_no,
            'library',
        );

        return LibraryPortalController::fresh($request, $material->accession_no.' — '.$material->statusLabel().'.');
    }
}
