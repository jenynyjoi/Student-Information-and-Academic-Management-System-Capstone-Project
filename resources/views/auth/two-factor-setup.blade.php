{{--
    Second-factor enrollment. Shares the first-login gate's chrome for the same
    reason that one shares the reset screen's: a session confined to one screen
    should look the same wherever it is confined, and a portal shell here would
    only offer links that bounce straight back.

    The QR is inlined as SVG rather than served from a URL — a second request
    carrying the secret is one more place it can be cached or logged.
--}}
<x-layout title="Set Up Two-Factor Authentication — myMMSC Portal" body-class="font-body">
    <x-slot:head>
    </x-slot:head>

    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#0A2A50] p-4 sm:p-10">
        <x-image-slot label="Students in uniform" src="img8-ms14hje6-qbwc.jpg" object-position="center 20%" class="absolute inset-0 h-full w-full" />
        <div class="pointer-events-none absolute inset-0" style="background: radial-gradient(circle at 50% 40%, rgba(10,42,80,.35) 0%, rgba(6,24,48,.88) 75%)"></div>
        <div class="pointer-events-none absolute inset-0" style="background: linear-gradient(100deg, #22222C2F, #1E303AEB, #3C361797)"></div>

        @if ($enrolledAt)
            {{-- A voluntary visit by somebody already enrolled. Deliberately has
                 a way back to their portal, unlike the confining states. --}}
            <div class="relative flex w-full max-w-md flex-col gap-5 rounded-[18px] bg-white p-6 sm:p-10 shadow-[0_24px_60px_rgba(0,0,0,.35)]">
                <div class="flex items-center gap-3">
                    <x-mmsc-logo class="h-11 w-11 flex-none" />
                    <div class="min-w-0">
                        <h1 class="font-serif text-[22px] font-extrabold leading-tight text-mmsc-blue">Two-Factor Is On</h1>
                        <p class="text-[12.5px] text-[#697585]">{{ auth()->user()->email }}</p>
                    </div>
                </div>

                <div class="rounded-[9px] border border-[#bbf7d0] bg-[#f0fdf4] px-3.5 py-3 text-[12.5px] leading-relaxed text-[#15803d]">
                    Set up {{ $enrolledAt->diffForHumans() }}. You will be asked for a code from
                    <strong>{{ $issuer }}</strong> at sign-in whenever the school has enforcement switched on.
                </div>

                <div class="rounded-[9px] bg-[#f8fafc] px-3.5 py-3 text-[12px] leading-relaxed text-[#697585]">
                    <strong>{{ $recoveryLeft }}</strong> recovery {{ \Illuminate\Support\Str::plural('code', $recoveryLeft) }} remaining.
                    @if ($recoveryLeft === 0)
                        <span class="text-[#b45309]">None left — ask an Administrator to reset your second factor so you can enrol again with a fresh set.</span>
                    @else
                        Each signs you in once if you lose your phone.
                    @endif
                </div>

                @if ($backTo)
                    <a href="{{ $backTo }}" class="rounded-[9px] bg-mmsc-blue py-3.5 text-center text-[15px] font-bold text-white no-underline">Back to my portal</a>
                @endif

                <div class="border-t border-[#eef0f2] pt-4 text-center text-[13px]">
                    <button type="submit" form="logout-form" class="border-none bg-transparent font-semibold text-[#697585]">Sign out</button>
                </div>
            </div>
        @elseif ($recovery)
            {{-- Shown once, immediately after confirming. --}}
            <div class="relative flex w-full max-w-md flex-col gap-5 rounded-[18px] bg-white p-6 sm:p-10 shadow-[0_24px_60px_rgba(0,0,0,.35)]">
                <div class="flex items-center gap-3">
                    <x-mmsc-logo class="h-11 w-11 flex-none" />
                    <div class="min-w-0">
                        <h1 class="font-serif text-[22px] font-extrabold leading-tight text-mmsc-blue">Save Your Recovery Codes</h1>
                        <p class="text-[12.5px] text-[#697585]">Two-factor authentication is now on</p>
                    </div>
                </div>

                <div class="rounded-[9px] border border-[#fde68a] bg-[#fffbeb] px-3.5 py-3 text-[12.5px] leading-relaxed text-[#92400e]">
                    <strong>This is the only time these are shown.</strong> Each one signs you in once if you lose your phone.
                    Keep them somewhere other than the device running your authenticator — a printed copy in a locked drawer is fine.
                </div>

                <div class="grid grid-cols-2 gap-2 rounded-[9px] border border-[#eef0f2] bg-[#f8fafc] p-4">
                    @foreach ($recovery as $code)
                        <div class="text-center font-mono text-[14px] font-bold tracking-wide text-[#0f172a]">{{ $code }}</div>
                    @endforeach
                </div>

                <a href="{{ route('two-factor.challenge') }}" class="rounded-[9px] bg-mmsc-blue py-3.5 text-center text-[15px] font-bold text-white no-underline">
                    I have saved them — continue
                </a>
            </div>
        @else
            <form method="POST" action="{{ route('two-factor.setup.store') }}" class="relative flex w-full max-w-md flex-col gap-5 rounded-[18px] bg-white p-6 sm:p-10 shadow-[0_24px_60px_rgba(0,0,0,.35)]">
                @csrf

                <div class="flex items-center gap-3">
                    <x-mmsc-logo class="h-11 w-11 flex-none" />
                    <div class="min-w-0">
                        <h1 class="font-serif text-[22px] font-extrabold leading-tight text-mmsc-blue">Set Up Two-Factor</h1>
                        <p class="text-[12.5px] text-[#697585]">{{ auth()->user()->email }}</p>
                    </div>
                </div>

                <div class="rounded-[9px] border border-[#bfdbfe] bg-[#eff6ff] px-3.5 py-3 text-[12.5px] leading-relaxed text-[#1e40af]">
                    Your role can reach records for every learner in the school, so it needs a second factor as well as a password.
                    You will be asked for a code from your phone when you sign in.
                </div>

                @if ($errors->any())
                    <div class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-3 text-[12.5px] leading-relaxed text-[#b91c1c]">
                        {{ $errors->first() }}
                    </div>
                @endif

                <ol class="m-0 flex list-none flex-col gap-3 p-0">
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-mmsc-blue text-[12px] font-bold text-white">1</span>
                        <span class="text-[13px] leading-relaxed text-[#3f4a59]">
                            Install an authenticator app if you do not have one — Google Authenticator, Microsoft Authenticator and Authy all work.
                        </span>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-mmsc-blue text-[12px] font-bold text-white">2</span>
                        <div class="min-w-0 flex-1">
                            <span class="block text-[13px] leading-relaxed text-[#3f4a59]">Scan this with the app:</span>
                            <span class="mt-2.5 block w-fit rounded-[9px] border border-[#eef0f2] bg-white p-2.5">{!! $qr !!}</span>
                            <span class="mt-2.5 block text-[12px] text-[#697585]">
                                No camera? Add an account by hand under <strong>{{ $issuer }}</strong> with this key:
                            </span>
                            <span class="mt-1 block break-all rounded-[7px] bg-[#f8fafc] px-3 py-2 font-mono text-[13px] font-bold tracking-wide text-[#0f172a]">{{ $manualKey }}</span>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-mmsc-blue text-[12px] font-bold text-white">3</span>
                        <span class="min-w-0 flex-1">
                            <label class="block text-[13px] leading-relaxed text-[#3f4a59]">Enter the six-digit code it shows:</label>
                            <input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required data-validation-message="Enter the six-digit code your authenticator is showing." autofocus
                                   placeholder="000000" aria-describedby="code-error" @error('code') aria-invalid="true" @enderror
                                   class="mt-2 w-full rounded-[9px] border border-[#dde3ea] px-3.5 py-3 text-center font-mono text-[20px] font-bold tracking-[.3em] text-[#0f172a] outline-none focus:border-mmsc-blue">
                            <x-form-error name="code" />
                        </span>
                    </li>
                </ol>

                <button type="submit" class="rounded-[9px] bg-mmsc-blue py-3.5 text-[15px] font-bold text-white">Turn On Two-Factor</button>

                <div class="border-t border-[#eef0f2] pt-4 text-center text-[13px]">
                    <button type="submit" form="logout-form" class="border-none bg-transparent font-semibold text-[#697585]">Sign out instead</button>
                </div>
            </form>
        @endif

        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>
    </div>
</x-layout>
