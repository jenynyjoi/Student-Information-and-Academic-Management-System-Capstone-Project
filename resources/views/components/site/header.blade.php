{{--
    <x-site.header :home="true" />                  landing page (transparent over the hero)
    <x-site.header current="admissions" />          inner pages (solid bar)

    $current: admissions | calendar | contact — marks the matching link with aria-current.
    Needs Alpine (+ collapse plugin) and the layout's `dark` state, same as before.
--}}
@props(['home' => false, 'current' => null])

@php
    // On the landing page anchors stay local (#about); everywhere else they go back to "/".
    $root = $home ? '' : url('/');
    $c = config('mmsc_site.contact');

    // First header (utility bar): About · Admission Process · Calendar · Contact · Portal · Apply Now
    $utility = [
        ['key' => 'about',      'label' => 'About',             'href' => $root . '#about'],
        ['key' => 'admissions', 'label' => 'Admission Process', 'href' => route('site.admissions')],
        ['key' => 'calendar',   'label' => 'Calendar',          'href' => route('site.calendar')],
        ['key' => 'contact',    'label' => 'Contact',           'href' => route('site.contact')],
    ];

    // Dropdowns. Every entry points at something that exists — no placeholder links.
    // 'program' => index of the slide to open in the landing page's Programs carousel.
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
                ['label' => 'School Achievements', 'sub' => 'Awards, sports, and outreach', 'href' => $root . '#achievements'],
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
                ['label' => 'Campus Tour',           'sub' => 'See life at MMSC',                         'href' => $root . '#gallery'],
                ['label' => 'FAQs',                  'sub' => 'Quick answers for applicants',             'href' => $root . '#faq'],
            ],
        ],
    ];

    $links = [
        ['href' => $root . '#gallery',       'label' => 'MMSC Life'],
        ['href' => $root . '#announcements', 'label' => 'News & Events'],
        ['href' => $root . '#athletics',     'label' => 'Athletics'],
    ];

    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mmsc-orange';
@endphp

<header id="top" class="sticky top-0 z-50"
        x-data="{ mobileNavOpen: false, mobileSection: null, scrolled: false }"
        @scroll.window.passive="scrolled = window.scrollY > 40"
        @keydown.escape.window="mobileNavOpen = false">

    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[60] focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-mmsc-blue">Skip to main content</a>

    {{-- FIRST HEADER: contact · quick pages · Portal · Apply Now --}}
    <div class="hidden bg-[#0A2540] text-[13px] text-slate-200 lg:block">
        <div class="mx-auto flex max-w-7xl items-stretch justify-between px-8">
            <div class="flex items-center gap-6 py-3">
                <a href="mailto:{{ $c['email'] }}" class="flex items-center gap-2 hover:text-white {{ $focus }}">
                    <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none"><rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M3 7l9 6 9-6" stroke="currentColor" stroke-width="1.8"/></svg>
                    {{ $c['email'] }}
                </a>
                <a href="{{ $c['phone_href'] }}" class="flex items-center gap-2 hover:text-white {{ $focus }}">
                    <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                    {{ $c['phone'] }}
                </a>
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

    {{-- MAIN NAVIGATION --}}
    <div class="px-4 transition-colors duration-300 sm:px-8"
         @if ($home)
             :class="scrolled ? 'bg-[#0A2540]/95 shadow-lg backdrop-blur' : 'bg-[#0A2540] lg:bg-transparent lg:bg-gradient-to-b lg:from-[#0A2540]/85 lg:to-transparent'"
         @else
             :class="scrolled ? 'bg-[#0A2540]/95 shadow-lg backdrop-blur' : 'bg-[#0A2540]'"
         @endif>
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

                        {{-- pt-3 bridges the gap so the hover state is not lost between button and panel --}}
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
                    <a href="{{ $l['href'] }}" class="border-b-[3px] border-transparent py-1.5 text-sm font-medium text-white/90 transition-colors hover:border-mmsc-orange hover:text-white {{ $focus }}">{{ $l['label'] }}</a>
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
                    <a href="{{ $l['href'] }}" @click="mobileNavOpen = false" class="px-2 py-3 text-sm font-semibold text-white hover:bg-white/10">{{ $l['label'] }}</a>
                @endforeach

                <div class="my-1 border-t border-white/15"></div>
                @foreach ($utility as $u)
                    <a href="{{ $u['href'] }}" @click="mobileNavOpen = false" @if ($current === $u['key']) aria-current="page" @endif class="px-2 py-3 text-sm font-semibold text-white/90 hover:bg-white/10">{{ $u['label'] }}</a>
                @endforeach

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