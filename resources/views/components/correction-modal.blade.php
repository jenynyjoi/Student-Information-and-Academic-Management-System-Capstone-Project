{{--
    Request a record correction.

    One component, both family portals. A student and a parent file the
    identical ticket against the identical rules, so keeping two copies of this
    markup would only let the two screens drift apart on which fields are
    locked or what counts as a valid request.

    It expects the `corr*` Alpine state defined in each portal's data function
    (openCorrection / corrFields / corrCanSubmit / submitCorrection …). The
    submit button is disabled until a supporting document is attached — and the
    endpoint refuses one without a file regardless, because this dialog is a
    convenience and the server is the boundary.
--}}
<div x-show="corrOpen" x-cloak @keydown.escape.window="closeCorrection()" class="fixed inset-0 z-[200] flex items-start justify-center overflow-y-auto bg-slate-900/60 p-4 sm:p-8">
    <div @click.outside="closeCorrection()" class="my-auto w-full max-w-[620px] overflow-hidden rounded-xl bg-white shadow-[0_24px_60px_rgba(0,0,0,.3)] dark:bg-slate-800">

        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5.5 py-4 dark:border-slate-700">
            <div class="flex items-center gap-2.5">
                <iconify-icon icon="solar:pen-new-square-bold" width="19" class="flex-none text-mmsc-blue"></iconify-icon>
                <div>
                    <h2 class="m-0 text-[15px] font-bold text-slate-900 dark:text-white">Request Record Correction</h2>
                    <p class="m-0 mt-0.5 text-[11.5px] text-slate-400" x-text="corrSubjectLine"></p>
                </div>
            </div>
            <button @click="closeCorrection()" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-transparent text-slate-400" aria-label="Close">
                <iconify-icon icon="solar:close-circle-linear" width="19"></iconify-icon>
            </button>
        </div>

        <div class="flex flex-col gap-4 px-5.5 py-5">

            <div class="flex items-start gap-2.5 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-3.5 py-3 dark:border-slate-600 dark:bg-slate-900">
                <iconify-icon icon="solar:info-circle-bold" width="16" class="mt-0.5 flex-none text-mmsc-blue"></iconify-icon>
                <p class="m-0 text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-300">
                    Official records are locked so they keep matching DepEd's. Any change is reviewed and verified by the Registrar's Office before it takes effect.
                </p>
            </div>

            <template x-if="corrError">
                <div class="rounded-[9px] border border-red-200 bg-red-50 px-3.5 py-2.75 text-[12px] font-medium text-red-700" x-text="corrError"></div>
            </template>

            {{-- Field selector. Anything already carrying an open ticket is
                 offered but disabled, with the reason inline — silently hiding
                 it would read as the field not being correctable at all. --}}
            <div class="flex flex-col gap-1.5">
                <label class="text-[12px] font-semibold text-slate-600 dark:text-slate-300">Select field to correct</label>
                <select x-model="corrField" @change="onCorrFieldChange()" class="w-full min-w-0 rounded-[9px] border border-slate-200 bg-white px-3 py-2.5 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                    <option value="">Choose a field…</option>
                    <template x-for="f in corrFields" :key="f.key">
                        <option :value="f.key" :disabled="f.open" x-text="f.label + (f.open ? ' — request already pending' : '')"></option>
                    </template>
                </select>
            </div>

            <template x-if="corrSelected">
                <div class="flex flex-col gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-[12px] font-semibold text-slate-600 dark:text-slate-300">Current record on file</label>
                        <input type="text" :value="corrCurrent" readonly disabled class="w-full min-w-0 cursor-not-allowed rounded-[9px] border border-slate-200 bg-slate-50 px-3 py-2.5 text-[12.5px] text-slate-500 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-400">
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label class="text-[12px] font-semibold text-slate-600 dark:text-slate-300">Requested correct value</label>
                        {{-- Input type follows the field: a date picker for a
                             birth date, plain text otherwise. --}}
                        <input :type="corrInputType" x-model="corrValue" placeholder="The correct value as it appears on your document" class="w-full min-w-0 rounded-[9px] border border-slate-200 bg-white px-3 py-2.5 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label class="text-[12px] font-semibold text-slate-600 dark:text-slate-300">Reason for request</label>
                        <textarea x-model="corrReason" rows="3" placeholder="e.g. Middle name was omitted during online admission screening" class="w-full min-w-0 resize-y rounded-[9px] border border-slate-200 bg-white px-3 py-2.5 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                        <span class="text-[10.5px]" :class="corrReason.trim().length >= 10 ? 'text-slate-400' : 'text-amber-600'"
                              x-text="corrReason.trim().length >= 10 ? 'Thank you — that is enough detail.' : 'Please describe the correction (at least 10 characters).'"></span>
                    </div>

                    {{-- Mandatory evidence. A correction to a DepEd-matched
                         field without a document is not something the Registrar
                         can act on, so the submit button stays disabled. --}}
                    <div class="flex flex-col gap-1.5">
                        <label class="flex items-center gap-1.5 text-[12px] font-semibold text-slate-600 dark:text-slate-300">
                            <iconify-icon icon="solar:paperclip-linear" width="14"></iconify-icon>
                            Upload supporting legal document <span class="text-red-500">*</span>
                        </label>

                        <template x-if="!corrFileName">
                            <label
                                @dragover.prevent="corrDragging = true"
                                @dragleave.prevent="corrDragging = false"
                                @drop.prevent="onCorrDrop($event)"
                                :class="corrDragging ? 'border-mmsc-blue bg-[#eff6ff]' : 'border-slate-200 bg-white dark:bg-slate-900'"
                                class="flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-[10px] border-2 border-dashed px-4 py-6 text-center dark:border-slate-600"
                            >
                                <iconify-icon icon="solar:cloud-upload-bold" width="26" class="text-slate-300"></iconify-icon>
                                <span class="text-[12px] font-semibold text-slate-600 dark:text-slate-300">Drag &amp; drop, or click to choose a file</span>
                                <span class="text-[10.5px] text-slate-400">PSA Birth Certificate or government ID · PDF, PNG, JPG · max <span x-text="Math.round(corrMaxKb / 1024)"></span>MB</span>
                                <input type="file" accept=".pdf,.png,.jpg,.jpeg" class="hidden" @change="pickCorrFile($event.target.files)">
                            </label>
                        </template>

                        <template x-if="corrFileName">
                            <div class="flex items-center gap-2.5 rounded-[10px] border border-[#bbf7d0] bg-[#f0fdf4] px-3.5 py-3 dark:border-slate-600 dark:bg-slate-900">
                                <iconify-icon icon="solar:file-check-bold" width="18" class="flex-none text-[#16a34a]"></iconify-icon>
                                <span class="min-w-0 flex-1 truncate text-[12px] font-medium text-slate-700 dark:text-slate-200" x-text="corrFileName"></span>
                                <button @click="clearCorrFile()" class="flex-none border-none bg-transparent p-0 text-[11px] font-semibold text-slate-400">Remove</button>
                            </div>
                        </template>

                        <span class="text-[10.5px] leading-relaxed text-slate-400">A valid supporting document is strictly required — the Registrar verifies the correction against it.</span>
                    </div>
                </div>
            </template>
        </div>

        <div class="flex flex-wrap justify-end gap-2.5 border-t border-slate-100 px-5.5 py-4 dark:border-slate-700">
            <button @click="closeCorrection()" class="rounded-[9px] border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">Cancel</button>
            <button
                @click="submitCorrection()"
                :disabled="!corrCanSubmit"
                :class="corrCanSubmit ? 'bg-mmsc-blue text-white cursor-pointer' : 'bg-slate-200 text-slate-400 cursor-not-allowed dark:bg-slate-700'"
                class="rounded-[9px] border-none px-4 py-2.5 text-[12.5px] font-semibold"
                x-text="corrBusy ? 'Submitting…' : 'Submit Request'"
            ></button>
        </div>
    </div>
</div>
