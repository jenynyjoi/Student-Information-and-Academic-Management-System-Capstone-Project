<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Support\FamilyNotificationFeed;
use App\Support\FamilyPortalPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The guardian's view, across every child linked to their account.
 *
 * One parent keeps one login no matter how many children they have at MMSC —
 * the enroller reuses an existing account rather than issuing a second — so
 * this is genuinely a list, and the child switcher is the portal's central
 * control rather than a decoration. Every screen reads the *active* child.
 *
 * The linkage is `students.parent_user_id`, and it is the only thing that
 * decides which records this account may see. A child id arriving in a request
 * is always re-checked against it ({@see childFor()}) rather than trusted.
 */
class ParentPortalController extends Controller
{
    public function index(Request $request): View
    {
        $children = self::childrenFor($request);

        return view('portal.parent', array_merge(self::payload($children, $request->user()), [
            'activeChildId' => $children->first()?->id,
        ]));
    }

    /**
     * The switcher list plus every child's full record payload, sent at once
     * rather than fetched per switch — a guardian has a handful of children,
     * not a page of them, so the switcher can afford to feel instant. Shared
     * by {@see index()} and `FamilySyncController` so a background refetch
     * can never return a different shape than the page that seeded it.
     *
     * @param  Collection<int, Student>  $children
     * @return array<string, mixed>
     */
    public static function payload(Collection $children, ?User $viewer = null): array
    {
        $notifications = $viewer ? FamilyNotificationFeed::for($viewer) : [];
        $notificationCount = $viewer ? FamilyNotificationFeed::count($viewer) : 0;

        return [
            'notifications' => $notifications,
            'notification_count' => $notificationCount,
            'children' => $children->map(fn (Student $s) => [
                'id' => $s->id,
                'name' => trim($s->first_name.' '.$s->last_name),
                'full_name' => $s->fullName(),
                'initials' => mb_strtoupper(mb_substr($s->first_name ?: '?', 0, 1).mb_substr($s->last_name ?: '', 0, 1)),
                'student_no' => $s->student_no,
                'grade_level' => $s->grade_level,
                'section_label' => $s->officialSection()?->displayName() ?: 'Section not yet published',
                'status_label' => $s->statusLabel(),
            ])->values()->all(),

            'records' => $children
                ->mapWithKeys(fn (Student $s) => [
                    $s->id => FamilyPortalPresenter::payload($s, 'parent', $notifications, $notificationCount),
                ])
                ->all(),
        ];
    }

    /**
     * @return Collection<int, Student>
     */
    public static function childrenFor(Request $request): Collection
    {
        return Student::query()
            ->with(['section.adviser', 'clearances', 'correctionRequests', 'transferRequests'])
            ->where('parent_user_id', $request->user()->id)
            ->orderBy('first_name')
            ->get();
    }

    /**
     * Resolve a child id from a request against the signed-in guardian.
     *
     * Aborts rather than returning null on a mismatch — a parent asking for a
     * student id that is not theirs is not a state to render, and the 404 says
     * no more than "there is no such child of yours".
     */
    public static function childFor(Request $request, int|string $studentId): Student
    {
        return Student::query()
            ->where('parent_user_id', $request->user()->id)
            ->findOrFail($studentId);
    }
}
