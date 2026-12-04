@props(['url', 'topic', 'department'])
<section
    x-data="documentOfficeInboxData($el)"
    data-url="{{ $url }}"
    data-badge-url="{{ url(($department === 'school_head' ? 'school-head' : $department).'/document-requests/badge') }}"
    data-topic="{{ $topic }}"
    data-department="{{ $department }}"
    data-reasons="{{ e(json_encode(array_keys(config('mmsc.documents.office_clearance.'.$department.'.force_clear_reasons', [])))) }}"
    class="space-y-4"
>
    <div class="grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Waiting</div>
            <div class="mt-1 text-2xl font-bold" x-text="inbox.waiting_count"></div>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/30">
            <div class="text-xs font-semibold uppercase tracking-wide text-amber-700">Due soon</div>
            <div class="mt-1 text-2xl font-bold text-amber-800" x-text="inbox.due_soon_count"></div>
        </div>
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950/30">
            <div class="text-xs font-semibold uppercase tracking-wide text-red-700">Overdue</div>
            <div class="mt-1 text-2xl font-bold text-red-800" x-text="inbox.overdue_count"></div>
        </div>
    </div>
    <p x-show="error" x-text="error" class="rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert"></p>
    <x-panel-loader when="loading" failed="failed" retry="load()" label="Loading document requests…" :rows="4" />
    <div x-show="!loading && !failed && inbox.rows.length === 0" class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
        No document requests are awaiting this office.
    </div>
    <div x-show="!loading && !failed" class="space-y-3">
        <template x-for="row in inbox.rows" :key="row.id">
            <article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="font-bold" x-text="row.document"></div>
                        <div class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            <span x-text="row.learner"></span> · <span x-text="row.grade"></span>
                            <span x-show="row.section"> · <span x-text="row.section"></span></span>
                        </div>
                        <div class="mt-1 text-xs text-slate-500">
                            <span x-text="row.reference"></span> · Filed <span x-text="row.filed_at"></span>
                            · Purpose: <span x-text="row.purpose"></span>
                        </div>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold"
                        :class="row.due_state === 'overdue' ? 'bg-red-100 text-red-700' : row.due_state === 'due_soon' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600'"
                        x-text="row.due_chip_text"></span>
                </div>
                <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    <span x-text="`${row.working_days_waiting} working days waiting`"></span>
                </div>
                <div class="mt-3 flex flex-wrap gap-1.5" aria-label="Required office progress">
                    <template x-for="office in row.offices" :key="office.key">
                        <span class="rounded-full border px-2 py-1 text-[10px] font-semibold"
                            :class="office.current ? 'ring-2 ring-mmsc-blue ring-offset-1 dark:ring-offset-slate-800' : ''"
                            :style="{
                                backgroundColor: office.state === 'cleared' ? '#dcfce7' : office.state === 'uncleared' ? '#fee2e2' : '#f1f5f9',
                                borderColor: office.state === 'cleared' ? '#86efac' : office.state === 'uncleared' ? '#fca5a5' : '#cbd5e1',
                                color: office.state === 'cleared' ? '#166534' : office.state === 'uncleared' ? '#b91c1c' : '#475569'
                            }"
                            x-text="`${office.label}: ${office.state_label}`"></span>
                    </template>
                </div>
                <div x-show="department === 'school_head'" class="mt-2 text-sm font-semibold text-slate-700 dark:text-slate-200">
                    <span x-show="row.preceding_cleared" x-text="'Ready for your signature'"></span>
                    <span x-show="!row.preceding_cleared" x-text="`Waiting on ${row.waiting_on.join(', ')}`"></span>
                </div>
                <div class="mt-3 space-y-1 text-sm" x-show="row.obligations.length">
                    <template x-for="item in row.obligations" :key="item.label">
                        <div class="text-amber-800 dark:text-amber-300">
                            <span x-text="item.label"></span>
                            <span x-show="item.reason"> — <span x-text="item.reason"></span></span>
                            <span x-show="item.awaiting_accounting" class="font-semibold"> · Awaiting Accounting</span>
                        </div>
                    </template>
                </div>
                <div x-show="row.can_sign || row.can_hold || row.can_withdraw" class="mt-4 flex flex-wrap gap-2">
                    <button x-show="row.can_sign && !row.awaiting_accounting" @click="sign(row)" :disabled="busy"
                        class="rounded-lg bg-mmsc-blue px-3 py-2 text-sm font-semibold text-white disabled:opacity-50">Sign off</button>
                    <button x-show="row.can_hold" @click="hold(row)" :disabled="busy"
                        class="rounded-lg border border-amber-300 px-3 py-2 text-sm font-semibold text-amber-800 disabled:opacity-50"
                        :class="department === 'school_head' ? 'bg-white dark:bg-slate-900' : ''">Place on hold</button>
                    <button x-show="row.can_withdraw" @click="withdraw(row)" :disabled="busy"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold disabled:opacity-50">Withdraw sign-off</button>
                </div>
            </article>
        </template>
    </div>
    <x-document-hold-modal />
</section>
