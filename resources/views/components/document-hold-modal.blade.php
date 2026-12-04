<div x-show="actionModal.open" x-cloak @keydown.escape.window="closeAction()" class="fixed inset-0 z-[200] flex items-start justify-center overflow-y-auto bg-slate-900/60 p-4 sm:p-8">
    <div @click.outside="closeAction()" class="my-auto w-full max-w-[560px] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_24px_60px_rgba(0,0,0,.3)] dark:border-slate-700 dark:bg-slate-800">
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 dark:border-slate-700">
            <div>
                <h2 class="m-0 text-base font-bold text-slate-900 dark:text-white" x-text="actionTitle"></h2>
                <p class="m-0 mt-1 text-xs text-slate-500 dark:text-slate-300" x-show="actionModal.row" x-text="actionModal.row?.reference"></p>
            </div>
            <button type="button" @click="closeAction()" class="flex h-8 w-8 items-center justify-center rounded-lg border-0 bg-transparent text-slate-500" aria-label="Close dialog">
                <iconify-icon icon="solar:close-circle-linear" width="19"></iconify-icon>
            </button>
        </div>

        <div class="space-y-4 px-5 py-5">
            <template x-if="actionModal.action === 'override'">
                <div class="space-y-1.5">
                    <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Approved exception reason</label>
                    <select x-model="actionModal.overrideCode" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                        <template x-for="code in forceClearReasons" :key="code">
                            <option :value="code" x-text="code.replaceAll('_', ' ')"></option>
                        </template>
                    </select>
                </div>
            </template>

            <div class="rounded-lg border border-blue-200 bg-blue-50 px-3.5 py-3 text-xs leading-relaxed text-blue-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                This reason is visible to the Registrar. The family sees a sanitised message only.
                <span x-show="department === 'guidance'">Do not include counseling details.</span>
            </div>

            <div class="space-y-1.5">
                <label for="document-office-action-reason" class="text-sm font-semibold text-slate-700 dark:text-slate-200">Reason</label>
                <textarea id="document-office-action-reason" x-model="actionModal.reason" @input="actionModal.fieldError = ''" rows="4" maxlength="1000" class="w-full resize-y rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 outline-none focus:border-mmsc-blue dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"></textarea>
                <div class="flex justify-between gap-2 text-xs">
                    <span class="text-red-600 dark:text-red-400" x-show="actionModal.fieldError" x-text="actionModal.fieldError" role="alert"></span>
                    <span class="ml-auto text-slate-500 dark:text-slate-400" :class="actionModal.reason.trim().length < actionMinimum ? 'text-amber-700 dark:text-amber-300' : ''">
                        <span x-text="actionModal.reason.trim().length"></span> / <span x-text="actionMinimum"></span> characters minimum
                    </span>
                </div>
                <p x-show="actionModal.error && !actionModal.fieldError" x-text="actionModal.error" class="text-xs text-red-600 dark:text-red-400" role="alert"></p>
            </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-700">
            <button type="button" @click="closeAction()" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">Cancel</button>
            <button type="button" @click="submitAction()" :disabled="!actionCanSubmit" class="rounded-lg bg-mmsc-blue px-4 py-2.5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50" x-text="busy ? 'Saving…' : actionSubmitLabel"></button>
        </div>
    </div>
</div>
