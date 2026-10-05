{{--
    The account table, shared by both account screens.

    The action set differs by kind and that difference is the module's whole
    boundary: a family account is invited, unlocked and suspended — never
    created here, because it follows a learner record the Registrar owns.
--}}
<div class="nsb overflow-x-auto">
    <table class="w-full min-w-190 border-collapse text-[12.5px]">
        <thead>
            <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                <th class="px-5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Name</th>
                <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Portal role</th>
                <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">2FA</th>
                <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Last sign-in</th>
                <th class="px-5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Actions</th>
            </tr>
        </thead>
        <tbody>
            <template x-if="!{{ $listExpr }}.length">
                <tr><td colspan="6" class="px-4 py-10 text-center text-[12px] text-slate-400">No accounts match that.</td></tr>
            </template>

            <template x-for="a in {{ $listExpr }}" :key="a.id">
                <tr class="border-b border-slate-100 dark:border-slate-800">
                    <td class="px-5 py-3">
                        <div class="font-medium text-slate-700 dark:text-slate-300" x-text="a.name"></div>
                        <div class="text-[11px] text-slate-400" x-text="a.email"></div>
                        <div class="text-[11px] text-slate-400" x-show="a.title !== '—'" x-text="a.title + (a.department !== '—' ? ' · ' + a.department : '')"></div>
                    </td>
                    <td class="px-3 py-3">
                        <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold"
                              :style="{ background: chipFor(roleChip, a.role)[0], color: chipFor(roleChip, a.role)[1] }"
                              x-text="a.role_label"></span>
                    </td>
                    <td class="px-3 py-3">
                        <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold"
                              :style="{ background: chipFor(statusChip, a.status)[0], color: chipFor(statusChip, a.status)[1] }"
                              x-text="a.status.toUpperCase()"></span>
                    </td>
                    <td class="px-3 py-3">
                        <span class="text-[11px] font-semibold" :style="{ color: a.mfa ? '#16a34a' : '#94a3b8' }" x-text="a.mfa ? 'On' : 'Off'"></span>
                    </td>
                    <td class="px-3 py-3 text-slate-500">
                        <span :class="a.never_signed_in ? 'text-slate-400' : ''" x-text="a.last_login"></span>
                    </td>
                    <td class="px-5 py-3 text-right">
                        <template x-if="!a.manageable">
                            <span class="text-[11px] text-slate-400" x-text="a.id === {{ auth()->id() }} ? 'Your own account' : 'Managed by the Super Administrator'"></span>
                        </template>

                        <div x-show="a.manageable" class="inline-flex flex-wrap justify-end gap-1.5">
                            {{-- The exception path: an invitation nobody accepted. --}}
                            <button x-show="a.status === 'Pending Activation'"
                                    @click="setStatus(a, 'Active')" :disabled="busy"
                                    class="rounded-md border border-[#bbf7d0] bg-[#f0fdf4] px-2.5 py-1.5 text-[11px] font-semibold text-[#15803d]">Activate</button>

                            <button x-show="a.status === 'Pending Activation' || a.must_change_password"
                                    @click="invite(a)" :disabled="busy"
                                    class="rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] dark:bg-slate-800">Re-invite</button>

                            <button x-show="a.status === 'Locked'" @click="setStatus(a, 'Active')" :disabled="busy"
                                    class="rounded-md border border-[#bbf7d0] bg-[#f0fdf4] px-2.5 py-1.5 text-[11px] font-semibold text-[#15803d]">Unlock</button>

                            <button x-show="a.status === 'Active'" @click="setStatus(a, 'Locked')" :disabled="busy"
                                    class="rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:bg-slate-800">Lock</button>

                            <button x-show="a.status !== 'Suspended'" @click="setStatus(a, 'Suspended')" :disabled="busy"
                                    class="rounded-md border border-[#fecaca] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#b91c1c] dark:bg-slate-800">Suspend</button>

                            <button x-show="a.status === 'Suspended'" @click="setStatus(a, 'Active')" :disabled="busy"
                                    class="rounded-md border border-[#bbf7d0] bg-[#f0fdf4] px-2.5 py-1.5 text-[11px] font-semibold text-[#15803d]">Restore</button>

                            <button @click="resetPassword(a)" :disabled="busy"
                                    class="rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:bg-slate-800">Reset password</button>
                        </div>
                    </td>
                </tr>
            </template>
        </tbody>
    </table>
</div>
