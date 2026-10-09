{{--
    First-login gate. Deliberately shares the reset-password screen's chrome and
    its live checklist — one password policy, stated identically wherever a
    password is set — but carries no way out except signing out. There is no
    portal shell around it on purpose: the middleware redirects every other
    route back here, so a sidebar would only offer links that bounce.
--}}
<x-layout title="Set Your Password — myMMSC Portal" body-class="font-body">
    <x-slot:head>
    </x-slot:head>

    <div
        x-data="{
            password: '',
            confirmation: '',
            showPassword: false,
            get lengthOk() { return this.password.length >= 8 },
            get upperOk() { return /[A-Z]/.test(this.password) },
            get numberOk() { return /[0-9]/.test(this.password) },
            get matchOk() { return this.confirmation.length > 0 && this.password === this.confirmation },
            get canSubmit() { return this.lengthOk && this.upperOk && this.numberOk && this.matchOk }
        }"
        class="relative flex min-h-screen items-center justify-center overflow-x-hidden overflow-y-auto bg-[#0A2A50] px-3 py-5 sm:px-6 sm:py-8"
    >
        <x-image-slot label="Students in uniform" src="img8-ms14hje6-qbwc.jpg" object-position="center 20%" class="absolute inset-0 h-full w-full" />
        <div class="pointer-events-none absolute inset-0" style="background: radial-gradient(circle at 50% 40%, rgba(10,42,80,.35) 0%, rgba(6,24,48,.88) 75%)"></div>
        <div class="pointer-events-none absolute inset-0" style="background: linear-gradient(100deg, #22222C2F, #1E303AEB, #3C361797)"></div>

        <form method="POST" action="{{ route('password.change.store') }}" class="relative my-2 flex w-full max-w-md flex-col gap-4 rounded-[18px] bg-white p-5 shadow-[0_24px_60px_rgba(0,0,0,.35)] sm:my-4 sm:gap-5 sm:p-8">
            @csrf

            <div class="flex items-center gap-3">
                <x-mmsc-logo class="h-11 w-11 flex-none" />
                <div class="min-w-0">
                    <h1 class="font-serif text-[22px] font-extrabold leading-tight text-mmsc-blue">Set Your Password</h1>
                    <p class="text-[12.5px] text-[#697585]">{{ auth()->user()->email }}</p>
                </div>
            </div>

            <details class="group rounded-[9px] border border-[#bfdbfe] bg-[#eff6ff] px-3.5 py-2.5 text-[12.5px] leading-relaxed text-[#1e40af]">
                <summary class="cursor-pointer font-semibold">Why do I need to change this password?</summary>
                <p class="mb-0 mt-1.5">For your security, the temporary password we emailed you has to be replaced before you can use your portal. You will only be asked this once.</p>
            </details>

            @if ($errors->any())
                <div class="rounded-[9px] border border-red-200 bg-red-50 px-3.5 py-3 text-[13px] font-medium text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="flex flex-col gap-1">
                <label class="text-[13px] font-semibold text-[#334153]">Temporary Password</label>
                <input :type="showPassword ? 'text' : 'password'" name="current_password" required placeholder="The password from your email" aria-label="Temporary Password" aria-describedby="current-password-error" @error('current_password') aria-invalid="true" @enderror class="rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-2.5 text-sm outline-none">
                <x-form-error name="current_password" />
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-x-4 sm:gap-y-3">
                <div class="flex flex-col gap-1 sm:col-span-2">
                    <label class="text-[13px] font-semibold text-[#334153]">New Password</label>
                    <div class="relative flex items-center">
                        <input :type="showPassword ? 'text' : 'password'" name="password" x-model="password" required minlength="8" pattern="(?=.*[A-Z])(?=.*[0-9]).{8,}" data-pattern-message="New Password must include an uppercase letter and a number." aria-label="New Password" placeholder="••••••••••••" aria-describedby="password-error" @error('password') aria-invalid="true" @enderror class="w-full rounded-[9px] border-[1.5px] border-[#e0e2e6] py-2.5 pl-3.5 pr-10 text-sm outline-none">
                        <button type="button" @click="showPassword = !showPassword" class="absolute right-2.5 flex items-center p-1 text-[#8a95a3]" aria-label="Toggle password visibility">
                            <svg x-show="!showPassword" width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" stroke="#8a95a3" stroke-width="1.8" /><circle cx="12" cy="12" r="3" stroke="#8a95a3" stroke-width="1.8" /></svg>
                            <svg x-show="showPassword" x-cloak width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M3 3l18 18" stroke="#8a95a3" stroke-width="1.8" stroke-linecap="round" /><path d="M9.9 5.2A10.6 10.6 0 0112 5c6.5 0 10 7 10 7a15.6 15.6 0 01-3.3 4.1M6.5 6.6C4 8.3 2 12 2 12s3.5 7 10 7c1.4 0 2.6-.3 3.7-.8" stroke="#8a95a3" stroke-width="1.8" stroke-linecap="round" /><path d="M9.9 14.1a3 3 0 004.2-4.2" stroke="#8a95a3" stroke-width="1.8" stroke-linecap="round" /></svg>
                        </button>
                    </div>
                    <x-form-error name="password" />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-[13px] font-semibold text-[#334153]">Confirm New Password</label>
                    <input :type="showPassword ? 'text' : 'password'" name="password_confirmation" x-model="confirmation" required data-match-field="password" data-match-message="Password confirmation does not match." aria-label="Confirm New Password" placeholder="••••••••••••" aria-describedby="password-confirmation-error" @error('password_confirmation') aria-invalid="true" @enderror class="w-full rounded-[9px] border-[1.5px] border-[#e0e2e6] py-2.5 pl-3.5 pr-10 text-sm outline-none">
                    <x-form-error name="password_confirmation" />
                </div>
            </div>

            <div class="rounded-[9px] bg-[#f7f8f9] px-3.5 py-2.5">
                <p class="mb-1 text-xs font-semibold text-[#697585]">Password must contain:</p>
                <div class="grid grid-cols-2 gap-x-3 gap-y-1.5">
                    <div class="flex items-center gap-1.75 text-[12px]" :class="lengthOk ? 'text-[#2f9e56]' : 'text-[#b7bec8]'">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M4 12l5 5L20 6" :stroke="lengthOk ? '#2f9e56' : '#b7bec8'" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        8+ characters
                    </div>
                    <div class="flex items-center gap-1.75 text-[12px]" :class="upperOk ? 'text-[#2f9e56]' : 'text-[#b7bec8]'">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M4 12l5 5L20 6" :stroke="upperOk ? '#2f9e56' : '#b7bec8'" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Uppercase letter
                    </div>
                    <div class="flex items-center gap-1.75 text-[12px]" :class="numberOk ? 'text-[#2f9e56]' : 'text-[#b7bec8]'">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M4 12l5 5L20 6" :stroke="numberOk ? '#2f9e56' : '#b7bec8'" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Number
                    </div>
                    <div class="flex items-center gap-1.75 text-[12px]" :class="matchOk ? 'text-[#2f9e56]' : 'text-[#b7bec8]'">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M4 12l5 5L20 6" :stroke="matchOk ? '#2f9e56' : '#b7bec8'" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Both entries match
                    </div>
                </div>
            </div>

            <button
                type="submit"
                :disabled="!canSubmit"
                :class="canSubmit ? 'bg-mmsc-blue text-white cursor-pointer' : 'bg-[#dde3ea] text-[#8a95a3] cursor-not-allowed'"
                class="rounded-[9px] py-3.5 text-[15px] font-bold"
            >Set Password & Continue</button>

            <div class="border-t border-[#eef0f2] pt-4 text-center text-[13px]">
                <button type="submit" form="logout-form" class="border-none bg-transparent font-semibold text-[#697585]">Sign out instead</button>
            </div>
        </form>

        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>
    </div>
</x-layout>
