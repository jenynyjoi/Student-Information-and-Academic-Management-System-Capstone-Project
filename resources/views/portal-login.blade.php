<x-layout title="myMMSC Portal Login" body-class="font-body">
    <x-slot:head>
    </x-slot:head>

    <div
        x-data="{
            role: '{{ old('role', 'student') }}',
            showPassword: false,
            get emailPlaceholder() {
                return this.role === 'parent' ? 'parent@gmail.com' : (this.role === 'student' ? 'student@mmsc.edu.ph' : 'you@mmsc.edu.ph')
            },
            get roleLabel() {
                return this.role === 'parent' ? 'Parent' : (this.role === 'staff' ? 'Staff' : 'Student')
            }
        }"
        class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#0A2A50] p-4 sm:p-10"
    >
        <x-image-slot label="Students in uniform" src="login_bg.jpg" object-position="center 20%" class="absolute inset-0 h-full w-full" />
        <div class="pointer-events-none absolute inset-0" style="background: radial-gradient(circle at 50% 40%, rgba(10,42,80,.35) 0%, rgba(6,24,48,.88) 75%)"></div>
        <div class="pointer-events-none absolute inset-0" style="background: linear-gradient(100deg, #22222C2F, #1E303AEB, #3C361797)"></div>

        <form method="POST" action="{{ route('login') }}" class="relative flex w-full max-w-md flex-col gap-5.5 rounded-[18px] bg-white p-6 sm:p-10 shadow-[0_24px_60px_rgba(0,0,0,.35)]">
            @csrf
            <input type="hidden" name="role" :value="role">

            <a href="{{ route('school.landing') }}" class="flex items-center gap-1.5 text-[13px] font-extralight text-[#8a95a3]">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M19 12H5M12 19l-7-7 7-7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                Return to website
            </a>

            <div>
                <h1 class="mb-1.5 font-serif text-[25px] font-extrabold text-mmsc-blue">Welcome back</h1>
                <p class="text-sm text-[#697585]">Secure access to enrollment, clearance, document requests, and school services.</p>
            </div>

            @if ($errors->any())
                <div class="rounded-[9px] border border-red-200 bg-red-50 px-3.5 py-3 text-[13px] font-medium text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="flex gap-1.5 rounded-[10px] bg-[#f2f0ea] p-1.5">
                <button @click="role = 'student'" :class="role === 'student' ? 'bg-white text-mmsc-blue shadow-sm' : 'bg-transparent text-[#8a95a3]'" class="flex-1 rounded-[7px] px-3 py-2.5 text-[13px] font-bold">Student</button>
                <button @click="role = 'parent'" :class="role === 'parent' ? 'bg-white text-mmsc-blue shadow-sm' : 'bg-transparent text-[#8a95a3]'" class="flex-1 rounded-[7px] px-3 py-2.5 text-[13px] font-bold">Parent</button>
                <button @click="role = 'staff'" :class="role === 'staff' ? 'bg-white text-mmsc-blue shadow-sm' : 'bg-transparent text-[#8a95a3]'" class="flex-1 rounded-[7px] px-3 py-2.5 text-[13px] font-bold">Staff</button>
            </div>

            <div class="flex flex-col gap-3.5">
                <div class="flex flex-col gap-1.5">
                    <label class="text-[13px] font-semibold text-[#334153]">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required :placeholder="emailPlaceholder" aria-describedby="email-error" @error('email') aria-invalid="true" @enderror class="rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm outline-none">
                    <x-form-error name="email" />
                </div>
                <div class="flex flex-col gap-1.5">
                    <label class="text-[13px] font-semibold text-[#334153]">Password</label>
                    <div class="relative flex items-center">
                        <input :type="showPassword ? 'text' : 'password'" name="password" required placeholder="Password" aria-describedby="password-error" @error('password') aria-invalid="true" @enderror class="w-full rounded-[9px] border-[1.5px] border-[#e0e2e6] py-3 pl-3.5 pr-10 text-sm outline-none">
                        <button type="button" @click="showPassword = !showPassword" class="absolute right-2.5 flex items-center p-1 text-[#8a95a3]" aria-label="Toggle password visibility">
                            <svg x-show="!showPassword" width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" stroke="#8a95a3" stroke-width="1.8" /><circle cx="12" cy="12" r="3" stroke="#8a95a3" stroke-width="1.8" /></svg>
                            <svg x-show="showPassword" x-cloak width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M3 3l18 18" stroke="#8a95a3" stroke-width="1.8" stroke-linecap="round" /><path d="M9.9 5.2A10.6 10.6 0 0112 5c6.5 0 10 7 10 7a15.6 15.6 0 01-3.3 4.1M6.5 6.6C4 8.3 2 12 2 12s3.5 7 10 7c1.4 0 2.6-.3 3.7-.8" stroke="#8a95a3" stroke-width="1.8" stroke-linecap="round" /><path d="M9.9 14.1a3 3 0 004.2-4.2" stroke="#8a95a3" stroke-width="1.8" stroke-linecap="round" /></svg>
                        </button>
                    </div>
                    <x-form-error name="password" />
                </div>
            </div>

            <div class="-mt-2 flex items-center justify-between">
                <label class="flex cursor-pointer items-center gap-1.5 text-[13px] text-[#4a5563]">
                    <input type="checkbox" name="remember" checked class="h-[15px] w-[15px] accent-mmsc-blue">
                    Remember me
                </label>
                <a href="{{ route('password.request') }}" class="text-[13px] font-semibold text-mmsc-blue">Forgot password?</a>
            </div>

            <button
                type="submit"
                class="mt-2.5 rounded-[9px] bg-mmsc-blue py-3.5 text-[15px] font-bold text-white"
            >Log in as <span x-text="roleLabel"></span></button>

            <div class="text-center text-[13px] text-[#8a95a3]">
                Returning Student? <a href="{{ route('apply.now') }}#returning" class="font-bold text-mmsc-blue">Verify Your Account</a>
            </div>
            <div class="border-t border-[#eef0f2] pt-1.5 text-center text-[13px] text-[#8a95a3]">
                New applicant? <a href="{{ route('apply.now') }}" class="font-bold text-mmsc-orange-deep">Apply for admission →</a>
            </div>
        </form>
    </div>
</x-layout>
