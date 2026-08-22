{{--
    The filter row shared by Staff Accounts and Student & Parent Accounts.

    `showCreate` is false on the family screen and that is the whole point: a
    family account follows a learner record, so there is no create button there
    to press. See App\Http\Controllers\Admin\UserAccountController.
--}}
<div class="mb-4 flex flex-wrap items-center gap-2.5">
    <div class="flex flex-1 items-center gap-2.25 rounded-lg border border-slate-200 bg-white px-2.75 py-1.75 dark:border-slate-700 dark:bg-slate-900" style="min-width:220px">
        <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
        <input x-model="accQuery" placeholder="Search a name, email, title or office" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-300">
    </div>

    <select x-model="accRole" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
        <template x-for="r in accounts.role_filters" :key="r"><option :value="r" x-text="r"></option></template>
    </select>

    <select x-model="accStatus" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
        <option value="All">All statuses</option>
        <template x-for="s in accounts.statuses" :key="s"><option :value="s" x-text="s"></option></template>
    </select>

    @if ($showCreate)
        <button @click="newOpen = true" class="flex flex-none items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.25 py-2 text-xs font-semibold text-white">
            <iconify-icon icon="solar:user-plus-bold" width="14"></iconify-icon>New staff account
        </button>
    @endif
</div>
