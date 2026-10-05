<x-layout title="Application Tracking — MMSC Online Admission" body-class="font-body">
    <x-slot:head>
    </x-slot:head>

    {{-- Server state reaches Alpine through a factory, never an inline x-data
         attribute — @json()'s own quote delimiters would end the attribute. --}}
    <script>
        window.__track = {
            identity: @json($identity),
            application: @json($application),
            hasDraft: @json($hasDraft),
            googleConfigured: @json($googleConfigured),
            urls: {
                googleRedirect: @json(route('admission.google.redirect', ['return' => 'tracking'])),
                logout: @json(route('admission.logout')),
                applyNow: @json(route('apply.now')),
                track: @json(route('admission.track')),
                landing: @json(route('school.landing')),
                documents: @json(route('admission.documents.upload')),
                affidavit: @json(route('admission.documents.affidavit')),
                portalChoice: @json(route('admission.track.portal-choice')),
                onsiteDates: @json(route('admission.track.onsite-dates')),
                onsiteReschedule: @json(route('admission.track.reschedule')),
                downloadForm: @json(route('admission.e-application.download')),
            },
        };

        function trackData() {
            const boot = window.__track;

            return {
                identity: boot.identity,
                app: boot.application,
                hasDraft: boot.hasDraft,
                googleConfigured: boot.googleConfigured,
                urls: boot.urls,

                profileMenuOpen: false,
                portalModalOpen: false,
                portalChoice: boot.application ? boot.application.portal.student_opt_in : false,
                rescheduleOpen: false,
                rescheduleDates: [],
                rescheduleDate: '',
                rescheduleLoading: false,
                busy: false,
                error: '',

                get gate() {
                    if (!this.identity) return 'signed_out';
                    if (this.app) return 'tracking';
                    return this.hasDraft ? 'draft' : 'no_application';
                },
                get initials() {
                    const email = this.identity ? this.identity.email : '';
                    return email.slice(0, 2).toUpperCase();
                },

                async send(url, body, options = {}) {
                    this.busy = true;
                    this.error = '';
                    const headers = {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    };
                    if (!(body instanceof FormData)) headers['Content-Type'] = 'application/json';

                    try {
                        const res = await fetch(url, {
                            method: options.method || 'POST',
                            headers,
                            body: body instanceof FormData ? body : JSON.stringify(body),
                        });
                        const data = await res.json().catch(() => ({}));

                        if (res.status === 401) {
                            this.error = 'Your session expired. Please sign in with Google again.';
                            return false;
                        }
                        if (res.status === 422) {
                            this.error = Object.values(data.errors || {}).flat()[0] || 'Please check that file and try again.';
                            return false;
                        }
                        if (!res.ok) {
                            this.error = data.message || 'Something went wrong. Please try again.';
                            return false;
                        }
                        return true;
                    } catch (e) {
                        this.error = 'Network error — check your connection and try again.';
                        return false;
                    } finally {
                        this.busy = false;
                    }
                },

                /**
                 * Uploads reload the page rather than patching state in place.
                 * A replacement can change the application's status, its action
                 * list and its progress bar at once, and re-rendering from the
                 * server is the only way all three stay honest.
                 */
                async upload(docKey, files, kind) {
                    if (!files || !files[0]) return;
                    const form = new FormData();
                    form.append('doc_key', docKey);
                    form.append('file', files[0]);
                    const url = kind === 'affidavit' ? this.urls.affidavit : this.urls.documents;
                    if (await this.send(url, form)) window.location.reload();
                },

                openPortalModal() {
                    this.portalChoice = this.app.portal.student_opt_in;
                    this.portalModalOpen = true;
                },
                async savePortalChoice() {
                    const ok = await this.send(this.urls.portalChoice, { student_portal_opt_in: this.portalChoice }, { method: 'PATCH' });
                    if (ok) window.location.reload();
                },

                async openReschedule() {
                    this.rescheduleOpen = true;
                    this.rescheduleDates = [];
                    this.rescheduleDate = '';
                    this.error = '';
                    this.rescheduleLoading = true;
                    try {
                        const res = await fetch(this.urls.onsiteDates, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.error = data.message || 'Could not load available dates. Please try again.';
                            return;
                        }
                        this.rescheduleDates = data.dates || [];
                    } catch (e) {
                        this.error = 'Could not reach the server. Please try again.';
                    } finally {
                        this.rescheduleLoading = false;
                    }
                },
                async submitReschedule() {
                    if (!this.rescheduleDate || this.busy) return;
                    this.busy = true;
                    this.error = '';
                    try {
                        const res = await fetch(this.urls.onsiteReschedule, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ date: this.rescheduleDate }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.error = Object.values(data.errors || {}).flat()[0] || data.message || 'Could not reschedule the appointment.';
                            return;
                        }
                        this.app = data.application;
                        this.rescheduleOpen = false;
                        this.rescheduleDates = [];
                    } catch (e) {
                        this.error = 'Network error — check your connection and try again.';
                    } finally {
                        this.busy = false;
                    }
                },

                signOut() { this.$refs.logoutForm.submit(); },
            };
        }
    </script>

    <div x-data="trackData()" class="flex min-h-screen flex-col bg-[#F4F6F9] font-sans">
        <form x-ref="logoutForm" method="POST" action="{{ route('admission.logout') }}" class="hidden">@csrf</form>

        {{-- ================= HEADER ================= --}}
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-[#eef0f2] bg-white px-6 py-4 sm:px-12">
            <a href="{{ route('apply.now') }}" class="flex items-center gap-2.5">
                <x-mmsc-logo class="h-9.5 w-7.25" />
                <div>
                    <div class="font-serif text-base font-bold text-mmsc-blue">Admissions</div>
                    <div class="text-[11.5px] font-semibold tracking-[.02em] text-[#8a95a3]">Application Tracking Portal</div>
                </div>
            </a>

            <template x-if="identity">
                <div class="relative">
                    <button @click="profileMenuOpen = !profileMenuOpen" class="flex items-center gap-2.5 rounded-full border-[1.5px] border-[#e0e2e6] bg-white py-1.5 pl-1.5 pr-3.5">
                        <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-mmsc-blue text-[13px] font-bold text-white" x-text="initials"></span>
                        <span class="max-w-55 overflow-hidden text-ellipsis whitespace-nowrap text-left text-[12.5px] font-bold text-[#334153]" x-text="identity.email"></span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" class="flex-none transition-transform" :class="profileMenuOpen ? 'rotate-180' : ''"><path d="M6 9l6 6 6-6" stroke="#697585" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                    <div x-show="profileMenuOpen" x-cloak @click.outside="profileMenuOpen = false" x-transition class="absolute right-0 top-[calc(100%+8px)] z-20 flex w-55 flex-col rounded-xl border border-[#eef1f4] bg-white p-2 shadow-[0_12px_30px_rgba(13,47,82,.18)]">
                        <div class="mb-1 border-b border-[#f0f2f4] px-3 py-2.5 text-xs text-[#8a95a3]">Signed in as<br><strong class="text-[#0D2530]" x-text="identity.email"></strong></div>
                        <a :href="urls.track" class="rounded-lg px-3 py-2.5 text-[13.5px] text-[#334153] hover:bg-[#f7f9fb]">My Application Status</a>
                        <a :href="urls.landing" class="rounded-lg px-3 py-2.5 text-[13.5px] text-[#334153] hover:bg-[#f7f9fb]">Back to Website</a>
                        <button @click="signOut()" class="rounded-lg px-3 py-2.5 text-left text-[13.5px] text-[#d64545] hover:bg-[#fdf5f5]">Sign Out</button>
                    </div>
                </div>
            </template>
        </header>

        <main class="flex flex-1 justify-center px-4 py-10 sm:px-6 sm:py-14">

            {{-- ================= GATE: signed out ================= --}}
            <div x-show="gate === 'signed_out'" x-cloak class="h-fit w-full max-w-[480px]">
                <div class="overflow-hidden rounded-md border border-[#dfe3e8] bg-white shadow-[0_12px_32px_rgba(13,37,48,.08)]">
                    <div class="border-b border-[#e6e9ed] px-6 pb-7 pt-9 text-center sm:px-11">
                        <x-mmsc-logo class="mx-auto mb-3.5 h-11 w-8.5" />
                        <div class="text-[10.5px] font-bold uppercase tracking-[.16em] text-[#8a95a3]">My Messiah School of Cavite</div>
                        <h1 class="mt-2 font-serif text-[23px] font-bold leading-snug text-[#0D2530]">Application Tracking Portal</h1>
                        <div class="mx-auto mt-4 h-0.5 w-9 bg-[#C9A54A]"></div>
                        <p class="mt-4 text-[13.5px] leading-relaxed text-[#697585]">Sign in with the same Google account you applied with to see your status, your schedule, and anything the Registrar still needs from you.</p>
                    </div>
                    <div class="px-6 pb-8 pt-7 sm:px-11">
                        @if ($googleConfigured)
                            <a href="{{ route('admission.google.redirect', ['return' => 'tracking']) }}" class="flex w-full items-center justify-center gap-2.5 rounded border-none bg-mmsc-blue px-5 py-3.5 text-[14.5px] font-bold text-white">
                                <span class="flex h-5 w-5 flex-none items-center justify-center rounded-sm bg-white">
                                    <svg width="13" height="13" viewBox="0 0 18 18"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.18l-2.908-2.259c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.71c-.18-.54-.282-1.117-.282-1.71s.102-1.17.282-1.71V4.958H.957C.348 6.173 0 7.548 0 9s.348 2.827.957 4.042l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.958L3.964 6.29C4.672 4.163 6.656 2.58 9 2.58z"/></svg>
                                </span>
                                Continue with Google
                            </a>
                        @else
                            <div class="rounded-lg border border-[#f2d9ad] bg-[#fff4e2] px-4 py-3.5 text-[13px] leading-relaxed text-[#7a5417]">
                                Google sign-in isn't configured on this server yet, so tracking is unavailable. Please contact the Admissions Office.
                            </div>
                        @endif

                        <div class="mt-6 flex overflow-hidden rounded border border-[#e6e9ed]">
                            <div class="flex-1 border-r border-[#e6e9ed] px-4 py-4">
                                <div class="text-[10px] font-extrabold uppercase tracking-[.1em] text-mmsc-blue">Your status</div>
                                <div class="mt-1.5 text-[12.5px] leading-snug text-[#5b6675]">Where your application stands, updated by the Registrar.</div>
                            </div>
                            <div class="flex-1 px-4 py-4">
                                <div class="text-[10px] font-extrabold uppercase tracking-[.1em] text-mmsc-blue">What's needed</div>
                                <div class="mt-1.5 text-[12.5px] leading-snug text-[#5b6675]">Re-upload flagged documents or submit what's still outstanding.</div>
                            </div>
                        </div>

                        <p class="mt-5 text-center text-[11.5px] leading-relaxed text-[#8a95a3]">We use your Google account to identify your application. There is no separate admission password.</p>
                    </div>
                </div>
            </div>

            {{-- ================= GATE: signed in, nothing on file ================= --}}
            <div x-show="gate === 'no_application'" x-cloak class="flex h-fit w-full max-w-[440px] flex-col items-center gap-3.5 rounded-2xl bg-white px-10 py-11 text-center shadow-[0_8px_24px_rgba(13,47,82,.07)]">
                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-[#fdf2e3]">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none"><path d="M12 9v4m0 4h.01M10.3 3.9L2.5 17a2 2 0 001.7 3h15.6a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" stroke="#C97A1F" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h1 class="m-0 font-serif text-[21px] font-extrabold text-[#0D2530]">No Application Found</h1>
                <p class="m-0 text-sm leading-relaxed text-[#697585]">We couldn't find an application linked to this Google account. If you already applied, check that you signed in with the same email you used then.</p>
                <a :href="urls.applyNow" class="mt-1 w-full rounded-[9px] bg-mmsc-blue px-5 py-3.5 text-center text-[14.5px] font-bold text-white">Start a New Application</a>
                <button @click="signOut()" class="p-1 text-[13px] font-semibold text-[#8a95a3]">Sign out</button>
            </div>

            {{-- ================= GATE: draft in progress ================= --}}
            <div x-show="gate === 'draft'" x-cloak class="flex h-fit w-full max-w-[440px] flex-col items-center gap-3.5 rounded-2xl bg-white px-10 py-11 text-center shadow-[0_8px_24px_rgba(13,47,82,.07)]">
                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-[#eaf3fb]">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none"><path d="M12 8v5M12 16.5h.01" stroke="#0D4C8F" stroke-width="2" stroke-linecap="round"/><circle cx="12" cy="12" r="9" stroke="#0D4C8F" stroke-width="1.6"/></svg>
                </div>
                <h1 class="m-0 font-serif text-[21px] font-extrabold text-[#0D2530]">Your application isn't submitted yet</h1>
                <p class="m-0 text-sm leading-relaxed text-[#697585]">There's nothing to track until you submit. Pick up where you left off — everything you've filled in has been saved.</p>
                <a :href="urls.applyNow" class="mt-1 w-full rounded-[9px] bg-mmsc-blue px-5 py-3.5 text-center text-[14.5px] font-bold text-white">Continue My Application</a>
            </div>

            {{-- ================= GATE: tracking ================= --}}
            <template x-if="gate === 'tracking'">
                <div class="flex h-fit w-full max-w-[640px] flex-col gap-4.5">

                    <div x-show="error" x-cloak class="flex items-start gap-2.5 rounded-[10px] border border-[#f5c2c2] bg-[#fdecec] px-4 py-3.5 text-[13px] leading-relaxed text-[#a12b2b]">
                        <span class="flex-none font-bold">⚠</span><span x-text="error"></span>
                    </div>

                    {{-- ---------- Archived: rejected or expired ---------- --}}
                    <template x-if="app.archived">
                        <div class="flex flex-col gap-4.5 rounded-2xl bg-white p-8 shadow-[0_8px_24px_rgba(13,47,82,.07)]">
                            <div class="text-[11px] font-extrabold uppercase tracking-[.08em] text-[#8a95a3]">Application · Archived (read-only)</div>
                            <div class="flex gap-2.5 rounded-[10px] border border-[#f2d9ad] bg-[#fff4e2] px-4.5 py-4">
                                <span class="flex-none font-bold text-[#7a5417]">⚠</span>
                                <span class="text-[13.5px] leading-relaxed text-[#7a5417]" x-text="app.archived_message"></span>
                            </div>
                            <div class="flex flex-col gap-1">
                                <h2 class="m-0 font-serif text-xl font-extrabold text-[#0D2530]" x-text="app.name"></h2>
                                <div class="text-[13px] text-[#8a95a3]"><span x-text="app.grade_label"></span> · Ref <span x-text="app.reference_code"></span></div>
                            </div>
                            {{-- Reactivation is the Registrar's call, not a self-service
                                 button — a released slot may already be taken. --}}
                            <div class="rounded-[10px] border border-[#cfe0f3] bg-[#eaf3fb] px-4 py-3.5 text-[13px] leading-relaxed text-[#1d4b7a]">
                                Still hoping to enroll? Contact the Office of the Registrar at
                                <a href="mailto:admissions@mmsc.edu.ph" class="font-semibold underline">admissions@mmsc.edu.ph</a>
                                — they can reactivate this application while slots remain.
                            </div>
                        </div>
                    </template>

                    {{-- ---------- Live application ---------- --}}
                    <template x-if="!app.archived">
                        <div class="flex flex-col gap-4.5">

                            <div class="rounded-2xl bg-white p-8 shadow-[0_8px_24px_rgba(13,47,82,.07)]">
                                <div class="text-xs font-semibold text-[#8a95a3]">Application No. <span x-text="app.reference_code"></span></div>
                                <h1 class="m-0 mt-1.5 font-serif text-[26px] font-bold leading-tight" :style="{ color: app.status_color.fg }" x-text="app.status_label"></h1>
                                <div class="mt-2 text-[13.5px] text-[#697585]">
                                    <span x-text="app.name"></span> · <span x-text="app.grade_label"></span> · Submitted <span x-text="app.submitted"></span>
                                </div>

                                <div class="mt-5 flex flex-wrap items-center justify-between gap-3.5 rounded-[10px] border border-[#cfe0f3] bg-[#eaf3fb] px-4.5 py-3.5">
                                    <div>
                                        <div class="text-[11px] font-extrabold uppercase tracking-[.06em] text-mmsc-blue">Your Application Code</div>
                                        <div class="mt-0.75 font-serif text-[19px] font-extrabold tracking-[.02em] text-[#0D2530]" x-text="app.reference_code"></div>
                                    </div>
                                    <template x-if="app.days_left !== null">
                                        <div class="text-right text-[11.5px] leading-snug text-[#1d4b7a]">
                                            Valid until <strong x-text="app.expires_at"></strong><br>
                                            <span x-text="app.days_left + ' day(s) left'"></span>
                                        </div>
                                    </template>
                                </div>

                                <div class="mt-6 text-[11px] font-extrabold uppercase tracking-[.06em] text-mmsc-blue">Current status</div>
                                <div class="mt-2.5 flex gap-2.5 rounded-[9px] border border-[#eef1f4] bg-[#f7f9fb] px-4 py-3.5 text-[13px] leading-relaxed text-[#5b6675]">
                                    <span class="flex-none font-bold">ⓘ</span><span x-text="app.status_note"></span>
                                </div>

                                <div class="mt-6 text-[11px] font-extrabold uppercase tracking-[.06em] text-mmsc-blue">Admission progress</div>
                                <div class="mt-4 flex items-start">
                                    <template x-for="step in app.steps" :key="step.label">
                                        <div class="flex min-w-0 flex-1 flex-col items-center gap-2">
                                            <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full text-sm font-bold"
                                                :class="step.done ? 'bg-[#2f9e58] text-white' : (step.current ? 'bg-mmsc-blue text-white' : 'bg-[#e6e9ed] text-[#8a95a3]')">
                                                <span x-text="step.done ? '✓' : step.number"></span>
                                            </div>
                                            <div class="text-center text-[11.5px] leading-tight"
                                                :class="step.current ? 'font-bold text-[#0D2530]' : 'font-semibold text-[#8a95a3]'"
                                                x-text="step.label"></div>
                                        </div>
                                    </template>
                                </div>

                                <template x-if="app.onsite_schedule">
                                    <div class="mt-4 flex flex-col gap-2 rounded-[10px] border border-[#cfe0f3] bg-[#eaf3fb] px-5 py-4.5">
                                        <div class="text-[13.5px] font-bold text-mmsc-blue">Your Onsite Verification Is Scheduled</div>
                                        <div class="text-[13px] leading-relaxed text-[#1d4b7a]">Your application has passed digital screening. Please visit MMSC for onsite document verification and submission of your original documents.</div>
                                        <div class="grid gap-1 text-[13px] text-[#1d4b7a]">
                                            <div><strong>Date:</strong> <span x-text="app.onsite_schedule"></span></div>
                                            <div><strong>Operating hours:</strong> <span x-text="app.onsite_hours"></span></div>
                                            <div><strong>Location:</strong> <span x-text="app.onsite_location"></span></div>
                                            <div><strong>Status:</strong> Appointment Confirmed</div>
                                        </div>
                                        <div class="text-[13px] leading-relaxed text-[#1d4b7a]">Please arrive within the scheduled day's operating hours and bring the original copies of the documents you uploaded, along with your printed Application Form.</div>
                                        <template x-if="app.registrar_remarks">
                                            <div class="text-[13px] leading-relaxed text-[#1d4b7a]"><strong>Note:</strong> <span x-text="app.registrar_remarks"></span></div>
                                        </template>
                                        <template x-if="app.can_reschedule">
                                            <div class="mt-1"><button type="button" @click="openReschedule()" class="rounded-lg border border-[#0d4c8f] bg-white px-3.5 py-2 text-[12px] font-bold text-[#0d4c8f]">Request Different Date</button></div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="app.enrolled">
                                    <div class="mt-4 flex flex-col gap-2 rounded-[10px] border border-[#bfe8cf] bg-[#eafbf0] px-5 py-4.5">
                                        <div class="text-[13.5px] font-bold text-[#1f7a44]" x-text="app.enrolled_headline"></div>
                                        <div class="text-[13px] leading-relaxed text-[#2c6b45]" x-text="app.status_note"></div>
                                    </div>
                                </template>
                            </div>

                            <div x-show="rescheduleOpen" x-cloak @click="rescheduleOpen = false" class="fixed inset-0 z-[250] flex items-center justify-center bg-slate-900/60 p-3 sm:p-8">
                                <div @click.stop class="flex max-h-[calc(100vh-1.5rem)] w-full max-w-[520px] flex-col overflow-hidden rounded-2xl bg-white shadow-2xl sm:max-h-[calc(100vh-4rem)]">
                                    <div class="flex-none border-b border-[#eef1f4] px-6 py-5">
                                        <div class="text-[16px] font-bold text-[#0D2530]">Request a Different Date</div>
                                        <div class="mt-1 text-[12.5px] text-[#697585]">Current appointment: <strong x-text="app.onsite_schedule"></strong></div>
                                    </div>
                                    <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-6 py-5">
                                        <div class="flex flex-col gap-3">
                                            <p class="m-0 text-[13px] leading-relaxed text-[#697585]">Choose an available working day within the scheduling period. Confirming changes your appointment immediately; the current date stays booked unless the new date is confirmed.</p>
                                            <div x-show="rescheduleLoading" class="py-4 text-center text-[13px] text-[#8a95a3]">Checking available dates…</div>
                                            <template x-for="slot in rescheduleDates" :key="slot.date">
                                                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border px-4 py-3 text-[13px]"
                                                    :class="rescheduleDate === slot.date ? 'border-mmsc-blue bg-[#eaf3fb]' : 'border-[#e0e2e6]'">
                                                    <span class="flex items-center gap-2.5"><input type="radio" name="reschedule-date" :value="slot.date" x-model="rescheduleDate"><strong x-text="slot.date_label"></strong></span>
                                                    <span class="text-[11.5px] text-[#697585]" x-text="slot.remaining + ' slots remaining'"></span>
                                                </label>
                                            </template>
                                            <div x-show="!rescheduleLoading && !rescheduleDates.length" class="rounded-lg bg-[#f7f9fb] px-4 py-3 text-[12.5px] text-[#697585]">There are no available working days with remaining capacity in the scheduling period. Please contact the Office of the Registrar.</div>
                                            <div x-show="error" x-cloak class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-[12.5px] text-red-700" x-text="error"></div>
                                        </div>
                                    </div>
                                    <div class="flex flex-none justify-end gap-2 border-t border-[#eef1f4] bg-[#f8fafc] px-6 py-4">
                                        <button type="button" @click="rescheduleOpen = false" class="rounded-lg border border-[#e0e2e6] bg-white px-4 py-2.5 text-[12.5px] font-semibold text-[#697585]">Cancel</button>
                                        <button type="button" @click="submitReschedule()" :disabled="!rescheduleDate || busy" class="rounded-lg bg-mmsc-blue px-4 py-2.5 text-[12.5px] font-bold text-white disabled:cursor-not-allowed disabled:opacity-50" x-text="busy ? 'Updating…' : 'Confirm New Date'"></button>
                                    </div>
                                </div>
                            </div>

                            {{-- ---------- Action needed ----------
                                 The point of the whole page: an applicant with no
                                 portal account has nowhere else to answer a flag or
                                 hand in a deferred document. --}}
                            <template x-if="app.actions.length">
                                <div class="flex flex-col gap-3.5 rounded-2xl border-[1.5px] border-[#f2d9ad] bg-white px-7 py-6 shadow-[0_8px_24px_rgba(13,47,82,.07)]">
                                    <div class="text-[11px] font-extrabold uppercase tracking-[.08em] text-[#7a5417]">Action needed from you</div>
                                    <template x-for="item in app.actions" :key="item.key">
                                        <div class="flex flex-col gap-2 rounded-xl border border-[#f2d9ad] bg-[#fffaf1] px-4.5 py-4">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-[13.5px] font-bold text-[#0D2530]" x-text="item.name"></span>
                                                <span class="rounded px-2 py-0.75 text-[10px] font-extrabold tracking-[.06em]"
                                                    :style="{ background: item.status_color.bg, color: item.status_color.fg }"
                                                    x-text="item.status_label"></span>
                                                <span x-show="item.overdue" class="rounded bg-[#fdecec] px-2 py-0.75 text-[10px] font-extrabold tracking-[.06em] text-[#a12b2b]">PAST DUE</span>
                                            </div>

                                            <div x-show="item.reason" x-cloak class="text-[12.5px] leading-relaxed text-[#8a6a35]" x-text="item.reason"></div>
                                            <div x-show="item.kind === 'outstanding'" x-cloak class="text-[12.5px] leading-relaxed text-[#8a6a35]">
                                                Approved for later submission<span x-show="item.deadline">, due <strong x-text="item.deadline"></strong></span>. Upload it as soon as your previous school releases it.
                                            </div>

                                            {{-- A <label> forwards its clicks to the first labelable
                                                 element inside it, so each one wraps its file input
                                                 and nothing else clickable. --}}
                                            <label class="inline-flex cursor-pointer items-center gap-2 self-start rounded-lg bg-[#eaf3fb] px-4 py-2.25 text-[13px] font-bold text-mmsc-blue">
                                                <span x-text="item.kind === 'replace' ? 'Upload replacement' : 'Upload document'"></span>
                                                <input type="file" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="upload(item.key, $event.target.files)">
                                            </label>

                                            <template x-if="item.needs_affidavit">
                                                <div class="flex flex-col gap-2 border-t border-dashed border-[#f2d9ad] pt-3">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="text-[12.5px] font-bold text-[#0D2530]">Affidavit of Undertaking</span>
                                                        <span class="rounded bg-[#fff4e2] px-2 py-0.75 text-[10px] font-extrabold tracking-[.06em] text-[#a16207]" x-text="item.affidavit_label"></span>
                                                    </div>
                                                    <div class="text-[12.5px] leading-relaxed text-[#8a6a35]">
                                                        <template x-if="item.affidavit_reason"><span x-text="item.affidavit_reason"></span></template>
                                                        <template x-if="!item.affidavit_reason"><span>MMSC asks for a signed Affidavit of Undertaking for this document before temporary enrollment can be finalised.</span></template>
                                                    </div>
                                                    <label class="inline-flex cursor-pointer items-center gap-2 self-start rounded-lg bg-[#eaf3fb] px-4 py-2.25 text-[13px] font-bold text-mmsc-blue">
                                                        Upload signed affidavit
                                                        <input type="file" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="upload(item.key, $event.target.files, 'affidavit')">
                                                    </label>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            {{-- ---------- Outstanding while temporarily enrolled ---------- --}}
                            <template x-if="app.enrolled && app.outstanding.length">
                                <div class="flex flex-col gap-3 rounded-2xl border border-[#eef1f4] bg-white px-7 py-6 shadow-[0_8px_24px_rgba(13,47,82,.07)]">
                                    <div class="text-[11px] font-extrabold uppercase tracking-[.08em] text-mmsc-blue">Still outstanding</div>
                                    <template x-for="doc in app.outstanding" :key="doc.name">
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-4 py-3"
                                            :class="doc.overdue ? 'border-[#f5c2c2] bg-[#fdecec]' : 'border-[#eef1f4] bg-[#f7f9fb]'">
                                            <span class="text-[13px] font-semibold text-[#334153]" x-text="doc.name"></span>
                                            <span class="text-[12.5px] font-semibold" :class="doc.overdue ? 'text-[#a12b2b]' : 'text-[#697585]'">Due <span x-text="doc.deadline"></span></span>
                                        </div>
                                    </template>
                                    <div class="text-[12.5px] leading-relaxed text-[#8a95a3]">Your records, including the SF10, stay on hold until this is submitted and verified.</div>
                                </div>
                            </template>

                            {{-- ---------- Fee assessment ----------
                                 Shown from Awaiting Payment onward so a family
                                 arrives at the window already knowing the figure,
                                 and keeps the record of it afterwards. --}}
                            <template x-if="app.billing">
                                <div class="flex flex-col gap-3.5 rounded-2xl border border-[#eef1f4] bg-white px-7 py-6 shadow-[0_8px_24px_rgba(13,47,82,.07)]">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="text-[11px] font-extrabold uppercase tracking-[.08em] text-mmsc-blue">Your assessment</div>
                                        <span class="text-[11.5px] text-[#8a95a3]"><span x-text="app.billing.grade_label"></span> · <span x-text="app.billing.plan_label"></span></span>
                                    </div>

                                    <div class="flex flex-col gap-2 text-[13px]">
                                        <div class="flex justify-between text-[#5b6675]"><span>Tuition</span><span x-text="app.billing.tuition"></span></div>
                                        <div class="flex justify-between text-[#5b6675]"><span>Other fees</span><span x-text="app.billing.other_fees"></span></div>
                                        <template x-if="app.billing.subsidy_amount">
                                            <div class="flex justify-between font-semibold text-[#1f7a44]">
                                                <span x-text="app.billing.subsidy_label"></span><span x-text="app.billing.subsidy_amount"></span>
                                            </div>
                                        </template>
                                        <div class="mt-1 flex justify-between border-t border-[#eef1f4] pt-2.5 text-[14px] font-bold text-[#0D2530]">
                                            <span>Total for the year</span><span x-text="app.billing.net_total"></span>
                                        </div>
                                    </div>

                                    <div x-show="app.billing.due_now_amount > 0" x-cloak class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#f2d9ad] bg-[#fff4e2] px-4.5 py-3.5">
                                        <span class="text-[13px] font-bold text-[#7a5417]">Due at the Cashier now</span>
                                        <span class="text-[18px] font-extrabold text-[#7a5417]" x-text="app.billing.due_now"></span>
                                    </div>

                                    <div x-show="app.billing.installments" x-cloak class="text-[12.5px] leading-relaxed text-[#697585]">
                                        After enrollment: <strong class="text-[#0D2530]" x-text="app.billing.installments"></strong>,
                                        billed on the <span x-text="app.billing.plan_label"></span> schedule.
                                    </div>

                                    <template x-if="app.billing.receipts.length">
                                        <div class="flex flex-col gap-2 border-t border-[#eef1f4] pt-3.5">
                                            <div class="text-[11px] font-extrabold uppercase tracking-[.08em] text-[#8a95a3]">Official receipts</div>
                                            <template x-for="r in app.billing.receipts" :key="r.or_number">
                                                <div class="flex flex-wrap items-center justify-between gap-2 text-[12.5px]">
                                                    <span class="font-semibold text-[#334153]" x-text="r.or_number"></span>
                                                    <span class="text-[#8a95a3]"><span x-text="r.method"></span> · <span x-text="r.paid_at"></span></span>
                                                    <span class="font-bold text-[#0D2530]" x-text="r.amount"></span>
                                                </div>
                                            </template>
                                            <div class="flex justify-between border-t border-[#eef1f4] pt-2 text-[13px] font-bold text-[#0D2530]">
                                                <span>Balance for the year</span><span x-text="app.billing.outstanding"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            {{-- ---------- What to bring ---------- --}}
                            <template x-if="app.show_prep_docs">
                                <div class="flex flex-col gap-3 rounded-2xl border border-[#eef1f4] bg-white px-7 py-6 shadow-[0_8px_24px_rgba(13,47,82,.07)]">
                                    <div class="text-[11px] font-extrabold uppercase tracking-[.08em] text-mmsc-blue">What to prepare</div>
                                    <div class="text-[13px] leading-relaxed text-[#5b6675]">Bring the original hard copies of your requirements to your campus visit:</div>
                                    <div class="mt-1 flex flex-col gap-2.75">
                                        <template x-for="doc in app.prep_docs" :key="doc">
                                            <div class="flex items-start gap-2.5 text-[13.5px] leading-snug text-[#334153]">
                                                <span class="mt-1.75 h-1.25 w-1.25 flex-none rounded-full bg-mmsc-blue"></span><span x-text="doc"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            {{-- ---------- Portal access (JHS / SHS only) ---------- --}}
                            <template x-if="app.portal.choice_offered">
                                <div class="flex flex-col gap-3 rounded-2xl border border-[#eef1f4] bg-white px-7 py-6 shadow-[0_8px_24px_rgba(13,47,82,.07)]">
                                    <div class="text-[11px] font-extrabold uppercase tracking-[.08em] text-mmsc-blue">Portal access after enrollment</div>
                                    <div class="text-[13px] leading-relaxed text-[#5b6675]">
                                        The <strong class="text-[#0D2530]">Parent Portal is always issued</strong> — it stays the main account for enrollment, payments, and clearance.
                                        <template x-if="app.portal.will_issue_student"><span> The learner will also get their own Student Portal login.</span></template>
                                        <template x-if="!app.portal.will_issue_student"><span> You've chosen not to issue a separate student login.</span></template>
                                    </div>
                                    <button @click="openPortalModal()" :disabled="app.portal.student_issued"
                                        class="self-start rounded-lg border-[1.5px] border-[#e0e2e6] bg-white px-4.5 py-2.5 text-[13px] font-bold text-[#334153] disabled:opacity-50">
                                        <span x-text="app.portal.student_issued ? 'Accounts already issued' : 'Change this'"></span>
                                    </button>
                                    <div x-show="!app.portal.access_enabled" x-cloak class="rounded-lg border border-[#cfe0f3] bg-[#eaf3fb] px-4 py-3 text-[12.5px] leading-relaxed text-[#1d4b7a]">
                                        Portal sign-in opens shortly before classes begin. Your account is reserved either way — we'll email your details when it's ready.
                                    </div>
                                </div>
                            </template>

                            {{-- ---------- Email notifications ---------- --}}
                            <div class="flex flex-col gap-3.5 rounded-2xl bg-white px-7 py-6 shadow-[0_8px_24px_rgba(13,47,82,.07)]">
                                <div>
                                    <div class="text-[11px] font-extrabold uppercase tracking-[.08em] text-mmsc-blue">Email notifications</div>
                                    <div class="mt-0.25 text-[12.5px] text-[#8a95a3]">We'll email you whenever:</div>
                                </div>
                                <div class="flex flex-col gap-2.75 text-[13.5px] text-[#334153]">
                                    @foreach ([
                                        'A document needs to be replaced',
                                        'Your application is approved and your onsite schedule is ready',
                                        'Your "To Follow" request is approved or declined',
                                        'Enrollment has been completed',
                                    ] as $notice)
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex h-4.5 w-4.5 flex-none items-center justify-center rounded-full bg-[#eafbf0]">
                                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none"><path d="M5 13l4 4L19 7" stroke="#1f7a44" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            </span>
                                            <span>{{ $notice }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <a :href="urls.downloadForm" class="flex items-center gap-4 rounded-2xl bg-[#093A6EEB] px-6 py-5">
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm font-semibold text-white">Download E-Application Form</div>
                                    <div class="mt-0.5 text-xs text-[#B4B7BB]">Bring a printed, signed copy to your onsite visit</div>
                                </div>
                                <span class="flex flex-none items-center gap-1.75 rounded-full border border-[#B6D3F2] px-4 py-2.25 text-[12.5px] font-bold text-white">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none"><path d="M12 4v11M12 15l-4-4M12 15l4-4M5 19h14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    Download
                                </span>
                            </a>

                            <div class="flex flex-col gap-1 rounded-2xl bg-[#093A6E] px-7 py-6">
                                <div class="font-serif text-[15px] font-bold text-white">Need Help?</div>
                                <div class="mt-1.5 text-[13px] text-[#c7d4e3]">Admissions Office</div>
                                <div class="text-[13px] text-[#c7d4e3]">Monday – Friday, 8:00 AM – 5:00 PM</div>
                                <a href="mailto:admissions@mmsc.edu.ph" class="mt-1.5 text-[13px] text-[#9fc1e8]">admissions@mmsc.edu.ph</a>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </main>

        {{-- ================= Student Portal Access modal ================= --}}
        <div x-show="portalModalOpen" x-cloak @click="portalModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center bg-[#0a1423]/50 p-6">
            <div @click.stop class="flex w-full max-w-[480px] flex-col gap-4.5 rounded-2xl bg-white p-8 shadow-[0_20px_50px_rgba(0,0,0,.25)]">
                <div>
                    <div class="font-serif text-[19px] font-extrabold text-[#0D2530]">Student Portal Access</div>
                    <div class="mt-1.5 text-[13.5px] leading-relaxed text-[#697585]">The <strong>Parent Portal is always active</strong> — it stays the main account for admission, payments, and clearance. Choose whether the student also gets their own login.</div>
                </div>
                <div class="flex flex-col gap-2.5">
                    @foreach ([['value' => 'false', 'label' => 'Parent Portal only', 'sub' => 'No student login is created. The parent handles enrollment, clearance, payments, and document requests.'], ['value' => 'true', 'label' => 'Create a Student Portal after enrollment', 'sub' => 'Once officially enrolled, the learner gets their own login for clearance, documents, and announcements. Parents keep full visibility.']] as $choice)
                        <button type="button" @click="portalChoice = {{ $choice['value'] }}"
                            :class="portalChoice === {{ $choice['value'] }} ? 'border-mmsc-blue bg-[#f5f9fe]' : 'border-[#e0e2e6] bg-white'"
                            class="flex items-start gap-3 rounded-[11px] border-[1.5px] px-4.5 py-4 text-left">
                            <span class="mt-0.5 flex h-4 w-4 flex-none items-center justify-center rounded-full border-2"
                                :class="portalChoice === {{ $choice['value'] }} ? 'border-mmsc-blue' : 'border-[#c7cdd6]'">
                                <span x-show="portalChoice === {{ $choice['value'] }}" class="h-1.75 w-1.75 rounded-full bg-mmsc-blue"></span>
                            </span>
                            <span>
                                <span class="block text-sm font-bold text-[#0D2530]">{{ $choice['label'] }}</span>
                                <span class="mt-0.5 block text-[12.5px] leading-snug text-[#697585]">{{ $choice['sub'] }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>
                <div class="mt-1 flex justify-end gap-2.5">
                    <button @click="portalModalOpen = false" class="rounded-[9px] border-[1.5px] border-[#e0e2e6] bg-white px-5 py-3 text-sm font-bold text-[#697585]">Cancel</button>
                    <button @click="savePortalChoice()" :disabled="busy" class="rounded-[9px] bg-mmsc-blue px-5 py-3 text-sm font-bold text-white disabled:opacity-60">Save Changes</button>
                </div>
            </div>
        </div>

        <footer class="bg-[#093A6E] px-6 py-6 text-center text-xs text-[#c7d4e3] sm:px-12">
            © {{ now()->year }} My Messiah School of Cavite · Admissions Office
        </footer>
    </div>
</x-layout>
