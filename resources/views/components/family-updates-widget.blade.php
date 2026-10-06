@props(['announcements', 'calendar'])

<section class="grid grid-cols-1 gap-4 xl:grid-cols-2" aria-label="Family announcements and school calendar">
    <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
        <div class="mb-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <iconify-icon icon="solar:bell-bing-bold" width="17" class="text-mmsc-blue dark:text-blue-300"></iconify-icon>
                <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-white">Family announcements</h3>
            </div>
            <button @click="go('announcements')" class="border-none bg-transparent p-0 text-[11px] font-semibold text-mmsc-blue dark:text-blue-300">See all</button>
        </div>
        <div class="flex flex-col divide-y divide-slate-100 dark:divide-slate-700">
            <template x-for="notice in {{ $announcements }}.slice(0, 3)" :key="notice.id">
                <button @click="go('announcements')" class="flex w-full flex-col gap-1.5 border-0 bg-transparent py-2.5 text-left first:pt-0 last:pb-0">
                    <span class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide" :style="'background:' + notice.category_color + '1a;color:' + notice.category_color" x-text="notice.category_label"></span>
                        <span class="text-[10px] text-slate-400" x-text="notice.posted_label"></span>
                    </span>
                    <span class="text-[12px] font-semibold text-slate-800 dark:text-slate-100" x-text="notice.headline"></span>
                    <span class="line-clamp-2 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400" x-text="notice.excerpt"></span>
                </button>
            </template>
            <div x-show="!{{ $announcements }}.length" class="py-3 text-[11px] text-slate-500 dark:text-slate-400">
                No family announcements at this time.
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
        <div class="mb-3 flex items-center gap-2">
            <iconify-icon icon="solar:calendar-mark-bold" width="17" class="text-mmsc-blue dark:text-blue-300"></iconify-icon>
            <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-white">Upcoming school calendar</h3>
        </div>
        <div class="flex flex-col divide-y divide-slate-100 dark:divide-slate-700">
            <template x-for="date in {{ $calendar }}.slice(0, 4)" :key="date.id">
                <div class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0">
                    <div class="w-14 flex-none rounded-lg bg-blue-50 px-2 py-1.5 text-center dark:bg-blue-950">
                        <span class="block text-[9px] font-bold uppercase text-blue-700 dark:text-blue-200" x-text="date.date ? new Date(date.date + 'T00:00:00').toLocaleDateString('en', { month: 'short' }) : ''"></span>
                        <span class="block text-[15px] font-bold leading-tight text-slate-800 dark:text-slate-100" x-text="date.date ? new Date(date.date + 'T00:00:00').getDate() : ''"></span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-[11.5px] font-semibold text-slate-800 dark:text-slate-100" x-text="date.label"></div>
                        <div class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400" x-text="date.range_label + ' · ' + date.type_label"></div>
                    </div>
                </div>
            </template>
            <div x-show="!{{ $calendar }}.length" class="py-3 text-[11px] text-slate-500 dark:text-slate-400">
                No upcoming calendar dates for this learner’s grade.
            </div>
        </div>
    </div>
</section>
