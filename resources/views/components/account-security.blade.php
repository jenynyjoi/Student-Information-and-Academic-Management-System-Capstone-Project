{{--
    "My Account" — the two things every signed-in person can do about their own
    credentials, in one component used by all eleven portals.

    It replaced a card in the Accounting portal whose three buttons were all
    mockups: "Change password" flashed *"Password change link sent"* and sent
    nothing, "Re-enrol two-factor device" flashed *"Admin will approve"* and
    raised no request anywhere, and "Sign out of all devices" submitted the
    ordinary sign-out form and ended one session. A control that is trusted and
    does nothing is the thing this codebase refuses everywhere else — the health
    page that can go red, the backup light that reads UNKNOWN — so those three
    are gone and these two are real.

    **Deliberately NOT here: "sign out of all devices".** Ending another
    device's session needs Laravel's `AuthenticateSession` middleware, which this
    application does not run; without it `logoutOtherDevices()` rotates a token
    and leaves the other session working. Shipping the button anyway would put a
    reassuring lie on a security screen. It is a real feature and a real change,
    not a label.

    Self-contained `x-data` so it can sit inside any portal's own Alpine
    component without needing state from it, and posts to one shared endpoint —
    see App\Http\Controllers\Account\AccountSecurityController.
--}}
@props(['heading' => 'My Account'])

@php
    $user = auth()->user();
    $enrolled = $user?->two_factor_confirmed_at !== null;
    $requiredRole = \App\Support\TwoFactor::isRequiredRole($user);
    $enforced = \App\Support\SecurityPolicy::requiresTwoFactorForPrivileged();
@endphp

<div
    x-data="{
        form: { current_password: '', password: '', password_confirmation: '' },
        errors: {},
        busy: false,
        done: false,
        show: false,
        err(f) { return (this.errors[f] || [])[0] || '' },
        get lengthOk() { return this.form.password.length >= {{ \App\Support\SecurityPolicy::passwordMinLength() }} },
        get upperOk() { return {{ \App\Support\SecurityPolicy::passwordRequiresUpper() ? 'true' : 'false' }} ? /[A-Z]/.test(this.form.password) : true },
        get numberOk() { return {{ \App\Support\SecurityPolicy::passwordRequiresNumber() ? 'true' : 'false' }} ? /[0-9]/.test(this.form.password) : true },
        get matchOk() { return this.form.password_confirmation.length > 0 && this.form.password === this.form.password_confirmation },
        get canSubmit() { return this.form.current_password.length > 0 && this.lengthOk && this.upperOk && this.numberOk && this.matchOk && !this.busy },
        async submit() {
            if (!this.canSubmit) return
            this.busy = true; this.errors = {}; this.done = false
            try {
                const res = await fetch('{{ route('account.password') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(this.form),
                })
                const data = await res.json().catch(() => ({}))
                if (!res.ok) { this.errors = data.errors || {}; return }
                this.form = { current_password: '', password: '', password_confirmation: '' }
                this.done = true
            } catch (e) {
                this.errors = { current_password: ['Could not reach the server.'] }
            } finally { this.busy = false }
        },
    }"
    class="flex flex-col gap-4"
