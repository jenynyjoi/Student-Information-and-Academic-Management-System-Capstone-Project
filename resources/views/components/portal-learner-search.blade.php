@props(['rows'])

<div class="relative h-9.5 w-55 max-w-full flex-none"
    x-data="portalLearnerSearch(@js($rows))"
    @click.outside="open = false"
    @keydown.escape.window="open = false">
    <iconify-icon icon="solar:magnifer-linear" width="15" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-blue-200"></iconify-icon>
    <input
        x-model="term"
        @input="open = term.trim().length >= 2"
        @focus="open = term.trim().length >= 2"
        @keydown.enter.prevent="if (results.length) select(results[0])"
        placeholder="Search learner, student no. or LRN"
        aria-label="Search learners"
        role="combobox"
        :aria-expanded="open"
        class="h-full w-full rounded-lg border border-white/22 bg-white/10 pl-8.5 pr-3 text-[12.5px] text-white placeholder:text-blue-200 outline-none"
    >
    <div x-show="open" x-cloak x-transition class="absolute left-0 right-0 top-11.5 z-[90] max-h-[60vh] w-80 max-w-[calc(100vw-2rem)] overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-[0_18px_44px_-10px_rgba(15,23,42,.28)] dark:border-slate-700 dark:bg-slate-800">
        <template x-if="results.length">
            <div>
                <template x-for="row in results" :key="row.id">
                    <button type="button" @click="select(row)" class="flex w-full items-start rounded-lg border-none bg-transparent px-2.5 py-2 text-left hover:bg-[#eff6ff] dark:hover:bg-slate-700">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="row.name"></span>
                            <span class="block truncate text-[11px] text-slate-400" x-text="[row.student_no, row.lrn ? 'LRN ' + row.lrn : null, row.level_label || row.grade_level || row.level].filter(Boolean).join(' · ')"></span>
                        </span>
                    </button>
                </template>
            </div>
        </template>
        <div x-show="!results.length" class="px-3 py-3 text-center text-[11.5px] text-slate-500 dark:text-slate-300">No matching learner found.</div>
    </div>
</div>
