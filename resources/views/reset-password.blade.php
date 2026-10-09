<x-layout title="Reset Password — myMMSC Portal" body-class="font-body">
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
        class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#0A2A50] p-4 sm:p-10"
    >
        <x-image-slot label="Students in uniform" src="login_bg.jpg" object-position="center 20%" class="absolute inset-0 h-full w-full" />
        <div class="pointer-events-none absolute inset-0" style="background: radial-gradient(circle at 50% 40%, rgba(10,42,80,.35) 0%, rgba(6,24,48,.88) 75%)"></div>
        <div class="pointer-events-none absolute inset-0" style="background: linear-gradient(100deg, #22222C2F, #1E303AEB, #3C361797)"></div>

        <form method="POST" action="{{ route('password.update') }}" class="relative flex w-full max-w-md flex-col gap-5.5 rounded-[18px] bg-white p-6 sm:p-10 shadow-[0_24px_60px_rgba(0,0,0,.35)]">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <h1 class="mb-1.5 font-serif text-[24px] font-extrabold text-mmsc-blue">Reset Password</h1>
            </div>

            @if ($errors->any())
                <div class="rounded-[9px] border border-red-200 bg-red-50 px-3.5 py-3 text-[13px] font-medium text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="flex flex-col gap-1.5">
                <label class="text-[13px] font-semibold text-[#334153]">Email Address</label>
                <input type="email" name="email" value="{{ old('email', $email) }}" required placeholder="you@mmsc.edu.ph" aria-describedby="email-error" @error('email') aria-invalid="true" @enderror class="rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm outline-none">
                <x-form-error name="email" />
            </div>

            <div class="flex flex-col gap-3.5">
                <div class="flex flex-col gap-1.5">
                    <label class="text-[13px] font-semibold text-[#334153]">New Password</label>
                    <div class="relative flex items-center">
                        <input :type="showPassword ? 'text' : 'password'" name="password" x-model="password" required minlength="8" pattern="(?=.*[A-Z])(?=.*[0-9]).{8,}" data-pattern-message="New Password must include an uppercase letter and a number." aria-label="New Password" placeholder="••••••••••••" aria-describedby="password-error" @error('password') aria-invalid="true" @enderror class="w-full rounded-[9px] border-[1.5px] border-[#e0e2e6] py-3 pl-3.5 pr-10 text-sm outline-none">
                        <button type="button" @click="showPassword = !showPassword" class="absolute right-2.5 flex items-center p-1 text-[#8a95a3]" aria-label="Toggle password visibility">
                            <svg x-show="!showPassword" width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" stroke="#8a95a3" stroke-width="1.8" /><circle cx="12" cy="12" r="3" stroke="#8a95a3" stroke-width="1.8" /></svg>
                            <svg x-show="showPassword" x-cloak width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M3 3l18 18" stroke="#8a95a3" stroke-width="1.8" stroke-linecap="round" /><path d="M9.9 5.2A10.6 10.6 0 0112 5c6.5 0 10 7 10 7a15.6 15.6 0 01-3.3 4.1M6.5 6.6C4 8.3 2 12 2 12s3.5 7 10 7c1.4 0 2.6-.3 3.7-.8" stroke="#8a95a3" stroke-width="1.8" stroke-linecap="round" /><path d="M9.9 14.1a3 3 0 004.2-4.2" stroke="#8a95a3" stroke-width="1.8" stroke-linecap="round" /></svg>
                        </button>
                    </div>
                    <x-form-error name="password" />
                </div>
                <div class="flex flex-col gap-1.5">
                    <label class="text-[13px] font-semibold text-[#334153]">Confirm Password</label>
                    <div class="relative flex items-center">
                        <input :type="showPassword ? 'text' : 'password'" name="password_confirmation" x-model="confirmation" required data-match-field="password" data-match-message="Password confirmation does not match." aria-label="Confirm Password" placeholder="••••••••••••" aria-describedby="password-confirmation-error" @error('password_confirmation') aria-invalid="true" @enderror class="w-full rounded-[9px] border-[1.5px] border-[#e0e2e6] py-3 pl-3.5 pr-10 text-sm outline-none">
                        <x-form-error name="password_confirmation" />
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-1.5 rounded-[9px] bg-[#f7f8f9] px-3.5 py-3">
                <p class="mb-0.5 text-xs font-semibold text-[#697585]">Password must contain:</p>
                <div class="flex items-center gap-1.75 text-[12.5px]" :class="lengthOk ? 'text-[#2f9e56]' : 'text-[#b7bec8]'">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M4 12l5 5L20 6" :stroke="lengthOk ? '#2f9e56' : '#b7bec8'" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    8+ characters
                </div>
                <div class="flex items-center gap-1.75 text-[12.5px]" :class="upperOk ? 'text-[#2f9e56]' : 'text-[#b7bec8]'">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M4 12l5 5L20 6" :stroke="upperOk ? '#2f9e56' : '#b7bec8'" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    Uppercase letter
                </div>
                <div class="flex items-center gap-1.75 text-[12.5px]" :class="numberOk ? 'text-[#2f9e56]' : 'text-[#b7bec8]'">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M4 12l5 5L20 6" :stroke="numberOk ? '#2f9e56' : '#b7bec8'" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    Number
                </div>
            </div>

            <button
                type="submit"
                :disabled="!canSubmit"
                :class="canSubmit ? 'bg-mmsc-blue text-white cursor-pointer' : 'bg-[#dde3ea] text-[#8a95a3] cursor-not-allowed'"
                class="rounded-[9px] py-3.5 text-[15px] font-bold"
            >Reset Password</button>

            <div class="border-t border-[#eef0f2] pt-4 text-center text-[13px]">
                <a href="{{ route('portal.login') }}" class="font-semibold text-mmsc-blue">← Back to Login</a>
            </div>
        </form>
    </div>
</x-layout>
