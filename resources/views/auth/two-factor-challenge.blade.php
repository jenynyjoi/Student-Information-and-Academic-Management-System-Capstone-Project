{{--
    The second-factor challenge. Same chrome as enrollment and the first-login
    gate, for the same reason.

    Note what is deliberately absent: any indication of how many attempts are
    left. Telling somebody "2 of 5" hands an attacker a progress bar, which is
    the same reasoning that keeps the count off the login form's failure message.
--}}
<x-layout title="Two-Factor Verification — myMMSC Portal" body-class="font-body">
    <x-slot:head>
    </x-slot:head>

    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#0A2A50] p-4 sm:p-10">
        <x-image-slot label="Students in uniform" src="img8-ms14hje6-qbwc.jpg" object-position="center 20%" class="absolute inset-0 h-full w-full" />
        <div class="pointer-events-none absolute inset-0" style="background: radial-gradient(circle at 50% 40%, rgba(10,42,80,.35) 0%, rgba(6,24,48,.88) 75%)"></div>
        <div class="pointer-events-none absolute inset-0" style="background: linear-gradient(100deg, #22222C2F, #1E303AEB, #3C361797)"></div>

        <form method="POST" action="{{ route('two-factor.challenge.store') }}" class="relative flex w-full max-w-md flex-col gap-5 rounded-[18px] bg-white p-6 sm:p-10 shadow-[0_24px_60px_rgba(0,0,0,.35)]">
            @csrf

            <div class="flex items-center gap-3">
                <x-mmsc-logo class="h-11 w-11 flex-none" />
                <div class="min-w-0">
                    <h1 class="font-serif text-[22px] font-extrabold leading-tight text-mmsc-blue">Two-Factor Verification</h1>
                    <p class="text-[12.5px] text-[#697585]">{{ auth()->user()->email }}</p>
                </div>
            </div>

            <p class="m-0 text-[13px] leading-relaxed text-[#3f4a59]">
                Open <strong>{{ $issuer }}</strong> in your authenticator app and enter the six-digit code it is showing.
            </p>

            @if ($errors->any())
                <div class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-3 text-[12.5px] leading-relaxed text-[#b91c1c]">
                    {{ $errors->first() }}
                </div>
            @endif

            <input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" required data-validation-message="Enter the code from your authenticator, or one of your recovery codes." autofocus
                   placeholder="000000" aria-describedby="code-error" @error('code') aria-invalid="true" @enderror
                   class="w-full rounded-[9px] border border-[#dde3ea] px-3.5 py-3.5 text-center font-mono text-[22px] font-bold tracking-[.3em] text-[#0f172a] outline-none focus:border-mmsc-blue">
            <x-form-error name="code" />

            <button type="submit" class="rounded-[9px] bg-mmsc-blue py-3.5 text-[15px] font-bold text-white">Verify &amp; Continue</button>

            <p class="m-0 rounded-[9px] bg-[#f8fafc] px-3.5 py-3 text-[12px] leading-relaxed text-[#697585]">
                <strong>Lost your phone?</strong> Enter one of the recovery codes you saved when you set this up — each works once.
                If you have none left, an Administrator has to reset your second factor for you.
            </p>

            <div class="border-t border-[#eef0f2] pt-4 text-center text-[13px]">
                <button type="submit" form="logout-form" class="border-none bg-transparent font-semibold text-[#697585]">Sign out instead</button>
            </div>
        </form>

        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>
    </div>
</x-layout>
