@php
    /*
     * $events: array of ['date' => 'Y-m-d', 'end' => 'Y-m-d'|null, 'title', 'category', 'description']
     * built in SiteController from the same Announcement table the landing page reads.
     */
    $stories = config('mmsc_site.stories');
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mmsc-orange';
@endphp
<x-site-page title="School Calendar — My Messiah School of Cavite" heading="School Calendar" eyebrow="Key dates & events" current="calendar" image="img8-ms0j5mv7-iyk9.jpg" description="Key dates, events, and campus highlights at My Messiah School of Cavite." :crumbs="[['Calendar']]">
    <x-slot:head>
        <script>
                // Month-grid state. Dates are compared as "YYYY-MM-DD" strings, so there is no timezone drift.
                window.schoolCalendar = function (events) {
                    const pad = (n) => String(n).padStart(2, '0');
                    const key = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;
                    const now = new Date();
                    // Open on this month; if it has no events, jump to the next upcoming one (or the latest past one).
                    const nowKey = key(now.getFullYear(), now.getMonth(), now.getDate());
                    const inThisMonth = events.some((e) => e.date.slice(0, 7) === nowKey.slice(0, 7));
                    const sorted = [...events].sort((a, b) => a.date.localeCompare(b.date));
                    const pick = sorted.find((e) => e.date >= nowKey) || sorted[sorted.length - 1];
                    const start = !inThisMonth && pick ? new Date(+pick.date.slice(0, 4), +pick.date.slice(5, 7) - 1, 1) : now;
                    return {
                        events, year: start.getFullYear(), month: start.getMonth(), selected: null,
                        todayKey: key(now.getFullYear(), now.getMonth(), now.getDate()),
                        weekdays: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
                        get label() { return new Date(this.year, this.month, 1).toLocaleDateString('en-PH', { month: 'long', year: 'numeric' }); },
                        on(k) { return this.events.filter((e) => e.date <= k && k <= (e.end || e.date)); },
                        get weeks() {
                            const lead = new Date(this.year, this.month, 1).getDay();
                            const days = new Date(this.year, this.month + 1, 0).getDate();
                            const cells = Array(lead).fill(null);
                            for (let d = 1; d <= days; d++) { const k = key(this.year, this.month, d); cells.push({ d, k, events: this.on(k) }); }
                            while (cells.length % 7) cells.push(null);
                            const rows = [];
                            for (let i = 0; i < cells.length; i += 7) rows.push(cells.slice(i, i + 7));
                            return rows;
                        },
                        get monthEvents() {
                            const start = key(this.year, this.month, 1);
                            const end = key(this.year, this.month, new Date(this.year, this.month + 1, 0).getDate());
                            return this.events.filter((e) => e.date <= end && (e.end || e.date) >= start).sort((a, b) => a.date.localeCompare(b.date));
                        },
                        get listed() { return this.selected ? this.on(this.selected) : this.monthEvents; },
                        shift(n) { const d = new Date(this.year, this.month + n, 1); this.year = d.getFullYear(); this.month = d.getMonth(); this.selected = null; },
                        today() { this.year = now.getFullYear(); this.month = now.getMonth(); this.selected = this.todayKey; },
                        pick(cell) { this.selected = this.selected === cell.k ? null : cell.k; },
                        fmt(iso) { const [y, m, d] = iso.split('-').map(Number); return new Date(y, m - 1, d).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' }); },
                        range(e) { return e.end && e.end !== e.date ? `${this.fmt(e.date)} – ${this.fmt(e.end)}` : this.fmt(e.date); },
                    };
                };
            </script>
    </x-slot:head>

        {{-- MONTH CALENDAR --}}
        <section aria-labelledby="cal-title" class="bg-white px-4 py-14 sm:px-6 sm:py-20 dark:bg-[#0A2540]" x-data="schoolCalendar(@js($events))">
            <div class="mx-auto max-w-6xl">
                <p class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">SY {{ config('mmsc.academic_year') }}</p>
                <h2 id="cal-title" class="mt-3 font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[30px]">Event Calendar</h2>
                <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>

                @if (empty($events))
                    <p class="mt-6 border-l-4 border-mmsc-orange bg-white p-4 text-sm text-[#5b6675] shadow-sm dark:bg-[#123A63] dark:text-slate-300">No dated events have been published yet — check back soon. In the meantime, see our <a href="#highlights" class="font-semibold text-mmsc-blue underline dark:text-mmsc-sky">campus highlights</a>.</p>
                @endif

                <div class="mt-8 border-t-4 border-mmsc-orange bg-white shadow-lg dark:bg-[#123A63]">
                    {{-- Controls --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#eef1f4] px-4 py-4 sm:px-6 dark:border-white/10">
                        <h3 class="font-serif text-xl font-bold text-mmsc-blue dark:text-white" aria-live="polite" x-text="label"></h3>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="shift(-1)" aria-label="Previous month" class="flex h-11 w-11 items-center justify-center border border-[#c7d4e3] text-mmsc-blue hover:bg-slate-100 dark:border-white/20 dark:text-white dark:hover:bg-white/10 {{ $focus }}">←</button>
                            <button type="button" @click="today()" class="h-11 border border-[#c7d4e3] px-4 text-sm font-semibold text-mmsc-blue hover:bg-slate-100 dark:border-white/20 dark:text-white dark:hover:bg-white/10 {{ $focus }}">Today</button>
                            <button type="button" @click="shift(1)" aria-label="Next month" class="flex h-11 w-11 items-center justify-center border border-mmsc-blue bg-mmsc-blue text-white hover:bg-[#0A3A6E] {{ $focus }}">→</button>
                        </div>
                    </div>

                    {{-- Grid --}}
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[34rem] table-fixed border-collapse text-sm">
                            <caption class="sr-only" x-text="'Calendar for ' + label"></caption>
                            <thead>
                                <tr class="bg-[#F4F6F7] dark:bg-white/5">
                                    <template x-for="w in weekdays" :key="w">
                                        <th scope="col" class="py-2 text-center text-xs font-bold uppercase tracking-wide text-[#697585] dark:text-slate-400" x-text="w"></th>
                                    </template>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(week, wi) in weeks" :key="wi">
                                    <tr>
                                        <template x-for="(cell, ci) in week" :key="ci">
                                            <td class="h-20 border border-[#eef1f4] p-0 align-top sm:h-24 dark:border-white/10">
                                                <template x-if="cell">
                                                    <button type="button" @click="pick(cell)"
                                                            :aria-pressed="(selected === cell.k).toString()"
                                                            :aria-label="cell.d + ' ' + label + (cell.events.length ? ', ' + cell.events.length + (cell.events.length === 1 ? ' event' : ' events') : '')"
                                                            class="flex h-full w-full flex-col items-stretch gap-1 p-1.5 text-left transition-colors hover:bg-sky-50 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-mmsc-orange dark:hover:bg-white/10"
                                                            :class="selected === cell.k ? 'bg-orange-50 dark:bg-white/10' : ''">
                                                        <span class="inline-flex h-6 w-6 items-center justify-center text-xs font-semibold"
                                                              :class="cell.k === todayKey ? 'rounded-full bg-mmsc-orange text-white' : 'text-[#1c2530] dark:text-slate-200'" x-text="cell.d"></span>
                                                        <template x-for="e in cell.events.slice(0, 2)" :key="e.title">
                                                            <span class="block truncate bg-mmsc-blue px-1 py-0.5 text-[10px] font-medium leading-tight text-white sm:text-[11px]" x-text="e.title"></span>
                                                        </template>
                                                        <span x-show="cell.events.length > 2" class="text-[10px] font-semibold text-mmsc-orange-deep" x-text="'+' + (cell.events.length - 2) + ' more'"></span>
                                                    </button>
                                                </template>
                                            </td>
                                        </template>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- List: the accessible, mobile-friendly twin of the grid --}}
                <div class="mt-8" aria-live="polite">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="font-serif text-xl font-bold text-mmsc-blue dark:text-white" x-text="selected ? 'Events on ' + fmt(selected) : 'Events in ' + label"></h3>
                        <button type="button" x-show="selected" x-cloak @click="selected = null" class="text-sm font-semibold text-mmsc-blue underline dark:text-mmsc-sky {{ $focus }}">Show whole month</button>
                    </div>

                    <ul class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <template x-for="e in listed" :key="e.date + e.title">
                            <li class="border-l-4 border-mmsc-orange bg-white p-5 shadow-md dark:bg-[#123A63]">
                                <p class="text-xs font-bold uppercase tracking-widest text-mmsc-orange-deep" x-text="e.category || 'Event'"></p>
                                <h4 class="mt-1 font-serif text-lg font-bold text-mmsc-blue dark:text-white" x-text="e.title"></h4>
                                <p class="mt-1 text-xs font-semibold text-[#697585] dark:text-slate-300" x-text="range(e)"></p>
                                <p class="mt-2 text-sm leading-relaxed text-[#5b6675] dark:text-slate-300" x-show="e.description" x-text="e.description"></p>
                            </li>
                        </template>
                    </ul>
                    <p x-show="!listed.length" class="mt-4 text-sm text-[#697585] dark:text-slate-300" x-text="selected ? 'Nothing is scheduled for this day.' : 'Nothing is scheduled for this month.'"></p>
                </div>
            </div>
        </section>

        {{-- CAMPUS HIGHLIGHTS (from MMSC - EVENTS.docx) --}}
        <section id="highlights" aria-labelledby="hl-title" class="scroll-mt-24 bg-[#F4F6F7] px-4 py-14 sm:px-6 sm:py-20 dark:bg-[#0d2f52]">
            <div class="mx-auto max-w-6xl">
                <p class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">MMSC Events</p>
                <h2 id="hl-title" class="mt-3 font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[30px]">Campus Highlights</h2>
                <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>

                <ul class="mt-10 grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($stories as $s)
                        <li class="flex flex-col bg-white shadow-md dark:bg-[#123A63]">
                            <div class="relative">
                                <x-image-slot :label="$s['title']" :src="$s['image']" class="h-48 w-full object-cover" />
                                <span class="absolute left-0 top-4 bg-mmsc-orange px-3 py-1 text-xs font-bold uppercase tracking-wider text-white">{{ $s['tag'] }}</span>
                            </div>
                            <div class="flex flex-1 flex-col gap-2 border-b-4 border-mmsc-orange p-5">
                                @if ($s['year'])<p class="text-xs font-semibold text-[#697585] dark:text-slate-300">{{ $s['year'] }}</p>@endif
                                <h3 class="font-serif text-lg font-bold leading-snug text-mmsc-blue dark:text-white">{{ $s['title'] }}</h3>
                                <p class="text-sm leading-relaxed text-[#5b6675] dark:text-slate-300">{{ $s['summary'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    
</x-site-page>