<x-layout title="Forgot Password — myMMSC Portal" body-class="font-body">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Source+Serif+Pro:wght@600;700;900&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
    </x-slot:head>

    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#0A2A50] p-4 sm:p-10">
        <x-image-slot label="Students in uniform" src="img8-ms14hje6-qbwc.jpg" object-position="center 20%" class="absolute inset-0 h-full w-full" />
        <div class="pointer-events-none absolute inset-0" style="background: radial-gradient(circle at 50% 40%, rgba(10,42,80,.35) 0%, rgba(6,24,48,.88) 75%)"></div>
        <div class="pointer-events-none absolute inset-0" style="background: linear-gradient(100deg, #22222C2F, #1E303AEB, #3C361797)"></div>

        <div class="relative flex w-full max-w-md flex-col gap-5.5 rounded-[18px] bg-white p-6 sm:p-10 shadow-[0_24px_60px_rgba(0,0,0,.35)]">
            @if (session('status') === 'sent')
                <div class="flex flex-col items-center gap-3.5 text-center">
                    <div class="flex h-13 w-13 items-center justify-center rounded-full bg-[#eef5fc]">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none"><path d="M4 4l16 8-16 8 4-8-4-8z" stroke="#0D4C8F" stroke-width="1.8" stroke-linejoin="round" /></svg>
                    </div>
                    <h1 class="font-serif text-[22px] font-extrabold text-mmsc-blue">Check Your Email</h1>
                    <p class="text-sm text-[#697585]">If an account exists for the email you entered, we've sent a password reset link.</p>
                    <p class="text-[12.5px] text-[#8a95a3]">Please check your inbox and spam folder.</p>
                    <a href="{{ route('portal.login') }}" class="mt-1.5 w-full rounded-[9px] bg-mmsc-blue py-3 text-center text-sm font-bold text-white">Back to Login</a>
                </div>
            @elseif (session('status') === 'reset-complete')
                <div class="flex flex-col items-center gap-3.5 text-center">
                    <div class="flex h-13 w-13 items-center justify-center rounded-full bg-[#e9f6ee]">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none"><path d="M4 12l5 5L20 6" stroke="#2f9e56" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </div>
                    <h1 class="font-serif text-[22px] font-extrabold text-mmsc-blue">Password Updated</h1>
                    <p class="text-sm text-[#697585]">Your password has been changed. You may now sign in using your new password.</p>
                    <a href="{{ route('portal.login') }}" class="mt-1.5 w-full rounded-[9px] bg-mmsc-blue py-3 text-center text-sm font-bold text-white">Back to Login</a>
                </div>
            @else
                <!-- <div class="flex items-center gap-2.5">
                    <x-mmsc-logo class="h-10.25 w-7.75" />
                    <div>
                        <div class="font-serif text-base font-bold text-mmsc-blue">myMMSC Portal</div>
                        <div class="text-[11.5px] font-semibold tracking-wide text-[#8a95a3]">Unified Student • Parent • Staff Access</div>
                    </div>
                </div> -->

                <div>
                    <h1 class="mb-1.5 font-serif text-[25px] font-extrabold text-mmsc-blue">Forgot Password</h1>
                    <p class="text-sm text-[#697585]">Enter your registered email address. We'll send you a password reset link.</p>
                </div>

                @if ($errors->any())
                    <div class="rounded-[9px] border border-red-200 bg-red-50 px-3.5 py-3 text-[13px] font-medium text-red-700">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5.5">
                    @csrf
                    <div class="flex flex-col gap-1.5">
                        <label class="text-[13px] font-semibold text-[#334153]">Email Address</label>
                        <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="you@mmsc.edu.ph" class="rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm outline-none">
                    </div>

                    <button type="submit" class="rounded-[9px] bg-mmsc-blue py-3.5 text-[15px] font-bold text-white">Send Reset Link</button>
                </form>

                <div class="border-t border-[#eef0f2] pt-4 text-center text-[13px]">
                    <a href="{{ route('portal.login') }}" class="font-semibold text-mmsc-blue">← Back to Login</a>
                </div>
            @endif
        </div>
    </div>
</x-layout>
