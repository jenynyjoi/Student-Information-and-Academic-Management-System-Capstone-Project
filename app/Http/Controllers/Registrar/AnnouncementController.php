<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Composing and managing the school's own notices.
 *
 * **REGISTRAR-AUTHORED ONLY, FOR NOW.** The compose screen this replaces lived
 * under the Registrar and nowhere else, and nothing else in this build gives
 * another role a reason to publish school-wide — a School Head wanting to post
 * one is a real, plausible future need, not something to build speculatively
 * ahead of being asked. `created_by` is still recorded on every row for exactly
 * that reason: the moment a second author exists, the list screen already knows
 * whose notice it is.
 *
 * **PUBLISHING IS NOT A SEPARATE ACTION FROM COMPOSING.** An announcement's
 * status is derived from `publish_on`/`show_until` — see {@see Announcement::status()}
 * — so "Publish now" and "Unpublish" are just this endpoint moving those dates,
 * never a stored flag flipped independently of them.
 */
class AnnouncementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $rows = Announcement::query()
            ->with('createdBy:id,name')
            ->orderByDesc('pinned')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Announcement $a) => self::row($a));

        return response()->json([
            'announcements' => $rows,
            'categories' => collect(Announcement::categories())->map(fn (string $label, string $key) => [
                'key' => $key, 'label' => $label, 'color' => Announcement::categoryColors()[$key],
            ])->values(),
            'audiences' => collect(Announcement::AUDIENCES)->map(fn (string $label, string $key) => [
                'key' => $key, 'label' => $label,
            ])->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validated($request);

        $announcement = Announcement::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        AuditLog::record(
            'Composed announcement: '.$announcement->headline,
            $announcement->headline,
            'admission',
            'info'
        );

        return $this->fresh('Announcement saved.');
    }

    public function update(Request $request, Announcement $announcement): JsonResponse
    {
        $validated = $this->validated($request);

        $announcement->update($validated);

        AuditLog::record(
            'Updated announcement: '.$announcement->headline,
            $announcement->headline,
            'admission',
            'info'
        );

        return $this->fresh('Announcement updated.');
    }

    /**
     * Move the dates that make this notice live right now, or take it down.
     *
     * Deliberately not a stored status toggle — see the class docblock. Taking
     * a notice down sets `show_until` to yesterday rather than clearing
     * `publish_on`, so the record of when it *was* live is not lost.
     */
    public function publish(Request $request, Announcement $announcement): JsonResponse
    {
        $announcement->update([
            'publish_on' => $announcement->publish_on ?? now()->toDateString(),
            'show_until' => null,
        ]);

        AuditLog::record('Published announcement: '.$announcement->headline, $announcement->headline, 'admission', 'info');

        return $this->fresh('Published.');
    }

    public function unpublish(Request $request, Announcement $announcement): JsonResponse
    {
        $announcement->update(['show_until' => now()->subDay()->toDateString()]);

        AuditLog::record('Unpublished announcement: '.$announcement->headline, $announcement->headline, 'admission', 'warning');

        return $this->fresh('Taken down.');
    }

    public function destroy(Request $request, Announcement $announcement): JsonResponse
    {
        foreach ((array) ($announcement->attachments ?? []) as $path) {
            Storage::disk('public')->delete($path);
        }

        AuditLog::record('Deleted announcement: '.$announcement->headline, $announcement->headline, 'admission', 'warning');

        $announcement->delete();

        return $this->fresh('Deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'headline' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:5000'],
            'category' => ['required', Rule::in(array_keys(Announcement::categories()))],
            'visibility' => ['required', 'array', 'min:1'],
            'visibility.*' => [Rule::in(array_keys(Announcement::AUDIENCES))],
            'publish_on' => ['nullable', 'date'],
            'show_until' => ['nullable', 'date', 'after_or_equal:publish_on'],
            'pinned' => ['sometimes', 'boolean'],
            'school_calendar_date_id' => ['nullable', 'exists:school_calendar_dates,id'],
        ]);

        $data['pinned'] = $data['pinned'] ?? false;

        return $data;
    }

    private function fresh(string $message): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'message' => $message,
            'announcements' => Announcement::query()
                ->with('createdBy:id,name')
                ->orderByDesc('pinned')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (Announcement $a) => self::row($a)),
        ]);
    }

    /** @return array<string, mixed> */
    private static function row(Announcement $a): array
    {
        return [
            'id' => $a->id,
            'headline' => $a->headline,
            'message' => $a->message,
            'message_html' => $a->messageHtml(),
            'category' => $a->category,
            'category_label' => $a->categoryLabel(),
            'category_color' => Announcement::categoryColors()[$a->category] ?? '#64748b',
            'visibility' => $a->visibility,
            'publish_on' => $a->publish_on?->toDateString(),
            'show_until' => $a->show_until?->toDateString(),
            'pinned' => (bool) $a->pinned,
            'status' => $a->status(),
            'status_label' => $a->statusLabel(),
            'status_color' => $a->statusColor(),
            'author' => $a->createdBy?->name,
            'posted_label' => $a->publish_on
                ? ($a->status() === 'scheduled' ? 'Goes live '.$a->publish_on->format('M j, Y') : 'Posted '.$a->publish_on->format('M j, Y'))
                : 'Not yet posted',
            'school_calendar_date_id' => $a->school_calendar_date_id,
        ];
    }
}