>
    @if ($heading)
        <div>
            <h2 class="m-0 text-[15px] font-bold text-slate-900 dark:text-white">{{ $heading }}</h2>
            <p class="m-0 mt-0.5 text-[11.5px] text-slate-400">
                Your own sign-in. Unlocking and suspending an account belong to the Administrator.
            </p>
        </div>
    @endif

    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">

        {{-- ---------------- Two-factor ---------------- --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                <div class="flex items-center gap-2">
                    <iconify-icon width="16"
                        icon="{{ $enrolled ? 'solar:shield-check-bold' : 'solar:shield-keyhole-linear' }}"
                        style="color:{{ $enrolled ? '#15803d' : ($requiredRole ? '#c2410c' : '#64748b') }}"></iconify-icon>
                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Two-factor authentication</div>
                </div>
                <div class="mt-0.5 text-[11.5px] text-slate-400">A code from your phone, as well as your password</div>
            </div>

            <div class="px-5 py-4.5">
                <div class="mb-3 inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10.5px] font-bold"
                     style="{{ $enrolled ? 'background:#dcfce7;color:#15803d' : ($requiredRole ? 'background:#fff7ed;color:#9a3412' : 'background:#f1f5f9;color:#475569') }}">
                    {{ $enrolled ? 'ON FOR YOUR ACCOUNT' : ($requiredRole ? 'REQUIRED FOR YOUR ROLE' : 'OPTIONAL') }}
                </div>

                <p class="m-0 text-[12px] leading-relaxed text-slate-600 dark:text-slate-300">
                    @if ($enrolled)
                        Set up {{ $user->two_factor_confirmed_at->diffForHumans() }}. You hold
                        <strong>{{ count((array) $user->two_factor_recovery_codes) }}</strong>
                        unused recovery {{ \Illuminate\Support\Str::plural('code', count((array) $user->two_factor_recovery_codes)) }}.
                    @elseif ($requiredRole && $enforced)
                        Your role requires this and the school has it switched on — set it up now.
                    @elseif ($requiredRole)
                        Your role can reach records for every learner in the school, so it will be required once the
                        school switches enforcement on. Setting it up early means you are not asked mid-task.
                    @else
                        Not required for your role. You can still turn it on — it means a stolen password alone is
                        not enough to reach your account.
                    @endif
                </p>

                <a href="{{ route('two-factor.setup') }}"
                   class="mt-3.5 inline-flex h-9 items-center rounded-lg px-3.75 text-xs font-semibold no-underline
                          {{ $enrolled
                              ? 'border border-slate-200 bg-white text-slate-600 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300'
                              : 'border-none bg-[#0d4c8f] text-white' }}">
                    {{ $enrolled ? 'View two-factor settings' : 'Set up two-factor' }}
                </a>
            </div>
        </div>

        {{-- ---------------- Change password ---------------- --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                <div class="flex items-center gap-2">
                    <iconify-icon icon="solar:key-linear" width="16" class="text-slate-400"></iconify-icon>
                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Change password</div>
                </div>
                <div class="mt-0.5 text-[11.5px] text-slate-400">{{ \App\Support\SecurityPolicy::passwordHint() }}</div>
            </div>

            <div class="px-5 py-4.5">
                <div x-show="done" x-cloak class="mb-3 rounded-lg border border-[#bbf7d0] bg-[#f0fdf4] px-3.5 py-2.5 text-[11.5px] font-semibold text-[#15803d]">
                    Your password has been changed.
                </div>

                <div class="flex flex-col gap-2.5">
                    <label class="block">
                        <span class="mb-1 block text-[11px] font-semibold text-slate-500">Current password</span>
                        <input :type="show ? 'text' : 'password'" x-model="form.current_password" autocomplete="current-password"
                               class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                        <span x-show="err('current_password')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('current_password')"></span>
                    </label>

                    <label class="block">
                        <span class="mb-1 block text-[11px] font-semibold text-slate-500">New password</span>
                        <input :type="show ? 'text' : 'password'" x-model="form.password" autocomplete="new-password"
                               class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                        <span x-show="err('password')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('password')"></span>
                    </label>

                    <label class="block">
                        <span class="mb-1 block text-[11px] font-semibold text-slate-500">Confirm new password</span>
                        <input :type="show ? 'text' : 'password'" x-model="form.password_confirmation" autocomplete="new-password"
                               class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                    </label>

                    {{-- The same live checklist the reset and first-login screens
                         show, built from the school's configured policy rather
                         than from literals — one password rule, stated
                         identically wherever a password is set. --}}
                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-[11px]">
                        <span :class="lengthOk ? 'text-[#15803d]' : 'text-slate-400'">
                            <span x-text="lengthOk ? '✓' : '○'"></span> At least {{ \App\Support\SecurityPolicy::passwordMinLength() }} characters
                        </span>
                        @if (\App\Support\SecurityPolicy::passwordRequiresUpper())
                            <span :class="upperOk ? 'text-[#15803d]' : 'text-slate-400'">
                                <span x-text="upperOk ? '✓' : '○'"></span> A capital letter
                            </span>
                        @endif
                        @if (\App\Support\SecurityPolicy::passwordRequiresNumber())
                            <span :class="numberOk ? 'text-[#15803d]' : 'text-slate-400'">
                                <span x-text="numberOk ? '✓' : '○'"></span> A number
                            </span>
                        @endif
                        <span :class="matchOk ? 'text-[#15803d]' : 'text-slate-400'">
                            <span x-text="matchOk ? '✓' : '○'"></span> Both entries match
                        </span>
                    </div>

                    <div class="mt-1 flex flex-wrap items-center gap-2.5">
                        <button @click="submit()" :disabled="!canSubmit"
                                :class="canSubmit ? 'bg-[#0d4c8f] text-white' : 'bg-[#dde3ea] text-[#8a95a3] cursor-not-allowed'"
                                class="h-9 rounded-lg border-none px-3.75 text-xs font-semibold">
                            <span x-text="busy ? 'Saving…' : 'Change password'"></span>
                        </button>
                        <label class="flex items-center gap-1.5 text-[11px] text-slate-500">
                            <input type="checkbox" x-model="show" class="h-3.5 w-3.5"> Show what I am typing
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
