{{--
    Recent staff-visible notices plus the office's own scoped calendar strip.

    One component in six staff dashboards rather than six bespoke widgets — the
    same `panel-loader`/`correction-modal` precedent this codebase already
    follows: the moment each dashboard rolls its own version, they start
    disagreeing about what the school's calendar and notices actually say.

    Self-fetching rather than seeded into any portal's own controller payload.
    This is supplementary content on a dashboard, not the reason the dashboard
    is being opened — the same "a payload belongs in index() only if the
    dashboard's first screen renders it" rule that keeps every lazily-fetched
    Registrar tab off the initial page load applies here too, just moved down
    to the level of one card rather than one whole tab.

    Band-scoping (which grades this office's calendar entries are narrowed to,
    if at all) is entirely server-side, in App\Support\AnnouncementFeed — this
    component has no idea what an Adviser or a School Head is, and does not
    need to.

    The Registrar is deliberately not one of the six portals this is dropped
    into: it composes into these two tables directly and already has its own
    richer, full month-grid calendar screen.
--}}
<div
    x-data="{
        loading: true, failed: false,
        announcements: [], calendar: [],
        async load() {
            this.loading = true; this.failed = false;
            try {
                const res = await fetch('{{ route('staff.announcements-widget') }}', { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error('bad response');
                const data = await res.json();
                this.announcements = data.announcements || [];
                this.calendar = data.calendar || [];
            } catch (e) {
                this.failed = true;
            } finally {
                this.loading = false;
            }
        },
        init() { this.load(); },
    }"
    class="grid grid-cols-1 gap-4 sm:grid-cols-2"
>
    {{-- Loading skeleton — rows rather than a spinner, so the card holds its
         height and the dashboard below it does not jump into place. --}}
    <template x-if="loading">
        <template x-for="i in 2">
            <div class="animate-pulse rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
                <div class="mb-3 h-3 w-28 rounded bg-slate-200 dark:bg-slate-700"></div>
                <div class="mb-2 h-2.5 w-full rounded bg-slate-100 dark:bg-slate-700"></div>
                <div class="h-2.5 w-2/3 rounded bg-slate-100 dark:bg-slate-700"></div>
            </div>
        </template>
    </template>

    <template x-if="failed">
        <div class="col-span-2 flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4.5 py-3.5 text-[12px] text-slate-500 dark:border-slate-700 dark:bg-slate-800">
            <span>Notices and the calendar could not be loaded.</span>
            <button @click="load()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] dark:bg-slate-900">Try again</button>
        </div>
    </template>

    <template x-if="!loading && !failed">
        <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
            <h3 class="m-0 mb-3 text-[12.5px] font-semibold text-slate-900 dark:text-white">Staff bulletin</h3>
            <div class="flex flex-col gap-2.5">
                <template x-for="n in announcements" :key="n.id">
                    <div class="flex items-start gap-2.25">
                        <span class="mt-1.5 h-1.5 w-1.5 flex-none rounded-full" :style="'background:' + n.category_color"></span>
                        <div class="min-w-0">
                            <div class="text-[11.5px] font-medium text-slate-700 dark:text-slate-200" x-text="n.headline"></div>
                            <div class="text-[10.5px] text-slate-400" x-text="n.posted_label"></div>
                        </div>
                    </div>
                </template>
                <template x-if="!announcements.length">
                    <p class="m-0 text-[11.5px] text-slate-400">Nothing posted to the staff bulletin right now.</p>
                </template>
            </div>
        </div>
    </template>

    <template x-if="!loading && !failed">
        <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
            <h3 class="m-0 mb-3 text-[12.5px] font-semibold text-slate-900 dark:text-white">Upcoming on the school calendar</h3>
            <div class="flex flex-col gap-2.5">
                <template x-for="d in calendar" :key="d.id">
                    <div class="flex items-start gap-2.25">
                        <span class="mt-0.5 h-2 w-2 flex-none rounded-full" :style="'background:#' + d.fill"></span>
                        <div class="min-w-0">
                            <div class="text-[11.5px] font-medium text-slate-700 dark:text-slate-200" x-text="d.label"></div>
                            <div class="text-[10.5px] text-slate-400" x-text="d.range_label"></div>
                        </div>
                    </div>
                </template>
                <template x-if="!calendar.length">
                    <p class="m-0 text-[11.5px] text-slate-400">Nothing coming up.</p>
                </template>
            </div>
        </div>
    </template>
</div>
