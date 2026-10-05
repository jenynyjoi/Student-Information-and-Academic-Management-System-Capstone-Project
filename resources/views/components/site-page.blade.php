{{--
    <x-site-page> — the ONE wrapper for every inner page (Admission Process, Calendar, Contact, Athletics, MMSC Life).
    It carries the header, the photo banner and the footer, so no page can be missing them.

    <x-site-page title="Contact Us — MMSC" heading="Contact Us" eyebrow="Get in touch"
                 current="contact" description="..." image="hero-photo.jpg" :crumbs="[['Contact']]">
        ...page sections...
        <x-slot:head> optional extra <head> tags / scripts </x-slot:head>
    </x-site-page>

    $current: admissions | calendar | contact | life | athletics (highlights the matching nav link)
--}}
@props(['title', 'heading', 'description' => null, 'eyebrow' => null, 'image' => 'hero-photo.jpg', 'crumbs' => [], 'current' => null])

@php $home = false; @endphp
<x-layout :title="$title" body-class="font-['Poppins',sans-serif] text-[#1c2530] bg-white">
    <x-slot:head>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
        @if ($description)<meta name="description" content="{{ $description }}">@endif
        <link rel="canonical" href="{{ url()->current() }}">
        {{ $head ?? '' }}
    </x-slot:head>

    @php
        // Expects $home (bool) and $current (string|null) to be set by the including file.
        $root = $home ? '' : url('/');
        $c = config('mmsc_site.contact');
        $fb = $c['social']['facebook'] ?? null;

        // First header: contact · quick pages · Portal · Apply Now
        $utility = [
            ['key' => 'about',    'label' => 'About',    'href' => $root . '#about'],
            ['key' => 'calendar', 'label' => 'Calendar', 'href' => route('site.calendar')],
            ['key' => 'contact',  'label' => 'Contact',  'href' => route('site.contact')],
        ];

        // Dropdowns. Every entry points at something that exists.
        // 'program' => index of the Programs card to open on the landing page.
        $menus = [
            'academics' => [
                'label'  => 'Academics',
                'active' => false,
                'items'  => [
                    ['label' => 'Preschool',          'sub' => 'Nursery – Kindergarten', 'href' => $root . '#programs', 'program' => 0],
                    ['label' => 'Elementary',         'sub' => 'Grades 1 – 6',           'href' => $root . '#programs', 'program' => 1],
                    ['label' => 'Junior High School', 'sub' => 'Grades 7 – 10',          'href' => $root . '#programs', 'program' => 2],
                    ['label' => 'Senior High School', 'sub' => 'Grades 11 – 12',         'href' => $root . '#programs', 'program' => 3],
                    ['label' => 'Scholarships & Financial Aid', 'sub' => 'ESC Grant · SHS Voucher Program', 'href' => $root . '#scholarships'],
                ],
            ],
            'admission' => [
                'label'  => 'Admission',
                'active' => $current === 'admissions',
                'items'  => [
                    ['label' => 'Admission Process',     'sub' => 'Steps, requirements, and where to submit', 'href' => route('site.admissions')],
                    ['label' => 'Apply Now',             'sub' => 'Start your online application',            'href' => route('apply.now')],
                    ['label' => 'Track My Application',  'sub' => 'Check the status of your application',     'href' => route('admission.track')],
                    ['label' => 'Key Dates & Deadlines', 'sub' => 'School year calendar',                     'href' => route('site.calendar')],
                    ['label' => 'Scholarships',          'sub' => 'Government subsidy programs',              'href' => $root . '#scholarships'],
                    ['label' => 'FAQs',                  'sub' => 'Quick answers for applicants',             'href' => $root . '#faq'],
                ],
            ],
        ];

        $links = [
            ['key' => 'life',      'href' => route('site.life'),      'label' => 'MMSC Life'],
            ['key' => 'news',      'href' => $root . '#announcements', 'label' => 'News & Events'],
            ['key' => 'athletics', 'href' => route('site.athletics'), 'label' => 'Athletics'],
        ];

        $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mmsc-orange';
        $fbIcon = 'M13.5 21v-8h2.7l.4-3.2h-3.1V7.7c0-.9.3-1.6 1.6-1.6h1.7V3.2C16.5 3.1 15.4 3 14.2 3c-2.6 0-4.4 1.6-4.4 4.5v2.3H7v3.2h2.8V21h3.7z';
    @endphp

    {{-- Header: the first (utility) bar slides away when scrolling down and returns on scroll up.
         Near the top of the page both bars are always visible. --}}
    <header id="top" class="sticky top-0 z-50 transition-transform duration-300 motion-reduce:transition-none"
            :class="hideBar && 'lg:-translate-y-11'"
            x-data="{
                mobileNavOpen: false, mobileSection: null, scrolled: false, hideBar: false, lastY: 0,
                onScroll() {
                    const y = window.scrollY;
                    this.scrolled = y > 40;
                    if (y < 80) { this.hideBar = false; this.lastY = y; }
                    else if (y > this.lastY + 6) { this.hideBar = true; this.lastY = y; }
                    else if (y < this.lastY - 6) { this.hideBar = false; this.lastY = y; }
                }
            }"
            @scroll.window.passive="onScroll()"
            @keydown.escape.window="mobileNavOpen = false">

        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[60] focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-mmsc-blue">Skip to main content</a>

        {{-- FIRST HEADER --}}
        <div class="hidden bg-[#0A2540] text-[13px] text-slate-200 lg:block" :inert="hideBar">
            <div class="mx-auto flex h-11 max-w-7xl items-stretch justify-between px-8">
                <div class="flex items-center gap-6">
                    <a href="mailto:{{ $c['email'] }}" class="flex items-center gap-2 hover:text-white {{ $focus }}">
                        <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none"><rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M3 7l9 6 9-6" stroke="currentColor" stroke-width="1.8"/></svg>
                        {{ $c['email'] }}
                    </a>
                    <a href="{{ $c['phone_href'] }}" class="flex items-center gap-2 hover:text-white {{ $focus }}">
                        <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                        {{ $c['phone'] }}
                    </a>
                    @if ($fb)
                        <a href="{{ $fb }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2 hover:text-white {{ $focus }}">
                            <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="{{ $fbIcon }}" fill="currentColor"/></svg>
                            Facebook<span class="sr-only"> (opens in a new tab)</span>
                        </a>
                    @endif
                </div>
                <nav aria-label="Quick links" class="flex items-stretch gap-6">
                    @foreach ($utility as $u)
                        <a href="{{ $u['href'] }}" @if ($current === $u['key']) aria-current="page" @endif
                           class="flex items-center border-b-2 {{ $current === $u['key'] ? 'border-mmsc-orange text-white' : 'border-transparent' }} hover:text-white {{ $focus }}">{{ $u['label'] }}</a>
                    @endforeach
                    <a href="{{ route('portal.login') }}" class="flex items-center gap-1.5 hover:text-white {{ $focus }}">
                        <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6" stroke="currentColor" stroke-width="2"/></svg>
                        myMMSC Portal
                    </a>
                    <a href="{{ route('apply.now') }}" class="flex items-center bg-mmsc-orange px-7 text-sm font-bold text-white transition-colors hover:bg-amber-600 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-white">Apply Now</a>
                </nav>
            </div>
        </div>

        {{-- MAIN NAVIGATION: transparent over the hero, solid once the page scrolls --}}
        <div class="px-4 transition-colors duration-300 sm:px-8"
             :class="scrolled ? 'bg-[#0A2540]/95 shadow-lg backdrop-blur' : 'bg-[#0A2540] lg:bg-transparent lg:bg-gradient-to-b lg:from-[#0A2540]/85 lg:to-transparent'">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between lg:h-20">
                <a href="{{ $home ? '#top' : url('/') }}" class="flex items-center gap-3 {{ $focus }}">
                    <x-mmsc-logo class="h-10 w-10 sm:h-12 sm:w-12" />
                    <span class="font-serif text-sm font-semibold uppercase tracking-wide text-white sm:text-lg">My Messiah School of Cavite</span>
                </a>

                <nav aria-label="Main" class="hidden items-center gap-8 lg:flex">
                    <a href="{{ $home ? '#top' : url('/') }}" @if ($home) aria-current="page" @endif
                       class="border-b-[3px] {{ $home ? 'border-mmsc-orange font-semibold text-white' : 'border-transparent font-medium text-white/90 hover:border-mmsc-orange hover:text-white' }} py-1.5 text-sm transition-colors {{ $focus }}">Home</a>

                    @foreach ($menus as $key => $menu)
                        <div class="relative" x-data="{ open: false }"
                             @keydown.escape.window="open = false"
                             @pointerenter="if ($event.pointerType === 'mouse') open = true"
                             @pointerleave="if ($event.pointerType === 'mouse') open = false"
                             @focusout="if (!$el.contains($event.relatedTarget)) open = false"
                             @click.outside="open = false">
                            <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true" aria-controls="menu-{{ $key }}"
                                    class="flex items-center gap-1.5 border-b-[3px] py-1.5 text-sm transition-colors hover:border-mmsc-orange hover:text-white {{ $menu['active'] ? 'border-mmsc-orange font-semibold text-white' : 'border-transparent font-medium text-white/90' }} {{ $focus }}">
                                {{ $menu['label'] }}
                                <svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" class="transition-transform" :class="open && 'rotate-180'"><path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <div id="menu-{{ $key }}" x-show="open" x-cloak
                                 x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                                 class="absolute left-1/2 top-full z-50 w-80 -translate-x-1/2 pt-3">
                                <ul class="border-t-4 border-mmsc-orange bg-white py-2 shadow-2xl dark:bg-[#0d2f52]">
                                    @foreach ($menu['items'] as $it)
                                        <li>
                                            <a href="{{ $it['href'] }}"
                                               @if ($home && isset($it['program'])) @click="$dispatch('select-program', {{ $it['program'] }}); open = false" @endif
                                               class="block px-5 py-2.5 transition-colors hover:bg-slate-100 focus-visible:bg-slate-100 focus-visible:outline-none dark:hover:bg-white/10 dark:focus-visible:bg-white/10">
                                                <span class="block text-sm font-semibold text-mmsc-blue dark:text-white">{{ $it['label'] }}</span>
                                                @isset($it['sub'])<span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-300">{{ $it['sub'] }}</span>@endisset
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endforeach

                    @foreach ($links as $l)
                        <a href="{{ $l['href'] }}" @if ($current === $l['key']) aria-current="page" @endif
                           class="border-b-[3px] {{ $current === $l['key'] ? 'border-mmsc-orange font-semibold text-white' : 'border-transparent font-medium text-white/90' }} py-1.5 text-sm transition-colors hover:border-mmsc-orange hover:text-white {{ $focus }}">{{ $l['label'] }}</a>
                    @endforeach

                    <button type="button" @click="dark = !dark" :aria-pressed="dark.toString()" aria-label="Dark mode" class="text-white/80 hover:text-white {{ $focus }}">
                        <svg aria-hidden="true" x-show="!dark" width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M21 12.8A9 9 0 1111.2 3 7 7 0 0021 12.8z" fill="currentColor"/></svg>
                        <svg aria-hidden="true" x-show="dark" x-cloak width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M12 4V2M12 22v-2M4 12H2M22 12h-2M5 5L3.6 3.6M20.4 20.4L19 19M5 19l-1.4 1.4M20.4 3.6L19 5M12 7a5 5 0 100 10 5 5 0 000-10z" fill="currentColor"/></svg>
                    </button>
                </nav>

                {{-- Mobile controls --}}
                <div class="flex items-center gap-2 lg:hidden">
                    <button type="button" @click="dark = !dark" :aria-pressed="dark.toString()" aria-label="Dark mode" class="flex h-11 w-11 items-center justify-center text-white/80 {{ $focus }}">
                        <svg aria-hidden="true" x-show="!dark" width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M21 12.8A9 9 0 1111.2 3 7 7 0 0021 12.8z" fill="currentColor"/></svg>
                        <svg aria-hidden="true" x-show="dark" x-cloak width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M12 4V2M12 22v-2M4 12H2M22 12h-2M5 5L3.6 3.6M20.4 20.4L19 19M5 19l-1.4 1.4M20.4 3.6L19 5M12 7a5 5 0 100 10 5 5 0 000-10z" fill="currentColor"/></svg>
                    </button>
                    <button type="button" @click="mobileNavOpen = !mobileNavOpen" :aria-expanded="mobileNavOpen.toString()" aria-controls="mobile-nav" aria-label="Menu" class="flex h-11 w-11 items-center justify-center border border-white/30 text-white {{ $focus }}">
                        <svg aria-hidden="true" x-show="!mobileNavOpen" width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        <svg aria-hidden="true" x-show="mobileNavOpen" x-cloak width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    </button>
                </div>
            </div>

            {{-- MOBILE DRAWER --}}
            <div id="mobile-nav" x-show="mobileNavOpen" x-cloak x-collapse @click.outside="mobileNavOpen = false" class="max-h-[calc(100dvh-4rem)] overflow-y-auto lg:hidden">
                <nav aria-label="Mobile" class="flex flex-col gap-1 border-t border-white/15 pb-4 pt-3">
                    <a href="{{ $home ? '#top' : url('/') }}" @click="mobileNavOpen = false" class="px-2 py-3 text-sm font-semibold text-white hover:bg-white/10">Home</a>

                    @foreach ($menus as $key => $menu)
                        <div>
                            <button type="button" @click="mobileSection = mobileSection === '{{ $key }}' ? null : '{{ $key }}'" :aria-expanded="(mobileSection === '{{ $key }}').toString()" aria-controls="mobile-{{ $key }}"
                                    class="flex w-full items-center justify-between px-2 py-3 text-left text-sm font-semibold text-white hover:bg-white/10">
                                {{ $menu['label'] }}
                                <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" class="transition-transform" :class="mobileSection === '{{ $key }}' && 'rotate-180'"><path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <ul id="mobile-{{ $key }}" x-show="mobileSection === '{{ $key }}'" x-collapse class="border-l-2 border-mmsc-orange bg-white/5 pl-2">
                                @foreach ($menu['items'] as $it)
                                    <li><a href="{{ $it['href'] }}"
                                           @click="mobileNavOpen = false; @if ($home && isset($it['program'])) $dispatch('select-program', {{ $it['program'] }}) @endif"
                                           class="block px-3 py-2.5 text-sm text-white/90 hover:bg-white/10">{{ $it['label'] }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach

                    @foreach ($links as $l)
                        <a href="{{ $l['href'] }}" @click="mobileNavOpen = false" @if ($current === $l['key']) aria-current="page" @endif class="px-2 py-3 text-sm font-semibold text-white hover:bg-white/10">{{ $l['label'] }}</a>
                    @endforeach

                    <div class="my-1 border-t border-white/15"></div>
                    @foreach ($utility as $u)
                        <a href="{{ $u['href'] }}" @click="mobileNavOpen = false" @if ($current === $u['key']) aria-current="page" @endif class="px-2 py-3 text-sm font-semibold text-white/90 hover:bg-white/10">{{ $u['label'] }}</a>
                    @endforeach
                    @if ($fb)
                        <a href="{{ $fb }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2 px-2 py-3 text-sm font-semibold text-white/90 hover:bg-white/10">
                            <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="{{ $fbIcon }}" fill="currentColor"/></svg>
                            Facebook<span class="sr-only"> (opens in a new tab)</span>
                        </a>
                    @endif

                    <div class="mt-2 flex flex-col gap-2.5 border-t border-white/15 pt-3">
                        <a href="{{ route('portal.login') }}" class="flex items-center gap-2 border border-white/30 px-3 py-3 text-sm font-bold text-white">
                            <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6" stroke="currentColor" stroke-width="2"/></svg>
                            myMMSC Portal
                        </a>
                        <a href="{{ route('apply.now') }}" class="flex items-center justify-center bg-mmsc-orange px-3 py-3 text-sm font-bold text-white">Apply Now</a>
                    </div>
                </nav>
            </div>
        </div>
    </header>

    <main id="main" tabindex="-1" class="focus:outline-none">

        {{-- PHOTO BANNER — slides up under the transparent header on desktop, like the landing hero --}}
        <section class="relative isolate overflow-hidden bg-[#0A2540] lg:-mt-20">
            <div class="absolute inset-0">
                <x-image-slot :label="$heading" :src="$image" class="h-full w-full object-cover" />
            </div>
            <div class="absolute inset-0 bg-gradient-to-r from-[#0A2540]/90 via-[#0A2540]/70 to-[#0A2540]/30"></div>
            <div aria-hidden="true" class="absolute bottom-0 right-0 h-16 w-40 bg-mmsc-orange [clip-path:polygon(100%_0,100%_100%,0_100%)] sm:h-24 sm:w-64"></div>
            <div aria-hidden="true" class="absolute bottom-0 right-0 h-10 w-24 bg-white/90 [clip-path:polygon(100%_0,100%_100%,0_100%)] dark:bg-[#0A2540] sm:h-16 sm:w-40"></div>

            <div class="relative mx-auto flex min-h-[300px] max-w-6xl flex-col justify-end px-6 pb-12 pt-16 text-white sm:px-8 lg:min-h-[440px] lg:pb-16 lg:pt-44">
                @if ($eyebrow)
                    <p class="inline-block self-start bg-mmsc-orange px-3 py-1 text-xs font-bold uppercase tracking-[.15em]">{{ $eyebrow }}</p>
                @endif
                <h1 class="mt-4 max-w-3xl font-serif text-4xl font-extrabold leading-tight drop-shadow-md sm:text-6xl">{{ $heading }}</h1>

                <nav aria-label="Breadcrumb" class="mt-6 text-sm text-slate-200">
                    <ol class="flex flex-wrap items-center gap-2">
                        <li><a href="{{ url('/') }}" class="hover:text-white hover:underline">Home</a></li>
                        @foreach ($crumbs as $crumb)
                            <li aria-hidden="true" class="text-white/50">/</li>
                            <li>
                                @if (isset($crumb[1]))
                                    <a href="{{ $crumb[1] }}" class="hover:text-white hover:underline">{{ $crumb[0] }}</a>
                                @else
                                    <span aria-current="page" class="font-semibold text-white">{{ $crumb[0] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </nav>
            </div>
        </section>

        {{ $slot }}
    </main>

    @php
        $root = url('/');
        $c = config('mmsc_site.contact');
        $social = array_filter($c['social']);
        $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mmsc-orange';
        $fbIcon = 'M13.5 21v-8h2.7l.4-3.2h-3.1V7.7c0-.9.3-1.6 1.6-1.6h1.7V3.2C16.5 3.1 15.4 3 14.2 3c-2.6 0-4.4 1.6-4.4 4.5v2.3H7v3.2h2.8V21h3.7z';

        $quickLinks = [
            ['label' => 'Admission Process', 'desc' => 'Steps & requirements',    'href' => route('site.admissions')],
            ['label' => 'Apply Now',         'desc' => 'Start your application',  'href' => route('apply.now')],
            ['label' => 'Academic Calendar', 'desc' => 'Key dates & events',      'href' => route('site.calendar')],
            ['label' => 'Programs Offered',  'desc' => 'Preschool to Grade 12',   'href' => $root . '#programs'],
            ['label' => 'MMSC Life',         'desc' => 'Campus & student life',   'href' => route('site.life')],
            ['label' => 'Athletics',         'desc' => 'Teams & tournaments',     'href' => route('site.athletics')],
        ];

        $columns = [
            'Admissions' => [
                ['Admission Process', route('site.admissions')],
                ['Apply for Admission', route('apply.now')],
                ['Track My Application', route('admission.track')],
                ['Key Dates & Deadlines', route('site.calendar')],
                ['Scholarships', $root . '#scholarships'],
            ],
            'School Life' => [
                ['MMSC Life', route('site.life')],
                ['Athletics', route('site.athletics')],
                ['Events & Highlights', route('site.calendar') . '#highlights'],
                ['Our Story', $root . '#about'],
            ],
            'Students & Parents' => [
                ['myMMSC Portal', route('portal.login')],
                ['Academic Calendar', route('site.calendar')],
                ['Programs Offered', $root . '#programs'],
                ['Contact Us', route('site.contact')],
            ],
        ];
    @endphp

    {{-- QUICK LINKS --}}
    <section aria-labelledby="quick-links-title" class="bg-[#0D4C8F] px-4 py-14 text-white sm:px-6 sm:py-16 dark:bg-[#0d2f52]">
        <div class="mx-auto grid max-w-6xl grid-cols-1 gap-10 lg:grid-cols-3 lg:gap-12">
            <div class="lg:col-span-2">
                <h2 id="quick-links-title" class="font-serif text-2xl font-bold">Quick Links</h2>
                <span class="mt-3 block h-[3px] w-14 bg-mmsc-orange"></span>
                <ul class="mt-8 grid grid-cols-1 gap-px bg-white/15 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($quickLinks as $q)
                        <li class="bg-[#0D4C8F] dark:bg-[#0d2f52]">
                            <a href="{{ $q['href'] }}" class="group flex h-full items-center justify-between gap-3 px-5 py-5 transition-colors hover:bg-mmsc-orange focus-visible:bg-mmsc-orange focus-visible:outline-none">
                                <span>
                                    <span class="block font-serif text-base font-bold">{{ $q['label'] }}</span>
                                    <span class="mt-0.5 block text-xs text-sky-100 group-hover:text-white group-focus-visible:text-white">{{ $q['desc'] }}</span>
                                </span>
                                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" class="flex-none transition-transform group-hover:translate-x-1"><path d="M5 12h14M13 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="font-serif text-2xl font-bold">Talk to Admissions</h2>
                <span class="mt-3 block h-[3px] w-14 bg-mmsc-orange"></span>
                <p class="mt-6 text-sm leading-relaxed text-sky-100">Questions about enrollment, requirements, or scholarships? Our team is happy to help your family.</p>
                <ul class="mt-5 space-y-2 text-sm">
                    <li><a href="{{ $c['phone_href'] }}" class="font-semibold hover:underline {{ $focus }}">{{ $c['phone'] }}</a></li>
                    <li><a href="mailto:{{ $c['email'] }}" class="font-semibold hover:underline {{ $focus }}">{{ $c['email'] }}</a></li>
                    @isset($social['facebook'])
                        <li><a href="{{ $social['facebook'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 font-semibold hover:underline {{ $focus }}"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="{{ $fbIcon }}" fill="currentColor"/></svg>Message us on Facebook<span class="sr-only"> (opens in a new tab)</span></a></li>
                    @endisset
                </ul>
                <a href="{{ route('site.contact') }}" class="mt-6 inline-block bg-mmsc-orange px-7 py-3 text-sm font-bold uppercase tracking-wider text-white shadow-md transition-colors hover:bg-amber-600 {{ $focus }}">Send a Message</a>
            </div>
        </div>
    </section>

    {{-- FOOTER --}}
    <footer class="bg-mmsc-blue-deep px-6 pb-8 pt-16 text-[#c7d4e3]">
        <div class="mx-auto grid max-w-6xl grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-4">
            <div class="flex flex-col gap-4">
                <a href="{{ $root }}" class="flex items-center gap-3 {{ $focus }}">
                    <x-mmsc-logo class="h-12 w-12 flex-none" />
                    <span class="font-serif text-[15px] font-bold uppercase leading-snug text-white">My Messiah School of Cavite, Inc.</span>
                </a>
                <address class="flex flex-col gap-1 text-sm not-italic leading-relaxed">
                    @foreach ($c['address'] as $line)<span>{{ $line }}</span>@endforeach
                    <a href="{{ $c['phone_href'] }}" class="mt-2 text-[#BFCDDE] hover:text-white {{ $focus }}">{{ $c['phone'] }}</a>
                    <a href="mailto:{{ $c['email'] }}" class="text-[#BFCDDE] hover:text-white {{ $focus }}">{{ $c['email'] }}</a>
                    @isset($social['facebook'])
                        <a href="{{ $social['facebook'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-[#BFCDDE] hover:text-white {{ $focus }}"><svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="{{ $fbIcon }}" fill="currentColor"/></svg>Facebook<span class="sr-only"> (opens in a new tab)</span></a>
                    @endisset
                </address>
            </div>

            @foreach ($columns as $heading => $items)
                <nav aria-label="{{ $heading }}">
                    <h2 class="mb-3 font-serif text-base font-bold text-white">{{ $heading }}</h2>
                    <ul class="flex flex-col gap-2.5">
                        @foreach ($items as [$label, $href])
                            <li><a href="{{ $href }}" class="text-sm text-[#93a5ba] transition-colors hover:text-white {{ $focus }}">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach
        </div>

        <div class="mx-auto mt-10 flex max-w-6xl flex-wrap items-center justify-between gap-4 border-t border-[#155189] pt-6">
            <p class="text-[13px] text-[#8da0b7]">© {{ now()->year }} My Messiah School of Cavite. All rights reserved.</p>

            @if ($social)
                <ul class="flex items-center gap-3.5">
                    @isset($social['facebook'])
                        <li><a href="{{ $social['facebook'] }}" target="_blank" rel="noopener noreferrer" aria-label="MMSC on Facebook" class="text-[#93a5ba] hover:text-white {{ $focus }}"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="{{ $fbIcon }}" fill="currentColor"/></svg></a></li>
                    @endisset
                    @isset($social['instagram'])
                        <li><a href="{{ $social['instagram'] }}" target="_blank" rel="noopener noreferrer" aria-label="MMSC on Instagram" class="text-[#93a5ba] hover:text-white {{ $focus }}"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none"><rect x="3" y="3" width="18" height="18" rx="5" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="4.2" stroke="currentColor" stroke-width="1.6"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor"/></svg></a></li>
                    @endisset
                    @isset($social['youtube'])
                        <li><a href="{{ $social['youtube'] }}" target="_blank" rel="noopener noreferrer" aria-label="MMSC on YouTube" class="text-[#93a5ba] hover:text-white {{ $focus }}"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none"><rect x="2.5" y="6" width="19" height="12" rx="3.5" stroke="currentColor" stroke-width="1.6"/><path d="M10.5 9.8v4.4l3.8-2.2z" fill="currentColor"/></svg></a></li>
                    @endisset
                </ul>
            @endif
        </div>
    </footer>
</x-layout>