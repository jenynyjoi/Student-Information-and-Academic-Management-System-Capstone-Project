<?php

namespace App\Http\Controllers;

use App\Mail\ContactInquiry;
use App\Models\Announcement;
use App\Models\SchoolCalendarDate;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Public, read-only pages: Admission Process, Calendar, Contact.
 *
 * Deliberately separate from SchoolLandingController, the portal login and the
 * apply.now flow — none of those are touched. This controller only READS the
 * same published data so a family never sees two different answers.
 */
class SiteController extends Controller
{
    public function admissions(): View
    {
        return view('site.admissions', ['keyDates' => $this->keyDates()]);
    }

    public function calendar(): View
    {
        return view('site.calendar', ['events' => $this->calendarEvents()]);
    }

    public function contact(): View
    {
        return view('site.contact');
    }

    public function athletics(): View
    {
        return view('site.athletics');
    }

    public function life(): View
    {
        return view('site.life');
    }

    public function sendContact(Request $request): RedirectResponse
    {
        // Honeypot: real people never fill this. Pretend success so bots learn nothing.
        if ($request->filled('website')) {
            return back()->with('contact_sent', true);
        }

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:120'],
            'email'   => ['required', 'email:rfc', 'max:160'],
            'phone'   => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{7,30}$/'],
            'topic'   => ['required', 'string', 'max:80'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'name.required' => 'Full name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Enter a valid email.',
            'phone.regex' => 'Please enter a valid mobile number.',
            'topic.required' => 'Topic is required.',
            'message.required' => 'Message is required.',
            'message.min' => 'Message must be at least 10 characters.',
        ]);

        try {
            Mail::to(config('mmsc.system.admin_email'))
                ->send(new ContactInquiry(
                    $data['name'],
                    $data['email'],
                    $data['phone'] ?? null,
                    $data['topic'],
                    $data['message'],
                ));
        } catch (\Throwable $e) {
            Log::error('Contact form mail failed', ['error' => $e->getMessage()]);

            return back()->withInput()->with('contact_failed', true);
        }

        return back()->with('contact_sent', true);
    }

    /**
     * Rows for the "When to apply?" table — identical shape and content to the
     * $keyDates SchoolLandingController gives the landing page.
     */
    private function keyDates(): Collection
    {
        return $this->publicDates()->map(fn (array $d) => [
            'event' => $d['title'],
            'date'  => $d['range'],
            'desc'  => $d['desc'],
        ])->values();
    }

    /**
     * Dated events for the month grid (ISO dates so the browser never has to
     * parse a display string). Same source as keyDates(), so the two cannot disagree.
     */
    private function calendarEvents(): array
    {
        return $this->publicDates()->map(fn (array $d) => [
            'date'        => $d['start'],
            'end'         => $d['end'] !== $d['start'] ? $d['end'] : null,
            'title'       => $d['title'],
            'category'    => $d['category'],
            'description' => $d['desc'],
        ])->values()->all();
    }

    /**
     * The one query behind both surfaces. This mirrors SchoolLandingController::index()
     * on purpose: public calendar entries for the active year (closures excluded),
     * described by the website announcement linked to them when there is one.
     */
    private function publicDates(): Collection
    {
        $linked = Announcement::query()
            ->with('calendarDate')
            ->liveFor(Announcement::AUDIENCE_WEBSITE)
            ->get()
            ->filter(fn (Announcement $a) => $a->calendarDate !== null && $a->calendarDate->is_public)
            ->keyBy(fn (Announcement $a) => $a->calendarDate->id);

        return SchoolCalendarDate::query()
            ->forYear((string) config('mmsc.academic_year'))
            ->where('is_public', true)
            ->whereNotIn('type', [SchoolCalendarDate::TYPE_CLOSURE])
            ->orderBy('date')
            ->get()
            ->map(function (SchoolCalendarDate $d) use ($linked) {
                $start = Carbon::parse($d->date)->toDateString();
                // NOTE: `end_date` is my assumption for the range's end column
                // (rangeLabel() implies one). A missing attribute is simply null.
                $end = $d->end_date ? Carbon::parse($d->end_date)->toDateString() : $start;

                return [
                    'title'    => $d->label,
                    'range'    => $d->rangeLabel(),
                    'start'    => $start,
                    'end'      => $end,
                    'category' => $d->typeLabel(),
                    'desc'     => $linked->has($d->id)
                        ? $linked->get($d->id)->excerpt(140)
                        : ($d->note ?: $d->typeLabel()),
                ];
            })
            ->values();
    }
}
