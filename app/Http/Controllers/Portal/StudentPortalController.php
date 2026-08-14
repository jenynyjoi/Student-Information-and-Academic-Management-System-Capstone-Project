<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Support\FamilyPortalPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The learner's own view of their record.
 *
 * A `student` login resolves to exactly one learner — `students.user_id` — and
 * this controller never accepts a student id from the request. There is nothing
 * to authorise beyond "is this your account", because there is no way to ask
 * for anybody else's record in the first place.
 */
class StudentPortalController extends Controller
{
    public function index(Request $request): View
    {
        $student = self::studentFor($request);

        return view('portal.student', [
            'record' => $student ? FamilyPortalPresenter::payload($student, 'student') : null,
        ]);
    }

    /**
     * The learner behind the signed-in account, or null.
     *
     * Null is a real state, not an error: an account can exist before the
     * student record is linked (the Admin Portal can create one by hand), and
     * the portal renders an explanatory empty state rather than a 500.
     */
    public static function studentFor(Request $request): ?Student
    {
        return Student::query()
            ->with(['section.adviser', 'clearances', 'correctionRequests', 'transferRequests'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->first();
    }
}
