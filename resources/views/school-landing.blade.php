@php
    // Content shared with the inner pages lives in config/mmsc_site.php.
    $programs = config('mmsc_site.programs');
    $admissionSteps = config('mmsc_site.admission_steps');
    $faqs = config('mmsc_site.faqs');
    $stories = array_slice(config('mmsc_site.stories'), 0, 3);
    $campusExperience = config('mmsc_site.campus_experience');
    $athletics = config('mmsc_site.athletics');
    $contact = config('mmsc_site.contact');
    $sy = config('mmsc.academic_year');

    // This page contains its own copy of the header (below), in "home" mode.
    $home = true;
    $current = null;

    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mmsc-orange';

    $scholarships = [
        [
            'label' => 'ESC Grant',
            'grade' => 'Junior High School',
            'range' => 'Grades 7 – 10',
            'desc' => 'At MMSC, we are committed to making quality private education accessible through Philippine government subsidy programs managed by the Private Education Assistance Committee (PEAC) under the E-GASTPE framework.',
            'imageFirst' => true,
        ],
        [
            'label' => 'Senior High School Voucher Program',
            'grade' => 'Senior High School',
            'range' => 'Grades 11 – 12',
            'desc' => 'Qualified Grade 10 completers may receive full or partial tuition support through the SHS Voucher Program, keeping a values-based senior high education within reach for more families.',
            'imageFirst' => false,
        ],
    ];

    /*
     * $announcements and $keyDates arrive from SchoolLandingController, read
     * live from the one real Announcement table (unchanged).
     */

    // Three photo cards overlapping the hero (Kingster: School Life / Academics / Athletics).
    $featureCards = [
        ['title' => 'School Life', 'href' => route('site.life'), 'bg' => 'bg-[#0D6FA5]', 'img' => 'img6-ms0h608q-ummb.jpg',
         'desc' => 'Campus journalism, cook-outs, BizFest, and school-wide events that build friendships and character.',
         'icon' => 'M3 21h18 M5 21V9l7-5 7 5v12 M9 21v-6h6v6 M12 11h.01'],
        ['title' => 'Academics', 'href' => '#programs', 'bg' => 'bg-[#0D4C8F]', 'img' => 'hero-photo.jpg',
         'desc' => 'From Preschool to Senior High School, a strong academic core paired with values formation.',
         'icon' => 'M4 19V5a2 2 0 012-2h13v16H6a2 2 0 00-2 2zm0 0a2 2 0 002 2h13 M9 7h6 M9 11h6'],
        ['title' => 'Athletics', 'href' => route('site.athletics'), 'bg' => 'bg-[#0A3A6E]', 'img' => 'img8-ms0j5mv7-iyk9.jpg',
         'desc' => 'Basketball, volleyball, and football teams competing from municipal meets to city tournaments.',
         'icon' => 'M12 3a9 9 0 100 18 9 9 0 000-18z M3 12h18 M12 3c3 3 3 15 0 18 M12 3c-3 3-3 15 0 18'],
    ];

    $heroSlides = ['hero-photo.jpg', 'img6-ms0h608q-ummb.jpg', 'img8-ms0j5mv7-iyk9.jpg'];
    $newsImages = $heroSlides; // announcements have no photo field yet — placeholders rotate

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'EducationalOrganization',
        'name' => 'My Messiah School of Cavite, Inc.',
        'url' => url('/'),
        'telephone' => $contact['phone'],
        'email' => $contact['email'],
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $contact['address'][0],
            'addressLocality' => 'General Mariano Alvarez',
            'addressRegion' => 'Cavite',
            'addressCountry' => 'PH',
        ],
        'sameAs' => array_values(array_filter($contact['social'])),
    ];
@endphp
<x-layout title="My Messiah School of Cavite" body-class="font-['Poppins',sans-serif] text-[#1c2530] bg-white">
    <x-slot:head>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
        <meta name="description" content="My Messiah School of Cavite — building future leaders with faith and excellence. Preschool to Senior High School in General Mariano Alvarez, Cavite. Enrollment is open for SY {{ $sy }}.">
        <link rel="canonical" href="{{ url('/') }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="My Messiah School of Cavite">
        <meta property="og:description" content="Building future leaders with faith and excellence. Enrollment is open for SY {{ $sy }}.">
        <meta property="og:url" content="{{ url('/') }}">
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    {{-- overflow-x-clip stops stray horizontal scroll on mobile without breaking position: sticky --}}
    <div class="overflow-x-clip" x-data="{
            heroSlide: 0,
            heroCount: {{ count($heroSlides) }},
            heroPaused: false,
            announcementSlide: 0,
            openFaq: 0,
            init() {
                // WCAG 2.2.2: respect reduced-motion and always offer a pause control.
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) this.heroPaused = true;
                setInterval(() => { if (!this.heroPaused) this.heroSlide = (this.heroSlide + 1) % this.heroCount }, 6000);
            }
        }">

        {{-- ===== HEADER ===== --}}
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
                <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-2 lg:h-20">
                    <a href="{{ $home ? '#top' : url('/') }}" class="flex min-w-0 items-center gap-2.5 sm:gap-3 {{ $focus }}">
                        <x-mmsc-logo class="h-10 w-10 flex-none sm:h-12 sm:w-12" />
                        <span class="font-serif text-[13px] font-semibold uppercase leading-tight tracking-wide text-white min-[400px]:text-sm sm:text-lg">My Messiah School of Cavite</span>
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
                    <div class="flex flex-none items-center gap-2 lg:hidden">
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

            {{-- HERO — slides up under the transparent nav on desktop (h-20 nav = -mt-20) --}}
            <section aria-roledescription="carousel" aria-label="Featured school photos" class="relative min-h-[560px] overflow-hidden sm:min-h-[600px] lg:-mt-20 lg:min-h-[700px]">
                @foreach ($heroSlides as $slide)
                    <div class="absolute inset-0 transition-opacity duration-1000" x-show="heroSlide === {{ $loop->index }}" x-transition.opacity
                         role="group" aria-roledescription="slide" aria-label="Slide {{ $loop->iteration }} of {{ count($heroSlides) }}">
                        <x-image-slot label="Students at a school event" :src="$slide" class="h-full w-full object-cover" />
                    </div>
                @endforeach

                <div class="absolute inset-0 bg-gradient-to-r from-[#0A2540]/85 via-[#0A2540]/55 to-[#0A2540]/20"></div>

                {{-- pb-44 keeps the text clear of the controls row (bottom-28) on mobile --}}
                <div class="relative mx-auto flex max-w-7xl flex-col justify-center px-6 pb-44 pt-12 text-white sm:px-8 lg:min-h-[700px] lg:pb-44 lg:pt-36">
                    <p class="font-serif text-2xl italic drop-shadow sm:text-4xl">Welcome to</p>
                    <h1 class="mt-2 max-w-3xl font-serif text-3xl font-extrabold leading-tight drop-shadow-md min-[400px]:text-4xl sm:text-6xl lg:text-7xl">My Messiah School of Cavite</h1>
                    <p class="mt-4 max-w-xl text-sm text-slate-100 drop-shadow sm:mt-5 sm:text-lg">Building Future Leaders with Faith and Excellence. Empowering young minds through holistic Christian education.</p>

                    <div class="mt-6 flex flex-wrap items-center gap-3 sm:mt-8">
                        <a href="#gallery" class="border border-white/70 px-6 py-3 text-sm font-bold text-white transition-colors hover:bg-white hover:text-[#0D4C8F] sm:px-7 sm:py-3.5 {{ $focus }}">Explore Now</a>
                    </div>
                </div>

                {{-- Slider arrows (left / right edge) — sm and up only; mobile uses the controls row below --}}
                <button type="button" @click="heroSlide = (heroSlide - 1 + heroCount) % heroCount" aria-label="Previous slide"
                        class="absolute left-6 top-1/2 z-10 hidden h-14 w-14 -translate-y-1/2 items-center justify-center border border-white/40 bg-[#0A2540]/40 text-white backdrop-blur-sm transition-colors hover:border-mmsc-orange hover:bg-mmsc-orange sm:flex {{ $focus }}">
                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M15 5l-7 7 7 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
                <button type="button" @click="heroSlide = (heroSlide + 1) % heroCount" aria-label="Next slide"
                        class="absolute right-6 top-1/2 z-10 hidden h-14 w-14 -translate-y-1/2 items-center justify-center border border-white/40 bg-[#0A2540]/40 text-white backdrop-blur-sm transition-colors hover:border-mmsc-orange hover:bg-mmsc-orange sm:flex {{ $focus }}">
                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M9 5l7 7-7 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>

                {{-- Slider controls (kept above the overlapping cards). On mobile: prev · bullets · pause · next --}}
                <div class="absolute inset-x-0 bottom-28 z-10 flex items-center justify-center gap-1 lg:bottom-40">
                    <button type="button" @click="heroSlide = (heroSlide - 1 + heroCount) % heroCount" aria-label="Previous slide"
                            class="flex h-11 w-11 items-center justify-center text-white/90 hover:text-white sm:hidden {{ $focus }}">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M15 5l-7 7 7 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>

                    @foreach ($heroSlides as $slide)
                        <button type="button" @click="heroSlide = {{ $loop->index }}" aria-label="Go to slide {{ $loop->iteration }}" :aria-current="heroSlide === {{ $loop->index }} ? 'true' : 'false'"
                                class="group flex h-11 items-center px-1 {{ $focus }}">
                            <span class="block h-[5px] transition-all duration-300" :class="heroSlide === {{ $loop->index }} ? 'w-8 bg-mmsc-orange sm:w-10' : 'w-4 bg-white/60 group-hover:bg-white sm:w-5'"></span>
                        </button>
                    @endforeach

                    <button type="button" @click="heroPaused = !heroPaused" :aria-label="heroPaused ? 'Play slideshow' : 'Pause slideshow'" class="flex h-11 w-11 items-center justify-center text-white/80 hover:text-white sm:ml-2 {{ $focus }}">
                        <svg aria-hidden="true" x-show="!heroPaused" width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><rect x="5" y="4" width="5" height="16"/><rect x="14" y="4" width="5" height="16"/></svg>
                        <svg aria-hidden="true" x-show="heroPaused" x-cloak width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M6 4l14 8-14 8z"/></svg>
                    </button>

                    <button type="button" @click="heroSlide = (heroSlide + 1) % heroCount" aria-label="Next slide"
                            class="flex h-11 w-11 items-center justify-center text-white/90 hover:text-white sm:hidden {{ $focus }}">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M9 5l7 7-7 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </div>
            </section>

            {{-- THREE PHOTO CARDS — overlap the bottom of the hero --}}
            <section aria-label="Explore MMSC" class="relative z-20 bg-transparent px-4 sm:px-8 dark:bg-[#0A2540]">
                <ul class="mx-auto -mt-24 grid max-w-6xl grid-cols-1 gap-6 md:grid-cols-3 lg:-mt-32">
                    @foreach ($featureCards as $b)
                        <li class="flex min-w-0">
                            <a href="{{ $b['href'] }}" class="group flex w-full flex-col bg-white shadow-2xl transition-transform duration-300 hover:-translate-y-1 {{ $focus }} dark:bg-[#123A63]">
                                <span class="block h-44 overflow-hidden">
                                    <x-image-slot :label="$b['title'] . ' photo'" :src="$b['img']" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" />
                                </span>
                                <span class="flex flex-1 flex-col gap-3 p-6 text-white transition-colors group-hover:bg-mmsc-orange {{ $b['bg'] }} dark:bg-[#123A63]">
                                    <span class="flex items-center gap-3">
                                        <svg aria-hidden="true" width="34" height="34" viewBox="0 0 24 24" fill="none" class="flex-none"><path d="{{ $b['icon'] }}" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        <span class="font-serif text-xl font-bold">{{ $b['title'] }}</span>
                                    </span>
                                    <span class="text-sm leading-relaxed text-white/90">{{ $b['desc'] }}</span>
                                    <span class="mt-auto pt-1 text-sm font-semibold">Learn More →</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- ABOUT / WELCOME (white) --}}
            <section id="about" aria-labelledby="about-title" class="scroll-mt-24 bg-white px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0A2540] transition-colors">
                <div class="mx-auto grid max-w-6xl grid-cols-1 items-center gap-10 md:grid-cols-2 md:gap-16">
                    <div class="flex flex-col gap-5">
                        <div class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">Welcome to MMSC</div>
                        <h2 id="about-title" class="font-serif text-2xl font-extrabold leading-tight text-mmsc-blue dark:text-white sm:text-[34px]">A Great Education Begins With the Right Community</h2>
                        <span class="block h-[3px] w-14 bg-mmsc-orange"></span>
                        <p class="max-w-md text-base leading-relaxed text-[#5b6675] dark:text-slate-300">At MMSC, education is more than just academic achievement — it is about nurturing curiosity, character, and lifelong confidence. We understand that finding a school that aligns with your family's values and your child's aspirations requires careful thought.</p>
                        <p class="max-w-md text-base leading-relaxed text-[#5b6675] dark:text-slate-300">Our holistic curriculum and supportive community are designed to give learners every advantage in an ever-changing world. Whether you are seeking a strong foundation for an early learner or a new academic path, we invite you to discover how an MMSC education prepares students to lead and succeed.</p>
                    </div>
                    <div class="relative">
                        <div class="absolute -bottom-4 -right-4 h-full w-full border-2 border-mmsc-orange" aria-hidden="true"></div>
                        <x-image-slot label="Students at a school event" src="img6-ms0h608q-ummb.jpg" class="relative h-[260px] w-full sm:h-[340px]" />
                    </div>
                </div>
            </section>

            {{-- NEWS & UPDATES (light blue) — wireframe: featured story, news cards below, dates + enrollment on the right --}}
            @php $news = collect($announcements)->take(5)->values(); @endphp
            <section id="announcements" aria-labelledby="news-title" class="scroll-mt-24 bg-[#F4F6F7] px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0d2f52] transition-colors">
                <div class="mx-auto max-w-6xl">
                    <div class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">School News</div>
                    <h2 id="news-title" class="mt-3 font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[32px]">News &amp; Updates</h2>
                    <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>

                    <div class="mt-10 grid grid-cols-1 gap-8 lg:grid-cols-3" x-data="{ featured: 0 }">

                        {{-- LEFT: featured story + news cards --}}
                        <div class="min-w-0 lg:col-span-2">
                            @if ($news->isNotEmpty())
                                <div x-ref="featured" aria-live="polite">
                                    @foreach ($news as $i => $n)
                                        <article x-show="featured === {{ $i }}" x-transition.opacity.duration.300ms @if ($i > 0) x-cloak @endif
                                                 class="grid overflow-hidden border-t-4 border-mmsc-orange bg-white shadow-lg md:grid-cols-5 dark:bg-[#123A63]">
                                            <div class="relative min-h-[240px] md:col-span-2">
                                                <x-image-slot label="School news photo" :src="$newsImages[$i % count($newsImages)]" class="absolute inset-0 h-full w-full object-cover" />
                                                <span class="absolute left-0 top-4 bg-mmsc-orange px-3 py-1 text-xs font-bold uppercase tracking-wider text-white">{{ $n['category_label'] }}</span>
                                            </div>
                                            <div class="flex min-w-0 flex-col p-6 sm:p-8 md:col-span-3">
                                                <p class="text-xs font-bold uppercase tracking-widest text-mmsc-orange-deep">Featured news</p>
                                                <h3 class="mt-2 break-words font-serif text-xl font-bold leading-snug text-[#0D4C8F] dark:text-white sm:text-2xl">{{ $n['headline'] }}</h3>
                                                <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $n['excerpt'] }}</p>
                                                <div class="mt-auto flex flex-wrap items-center gap-4 pt-6">
                                                    <a href="{{ route('site.calendar') }}" class="text-sm font-bold text-mmsc-blue hover:underline dark:text-mmsc-sky {{ $focus }}">See the calendar →</a>
                                                </div>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>

                                @if ($news->count() > 1)
                                    <ul class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2">
                                        @foreach ($news as $i => $n)
                                            <li class="min-w-0" x-show="featured !== {{ $i }}" @if ($i === 0) x-cloak @endif>
                                                <button type="button" @click="featured = {{ $i }}; $nextTick(() => $refs.featured.scrollIntoView({ behavior: 'smooth', block: 'nearest' }))"
                                                        aria-label="Read: {{ $n['headline'] }}"
                                                        class="group flex h-full w-full flex-col bg-white text-left shadow-md transition-shadow hover:shadow-xl dark:bg-[#123A63] {{ $focus }}">
                                                    <span class="relative block h-40 overflow-hidden">
                                                        <x-image-slot label="School news photo" :src="$newsImages[$i % count($newsImages)]" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105 motion-reduce:transition-none" />
                                                        <span class="absolute left-0 top-3 bg-mmsc-orange px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-white">{{ $n['category_label'] }}</span>
                                                    </span>
                                                    <span class="flex flex-1 flex-col gap-2 border-b-4 border-mmsc-orange p-5">
                                                        <span class="break-words font-serif text-base font-bold leading-snug text-mmsc-blue dark:text-white">{{ $n['headline'] }}</span>
                                                        <span class="line-clamp-3 text-sm leading-relaxed text-[#5b6675] dark:text-slate-300">{{ $n['excerpt'] }}</span>
                                                        <span class="mt-auto pt-2 text-xs font-bold text-mmsc-blue dark:text-mmsc-sky">Read here →</span>
                                                    </span>
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            @else
                                {{-- Nothing published yet: an honest empty state beats an invented headline --}}
                                <article class="grid overflow-hidden border-t-4 border-mmsc-orange bg-white shadow-lg md:grid-cols-5 dark:bg-[#123A63]">
                                    <div class="relative min-h-[240px] md:col-span-2">
                                        <x-image-slot label="Students at a school event" :src="$newsImages[1]" class="absolute inset-0 h-full w-full object-cover" />
                                        <span class="absolute left-0 top-4 bg-mmsc-orange px-3 py-1 text-xs font-bold uppercase tracking-wider text-white">Announcement</span>
                                    </div>
                                    <div class="flex flex-col p-6 sm:p-8 md:col-span-3">
                                        <h3 class="font-serif text-xl font-bold leading-snug text-[#0D4C8F] dark:text-white sm:text-2xl">Enrollment for S.Y. {{ $sy }} is open</h3>
                                        <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300">Check back here for the latest news from the school. Ready to apply now? Click Apply Now to get started.</p>
                                        <div class="mt-auto pt-6"><a href="{{ route('apply.now') }}" class="inline-block bg-mmsc-orange px-7 py-3 text-sm font-bold uppercase tracking-wider text-white shadow-md transition-colors hover:bg-amber-600 {{ $focus }}">Apply Now</a></div>
                                    </div>
                                </article>
                            @endif
                        </div>

                        {{-- RIGHT: upcoming dates + enrollment --}}
                        <div class="flex min-w-0 flex-col gap-8">
                            <div class="flex flex-col border-t-4 border-mmsc-orange bg-white shadow-lg dark:bg-[#123A63]">
                                <h3 class="px-5 py-4 font-serif text-xl font-bold text-mmsc-blue dark:text-white">Upcoming Dates</h3>
                                @forelse ($keyDates->take(4) as $d)
                                    <div class="flex items-start gap-3 border-t border-slate-100 px-5 py-4 dark:border-white/10">
                                        <span aria-hidden="true" class="flex h-9 w-9 flex-none items-center justify-center bg-mmsc-orange text-white"><svg width="16" height="16" viewBox="0 0 24 24" fill="none"><rect x="3" y="5" width="18" height="16" rx="1" stroke="currentColor" stroke-width="2"/><path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="2"/></svg></span>
                                        <div class="min-w-0">
                                            <div class="text-sm font-bold text-mmsc-blue dark:text-white">{{ $d['event'] }}</div>
                                            <div class="mt-0.5 text-xs text-[#697585] dark:text-slate-300">{{ $d['date'] }}</div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="border-t border-slate-100 px-5 py-5 text-sm text-[#697585] dark:border-white/10 dark:text-slate-300">Key dates for this school year have not been published yet — check back soon.</div>
                                @endforelse
                                <a href="{{ route('site.calendar') }}" class="border-t border-slate-100 px-5 py-4 text-sm font-bold text-mmsc-blue dark:border-white/10 dark:text-mmsc-sky {{ $focus }}">View Full Calendar →</a>
                            </div>

                            <div class="bg-gradient-to-br from-[#0D4C8F] to-[#0D6FA5] p-7 text-white shadow-lg">
                                <p class="text-xs font-bold uppercase tracking-widest text-mmsc-orange">SY {{ $sy }}</p>
                                <h3 class="mt-2 font-serif text-2xl font-bold">Enrollment Now Open</h3>
                                <p class="mt-3 text-sm leading-relaxed text-sky-100">Empowering young minds through holistic education and strong Christian values.</p>
                                <a href="{{ route('apply.now') }}" class="mt-6 inline-block bg-mmsc-orange px-8 py-3 text-sm font-bold uppercase tracking-wider text-white shadow-md transition-colors hover:bg-amber-600 {{ $focus }}">Apply Now</a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- MMSC EVENTS (white) --}}
            <section id="events" aria-labelledby="events-title" class="scroll-mt-24 bg-white px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0A2540] transition-colors">
                <div class="mx-auto max-w-6xl">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <div class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">MMSC Events</div>
                            <h2 id="events-title" class="mt-3 font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[30px]">Moments From Around Our Campus</h2>
                            <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>
                        </div>
                        <a href="{{ route('site.calendar') }}#highlights" class="text-sm font-bold text-mmsc-blue hover:underline dark:text-mmsc-sky {{ $focus }}">View All Events →</a>
                    </div>

                    <ul class="mt-10 grid grid-cols-1 gap-8 md:grid-cols-3">
                        @foreach ($stories as $s)
                            <li class="group flex min-w-0 flex-col bg-white shadow-md dark:bg-[#123A63]">
                                <div class="relative overflow-hidden">
                                    <x-image-slot :label="$s['title']" :src="$s['image']" class="h-52 w-full object-cover transition-transform duration-700 group-hover:scale-105 motion-reduce:transition-none" />
                                    <span class="absolute left-0 top-4 bg-mmsc-orange px-3 py-1 text-xs font-bold uppercase tracking-wider text-white">{{ $s['tag'] }}</span>
                                </div>
                                <div class="flex flex-1 flex-col gap-2 border-b-4 border-mmsc-orange p-5">
                                    @if ($s['year'])<p class="text-xs font-semibold text-[#697585] dark:text-slate-300">{{ $s['year'] }}</p>@endif
                                    <h3 class="font-serif text-lg font-bold leading-snug text-mmsc-blue dark:text-white">{{ $s['title'] }}</h3>
                                    <p class="line-clamp-4 text-sm leading-relaxed text-[#5b6675] dark:text-slate-300">{{ $s['summary'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>

            {{-- PROGRAMS (light blue): hover/tap a level and it expands with details --}}
            <section id="programs" aria-labelledby="programs-title" class="scroll-mt-24 bg-[#F4F6F7] px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0d2f52] transition-colors"
                     x-data="{ active: 0 }" @select-program.window="active = $event.detail">
                <div class="mx-auto max-w-6xl">
                    <div class="mx-auto mb-12 flex max-w-xl flex-col items-center gap-3 text-center">
                        <div class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">Academics — Programs Offered</div>
                        <h2 id="programs-title" class="font-serif text-2xl font-extrabold leading-tight text-mmsc-blue dark:text-white sm:text-[32px]">Explore Learning at My Messiah School of Cavite</h2>
                        <span class="block h-[3px] w-14 bg-mmsc-orange"></span>
                        <p class="text-sm text-[#697585] dark:text-slate-300">Hover over, or tap, a level to see what it offers.</p>
                    </div>

                    <div class="flex flex-col gap-3 lg:h-[480px] lg:flex-row">
                        @foreach ($programs as $i => $p)
                            <article class="group relative min-w-0 overflow-hidden bg-[#0A2540] shadow-lg transition-all duration-500 ease-out motion-reduce:transition-none"
                                     :class="active === {{ $i }} ? 'min-h-[30rem] lg:min-h-0 lg:flex-[4]' : 'h-24 lg:h-auto lg:flex-1'"
                                     @pointerenter="if ($event.pointerType === 'mouse') active = {{ $i }}">
                                <div class="absolute inset-0">
                                    <x-image-slot :label="$p['title'] . ' photo'" :src="$p['image']" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105 motion-reduce:transition-none" />
                                </div>
                                <div class="absolute inset-0 transition-colors duration-500" :class="active === {{ $i }} ? 'bg-gradient-to-t from-[#0A2540]/95 via-[#0A2540]/60 to-[#0A2540]/25' : 'bg-[#0A2540]/65'"></div>

                                {{-- Collapsed label (also the control that opens the card) --}}
                                <button type="button" x-show="active !== {{ $i }}" @click="active = {{ $i }}" @focus="active = {{ $i }}" :aria-expanded="(active === {{ $i }}).toString()"
                                        aria-label="Show details for {{ $p['title'] }}"
                                        class="absolute inset-0 z-10 flex items-center justify-between gap-3 px-5 text-left text-white lg:flex-col lg:items-center lg:justify-end lg:px-0 lg:pb-6 {{ $focus }}">
                                    <span class="flex min-w-0 flex-col lg:flex-row lg:items-center lg:gap-3 lg:[writing-mode:vertical-rl] lg:rotate-180">
                                        <span class="font-serif text-base font-bold leading-tight sm:text-lg">{{ $p['title'] }}</span>
                                        <span class="text-[11px] font-semibold uppercase tracking-widest text-mmsc-orange">{{ $p['ages'] }}</span>
                                    </span>
                                    <span aria-hidden="true" class="flex h-9 w-9 flex-none items-center justify-center bg-mmsc-orange text-xl font-bold lg:mt-4">+</span>
                                </button>

                                {{-- Expanded details (fixed width on desktop so text does not reflow while the card grows) --}}
                                <div x-show="active === {{ $i }}" class="absolute inset-x-0 bottom-0 z-10 max-h-full overflow-y-auto p-5 text-white sm:p-8 lg:w-[34rem]">
                                    <div x-show="active === {{ $i }}" x-transition:enter="transition duration-500 delay-100" x-transition:enter-start="opacity-0 translate-y-6" x-transition:enter-end="opacity-100 translate-y-0">
                                        <span class="inline-block bg-mmsc-orange px-3 py-1 text-xs font-bold uppercase tracking-widest">{{ $p['ages'] }}</span>
                                        <h3 class="mt-3 font-serif text-2xl font-bold sm:text-3xl">{{ $p['title'] }}</h3>
                                        <p class="mt-3 max-w-md text-sm leading-relaxed text-sky-100">{{ $p['desc'] }}</p>
                                    </div>
                                    <div x-show="active === {{ $i }}" x-transition:enter="transition duration-500 delay-300" x-transition:enter-start="opacity-0 translate-y-6" x-transition:enter-end="opacity-100 translate-y-0">
                                        <ul class="mt-4 space-y-2 text-sm">
                                            @foreach ($p['highlights'] as $h)
                                                <li class="flex items-center gap-2.5">
                                                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" class="flex-none text-mmsc-orange"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="M7.5 12.5l3 3 6-6.5" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                    {{ $h }}
                                                </li>
                                            @endforeach
                                        </ul>
                                        <div class="mt-6 flex flex-wrap items-center gap-3">
                                            <a href="{{ route('apply.now') }}" class="bg-mmsc-orange px-6 py-2.5 text-sm font-bold text-white transition-colors hover:bg-amber-600 {{ $focus }}">Apply Now</a>
                                            <a href="{{ route('site.admissions') }}" class="border border-white/70 px-6 py-2.5 text-sm font-bold text-white transition-colors hover:bg-white hover:text-[#0D4C8F] {{ $focus }}">Admission Details</a>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                </div>
            </section>

            {{-- MMSC LIFE (white) --}}
            <section id="gallery" aria-labelledby="gallery-title" class="scroll-mt-24 bg-white px-4 py-14 sm:px-6 sm:py-[90px] dark:bg-[#0A2540] transition-colors">
                <div class="mx-auto max-w-6xl">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <div class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">MMSC Life</div>
                            <h2 id="gallery-title" class="mt-3 font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[30px]">The Campus Experience</h2>
                            <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>
                        </div>
                        <a href="{{ route('site.life') }}" class="text-sm font-bold text-mmsc-blue hover:underline dark:text-mmsc-sky {{ $focus }}">See more of MMSC Life →</a>
                    </div>
                    <p class="mt-4 max-w-3xl text-sm leading-relaxed text-[#697585] dark:text-slate-300">A guided tour designed for prospective students and their families. Come see our facilities, meet our community, and get a feel for everyday life at MMSC.</p>

                    <ul class="mt-10 grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($campusExperience as $exp)
                            <li class="group flex min-w-0 flex-col bg-white shadow-md dark:bg-[#123A63]">
                                <div class="overflow-hidden">
                                    <x-image-slot :label="$exp['title'] . ' photo'" :src="$exp['image']" class="h-[200px] w-full object-cover transition-transform duration-700 group-hover:scale-105 motion-reduce:transition-none" />
                                </div>
                                <div class="flex flex-col gap-2 border-b-4 border-mmsc-orange p-5">
                                    <h3 class="font-serif text-lg font-bold text-mmsc-blue dark:text-white">{{ $exp['title'] }}</h3>
                                    <p class="text-sm leading-relaxed text-[#5b6675] dark:text-slate-300">{{ $exp['desc'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-10 text-center">
                        <a href="{{ route('site.life') }}" class="inline-flex items-center gap-2 bg-mmsc-orange px-8 py-3.5 text-sm font-bold uppercase tracking-wider text-white shadow-md transition-colors hover:bg-amber-600 {{ $focus }}">See More <span aria-hidden="true">→</span></a>
                    </div>
                </div>
            </section>

            {{-- ATHLETICS (light blue): photo carousel, hover for the story. Replaces the old Achievements block. --}}
            <section id="athletics" aria-labelledby="athletics-title" class="scroll-mt-24 bg-[#F4F6F7] px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0d2f52] transition-colors"
                     x-data="{ scroll(d) { const t = $refs.track; t.scrollBy({ left: d * t.clientWidth * 0.8, behavior: 'smooth' }) } }">
                <div class="mx-auto max-w-6xl">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <div class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">Athletics</div>
                            <h2 id="athletics-title" class="mt-3 font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[30px]">Play With Heart. Represent With Pride.</h2>
                            <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="scroll(-1)" aria-label="Previous photos" class="flex h-11 w-11 items-center justify-center border border-[#c7d4e3] bg-white text-mmsc-blue hover:bg-slate-100 dark:border-white/20 dark:bg-transparent dark:text-white dark:hover:bg-white/10 {{ $focus }}">←</button>
                            <button type="button" @click="scroll(1)" aria-label="Next photos" class="flex h-11 w-11 items-center justify-center border border-mmsc-blue bg-mmsc-blue text-white hover:bg-[#0A3A6E] {{ $focus }}">→</button>
                        </div>
                    </div>

                    <div x-ref="track" tabindex="0" role="region" aria-label="Athletics photo carousel"
                         class="mt-10 flex snap-x snap-mandatory gap-5 overflow-x-auto pb-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        @foreach ($athletics as $a)
                            <a href="{{ route('site.athletics') }}#{{ $a['slug'] }}" class="group relative block h-[380px] w-72 max-w-[85vw] flex-none snap-start overflow-hidden bg-[#0A2540] shadow-lg sm:w-80 {{ $focus }}">
                                <div class="absolute inset-0">
                                    <x-image-slot :label="$a['title'] . ' photo'" :src="$a['image']" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110 motion-reduce:transition-none" />
                                </div>
                                <div class="absolute inset-0 bg-gradient-to-t from-[#0A2540]/90 via-transparent to-transparent"></div>
                                <span class="absolute left-0 top-5 bg-mmsc-orange px-3 py-1 text-xs font-bold uppercase tracking-wider text-white">{{ $a['tag'] }}</span>
                                <div class="absolute inset-x-0 bottom-0 p-6 text-white">
                                    <h3 class="font-serif text-xl font-bold">{{ $a['title'] }}</h3>
                                    <p class="mt-1 text-sm text-sky-100">{{ $a['blurb'] }}</p>
                                </div>
                                {{-- Hover / focus: the story slides up --}}
                                <div class="absolute inset-0 flex translate-y-full flex-col justify-end bg-[#0D4C8F]/95 p-6 text-white transition-transform duration-500 ease-out group-hover:translate-y-0 group-focus-visible:translate-y-0 motion-reduce:transition-none">
                                    <h3 class="font-serif text-xl font-bold">{{ $a['title'] }}</h3>
                                    <span class="mt-3 block h-[3px] w-12 bg-mmsc-orange"></span>
                                    <p class="mt-3 text-sm leading-relaxed text-sky-50">{{ $a['detail'] }}</p>
                                    <span class="mt-4 text-sm font-bold">View on Athletics page →</span>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <div class="mt-8 text-center">
                        <a href="{{ route('site.athletics') }}" class="inline-flex items-center gap-2 bg-mmsc-orange px-8 py-3.5 text-sm font-bold uppercase tracking-wider text-white shadow-md transition-colors hover:bg-amber-600 {{ $focus }}">See All Athletics <span aria-hidden="true">→</span></a>
                    </div>
                </div>
            </section>

            {{-- SCHOLARSHIP & FINANCIAL ASSISTANCE (white) --}}
            <section id="scholarships" aria-labelledby="scholarships-title" class="scroll-mt-24 bg-white px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0A2540] transition-colors">
                <div class="mx-auto max-w-6xl">
                    <div class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">Scholarship &amp; Financial Assistance</div>
                    <h2 id="scholarships-title" class="mt-3 max-w-2xl font-serif text-2xl font-extrabold leading-tight text-mmsc-blue dark:text-white sm:text-[30px]">Our scholarships recognise and support students who strive for excellence in all they do.</h2>
                    <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>
                    <p class="mt-4 max-w-3xl text-sm leading-relaxed text-[#697585] dark:text-slate-300">At MMSC, we are committed to making quality private education accessible through Philippine government subsidy programs managed by the Private Education Assistance Committee (PEAC) under the E-GASTPE framework:</p>

                    <div class="mt-12 flex flex-col gap-12 sm:gap-16">
                        @foreach ($scholarships as $s)
                            <div class="grid grid-cols-1 items-center gap-6 md:grid-cols-2 md:gap-10">
                                <x-image-slot :label="$s['label'] . ' flyer'" src="img8-ms0j5mv7-iyk9.jpg" class="h-[200px] w-full shadow-lg sm:h-[260px] {{ $s['imageFirst'] ? 'md:order-1' : 'md:order-2' }}" />
                                <div class="min-w-0 border-l-4 border-mmsc-orange pl-6 {{ $s['imageFirst'] ? 'md:order-2' : 'md:order-1' }}">
                                    <h3 class="font-serif text-xl font-extrabold text-mmsc-blue dark:text-white sm:text-2xl">{{ $s['label'] }}</h3>
                                    <div class="mt-1 text-sm font-medium text-mmsc-orange-deep">{{ $s['grade'] }} · {{ $s['range'] }}</div>
                                    <p class="mt-4 text-sm leading-relaxed text-[#697585] dark:text-slate-300">{{ $s['desc'] }}</p>
                                    <a href="{{ route('site.admissions') }}" class="mt-4 inline-block text-sm font-bold text-mmsc-blue dark:text-mmsc-sky {{ $focus }}">How to apply →</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- ADMISSION PROCESS + KEY DATES (light blue) --}}
            <section id="admission" aria-labelledby="admission-title" class="scroll-mt-24 bg-[#F4F6F7] px-4 py-14 sm:px-6 sm:py-[90px] dark:bg-[#0d2f52] transition-colors"
                     x-data="{ step: 0, total: {{ count($admissionSteps) }} }">
                <div class="mx-auto max-w-6xl">
                    <div class="grid grid-cols-1 gap-10 lg:grid-cols-5 lg:gap-14">

                        {{-- Left: flyer + progress card --}}
                        <div class="min-w-0 lg:col-span-2">
                            <div class="lg:sticky lg:top-32">
                                <div class="relative">
                                    <div class="absolute -bottom-3 -right-3 h-full w-full border-2 border-mmsc-orange" aria-hidden="true"></div>
                                    <x-image-slot label="Admission process flyer" src="img8-ms0j5mv7-iyk9.jpg" class="relative h-[220px] w-full object-cover" />
                                </div>
                                <div class="relative mx-3 -mt-8 bg-gradient-to-br from-[#0A2540] to-[#0D4C8F] p-7 text-white shadow-xl">
                                    <div class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange">Admission Process</div>
                                    <h2 id="admission-title" class="mt-2 font-serif text-2xl font-extrabold leading-tight">Your Path to Enrollment</h2>
                                    <p class="mt-3 text-sm leading-relaxed text-sky-100">Six simple steps — most of it done online. Tap a step to see what to do.</p>

                                    <div class="mt-5" aria-live="polite">
                                        <div class="flex justify-between text-xs font-semibold">
                                            <span>Step <span x-text="step === null ? 0 : step + 1"></span> of {{ count($admissionSteps) }}</span>
                                            <span x-text="Math.round(((step === null ? 0 : step + 1) / total) * 100) + '%'"></span>
                                        </div>
                                        <div class="mt-2 h-1.5 bg-white/20"><div class="h-full bg-mmsc-orange transition-all duration-500" :style="`width: ${((step === null ? 0 : step + 1) / total) * 100}%`"></div></div>
                                    </div>

                                    <div class="mt-6 flex flex-wrap items-center gap-3">
                                        <a href="{{ route('apply.now') }}" class="bg-mmsc-orange px-6 py-3 text-sm font-bold uppercase tracking-wider text-white transition-colors hover:bg-amber-600 {{ $focus }}">Apply Now</a>
                                        <a href="{{ route('admission.track') }}" class="border border-white/60 px-6 py-3 text-sm font-bold text-white transition-colors hover:bg-white hover:text-[#0D4C8F] {{ $focus }}">Track Application</a>
                                    </div>
                                    <a href="{{ route('site.admissions') }}" class="mt-4 inline-block text-sm font-semibold underline-offset-4 hover:underline {{ $focus }}">Full admission guide →</a>
                                </div>
                            </div>
                        </div>

                        {{-- Right: timeline --}}
                        <ol class="relative flex min-w-0 flex-col gap-4 before:absolute before:bottom-6 before:left-6 before:top-6 before:w-px before:bg-[#c7d4e3] dark:before:bg-white/20 lg:col-span-3">
                            @foreach ($admissionSteps as $i => $s)
                                <li class="relative flex gap-3 sm:gap-4">
                                    <span aria-hidden="true" class="relative z-10 flex h-12 w-12 flex-none items-center justify-center border-2 font-serif text-sm font-bold transition-all duration-300"
                                          :class="step === {{ $i }} ? 'scale-110 border-mmsc-orange bg-mmsc-orange text-white' : (step !== null && step > {{ $i }} ? 'border-mmsc-blue bg-mmsc-blue text-white' : 'border-mmsc-blue bg-white text-mmsc-blue dark:bg-[#0d2f52] dark:text-white')">{{ $s['n'] }}</span>
                                    <div class="min-w-0 flex-1 border-l-4 bg-white transition-all duration-300 dark:bg-white/5"
                                         :class="step === {{ $i }} ? 'border-mmsc-orange shadow-lg' : 'border-transparent shadow-sm hover:border-mmsc-blue/40'">
                                        <h3>
                                            <button type="button" @click="step = step === {{ $i }} ? null : {{ $i }}" :aria-expanded="(step === {{ $i }}).toString()" aria-controls="adm-step-{{ $i }}" id="adm-step-btn-{{ $i }}"
                                                    class="flex w-full items-center justify-between gap-4 px-4 py-4 text-left sm:px-5 {{ $focus }}">
                                                <span class="text-sm font-semibold text-[#0D2C51] dark:text-slate-100 sm:text-[15px]">{{ $s['title'] }}</span>
                                                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" class="flex-none text-mmsc-blue transition-transform duration-300 dark:text-white" :class="step === {{ $i }} && 'rotate-180'"><path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            </button>
                                        </h3>
                                        <div id="adm-step-{{ $i }}" role="region" aria-labelledby="adm-step-btn-{{ $i }}" x-show="step === {{ $i }}" x-collapse class="px-4 pb-5 text-[13.5px] leading-relaxed text-[#5b6675] dark:text-slate-300 sm:px-5">{{ $s['desc'] }}</div>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    {{-- KEY DATES --}}
                    <div id="key-dates" class="mt-20 scroll-mt-24">
                        <div class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">Key Dates and Deadlines</div>
                        <h2 class="mt-3 font-serif text-xl font-extrabold leading-tight text-mmsc-blue dark:text-white sm:text-[28px]">Important milestones for the upcoming school year (SY {{ $sy }}).</h2>
                        <p class="mt-4 max-w-3xl text-sm leading-relaxed text-[#697585] dark:text-slate-300">Our admission timeline ensures applicants stay on track. Applications open at the start of the enrollment season, with deadlines clearly announced for submissions, document requirements, and assessments. Admission results are released promptly, followed by a confirmation period for accepted students. Orientation activities then prepare new enrollees before classes officially begin.</p>

                        <div class="mt-8 overflow-hidden bg-gradient-to-br from-[#0A2540] via-[#0D4C8F] to-[#0D6FA5] shadow-2xl">
                            <div class="flex flex-wrap items-center justify-between gap-2 bg-mmsc-orange px-6 py-3 text-white">
                                <span class="font-serif text-base font-bold">SY {{ $sy }} Calendar</span>
                                <a href="{{ route('site.calendar') }}" class="text-sm font-semibold underline-offset-4 hover:underline {{ $focus }}">Open full calendar →</a>
                            </div>

                            @if ($keyDates->isNotEmpty())
                                <div role="table" aria-label="Key dates and deadlines">
                                    <div role="row" class="hidden grid-cols-12 gap-4 border-b border-white/15 px-6 py-3 text-xs font-bold uppercase tracking-wider text-sky-200 sm:grid">
                                        <div role="columnheader" class="col-span-4">Event</div>
                                        <div role="columnheader" class="col-span-3">Date</div>
                                        <div role="columnheader" class="col-span-5">Description</div>
                                    </div>
                                    @foreach ($keyDates as $d)
                                        <div role="row" class="group flex flex-col gap-2 border-b border-white/10 px-6 py-5 transition-colors last:border-b-0 hover:bg-white/10 sm:grid sm:grid-cols-12 sm:items-center sm:gap-4">
                                            <div role="cell" class="flex items-center gap-3 sm:col-span-4">
                                                <span aria-hidden="true" class="h-3 w-3 flex-none rotate-45 bg-mmsc-orange transition-transform duration-300 group-hover:scale-125"></span>
                                                <span class="font-serif text-base font-bold text-white">{{ $d['event'] }}</span>
                                            </div>
                                            <div role="cell" class="sm:col-span-3">
                                                <span class="inline-flex items-center gap-2 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white ring-1 ring-white/20">
                                                    <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" class="flex-none"><rect x="3" y="5" width="18" height="16" rx="1" stroke="currentColor" stroke-width="2"/><path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="2"/></svg>
                                                    {{ $d['date'] }}
                                                </span>
                                            </div>
                                            <div role="cell" class="text-sm leading-relaxed text-sky-100 sm:col-span-5">{{ $d['desc'] }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="px-6 py-10 text-center text-sm text-sky-100">Key dates for this school year have not been published yet — check back soon.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            {{-- FAQ (white) --}}
            <section id="faq" aria-labelledby="faq-title" class="scroll-mt-24 bg-white px-4 py-14 sm:px-6 sm:py-[90px] dark:bg-[#0A2540] transition-colors">
                <div class="mx-auto grid max-w-6xl grid-cols-1 gap-10 lg:grid-cols-5 lg:gap-14">
                    <div class="min-w-0 lg:col-span-2">
                        <div class="relative overflow-hidden bg-gradient-to-br from-[#0D4C8F] to-[#0A2540] p-8 text-white shadow-xl lg:sticky lg:top-32">
                            <span aria-hidden="true" class="pointer-events-none absolute -right-2 -top-8 select-none font-serif text-[11rem] font-black leading-none text-white/10">?</span>
                            <div class="relative">
                                <div class="text-[13px] font-semibold uppercase tracking-[.35em] text-mmsc-orange">FAQs</div>
                                <h2 id="faq-title" class="mt-3 font-serif text-2xl font-extrabold leading-tight sm:text-[30px]">Frequently Asked Questions</h2>
                                <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>
                                <p class="mt-4 text-sm leading-relaxed text-sky-100">Quick answers for applicants and parents. Can't find yours? We're happy to help.</p>
                                <div class="mt-6 flex flex-wrap items-center gap-3">
                                    <a href="{{ route('site.contact') }}" class="bg-mmsc-orange px-6 py-3 text-sm font-bold uppercase tracking-wider text-white transition-colors hover:bg-amber-600 {{ $focus }}">Ask Us</a>
                                    <a href="{{ $contact['phone_href'] }}" class="text-sm font-semibold underline-offset-4 hover:underline {{ $focus }}">{{ $contact['phone'] }}</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex min-w-0 flex-col gap-3 lg:col-span-3">
                        @foreach ($faqs as $i => $f)
                            <div class="border-l-4 transition-all duration-300"
                                 :class="openFaq === {{ $i }} ? 'border-mmsc-orange bg-white shadow-lg ring-1 ring-black/5 dark:bg-[#123A63] dark:ring-white/10' : 'border-transparent bg-[#F4F6F7] hover:border-mmsc-blue/40 dark:bg-white/5'">
                                <h3>
                                    <button type="button" @click="openFaq = openFaq === {{ $i }} ? null : {{ $i }}" :aria-expanded="(openFaq === {{ $i }}).toString()" aria-controls="faq-panel-{{ $i }}" id="faq-btn-{{ $i }}"
                                            class="flex w-full items-center gap-3 px-4 py-5 text-left sm:gap-4 sm:px-5 {{ $focus }}">
                                        <span aria-hidden="true" class="font-serif text-sm font-bold text-mmsc-orange-deep">Q{{ $i + 1 }}</span>
                                        <span class="flex-1 text-sm font-semibold text-[#0D2530] dark:text-slate-100 sm:text-[15px]">{{ $f['q'] }}</span>
                                        <span aria-hidden="true" class="flex h-8 w-8 flex-none items-center justify-center transition-all duration-300"
                                              :class="openFaq === {{ $i }} ? 'rotate-45 bg-mmsc-orange text-white' : 'bg-white text-mmsc-blue dark:bg-white/10 dark:text-white'">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                                        </span>
                                    </button>
                                </h3>
                                <div id="faq-panel-{{ $i }}" role="region" aria-labelledby="faq-btn-{{ $i }}" x-show="openFaq === {{ $i }}" x-collapse class="px-4 pb-6 pl-4 text-sm leading-relaxed text-[#5b6675] dark:text-slate-300 sm:pl-[3.25rem] sm:pr-5">{{ $f['a'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </main>

        {{-- ===== QUICK LINKS + FOOTER ===== --}}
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
                <div class="min-w-0 lg:col-span-2">
                    <h2 id="quick-links-title" class="font-serif text-2xl font-bold">Quick Links</h2>
                    <span class="mt-3 block h-[3px] w-14 bg-mmsc-orange"></span>
                    <ul class="mt-8 grid grid-cols-1 gap-px bg-white/15 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($quickLinks as $q)
                            <li class="bg-[#0D4C8F] dark:bg-[#0d2f52]">
                                <a href="{{ $q['href'] }}" class="group flex h-full items-center justify-between gap-3 px-5 py-5 transition-colors hover:bg-mmsc-orange focus-visible:bg-mmsc-orange focus-visible:outline-none">
                                    <span class="min-w-0">
                                        <span class="block font-serif text-base font-bold">{{ $q['label'] }}</span>
                                        <span class="mt-0.5 block text-xs text-sky-100 group-hover:text-white group-focus-visible:text-white">{{ $q['desc'] }}</span>
                                    </span>
                                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" class="flex-none transition-transform group-hover:translate-x-1"><path d="M5 12h14M13 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="min-w-0">
                    <h2 class="font-serif text-2xl font-bold">Talk to Admissions</h2>
                    <span class="mt-3 block h-[3px] w-14 bg-mmsc-orange"></span>
                    <p class="mt-6 text-sm leading-relaxed text-sky-100">Questions about enrollment, requirements, or scholarships? Our team is happy to help your family.</p>
                    <ul class="mt-5 space-y-2 text-sm">
                        <li><a href="{{ $c['phone_href'] }}" class="font-semibold hover:underline {{ $focus }}">{{ $c['phone'] }}</a></li>
                        <li><a href="mailto:{{ $c['email'] }}" class="break-all font-semibold hover:underline {{ $focus }}">{{ $c['email'] }}</a></li>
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
                <div class="flex min-w-0 flex-col gap-4">
                    <a href="{{ $root }}" class="flex items-center gap-3 {{ $focus }}">
                        <x-mmsc-logo class="h-12 w-12 flex-none" />
                        <span class="font-serif text-[15px] font-bold uppercase leading-snug text-white">My Messiah School of Cavite, Inc.</span>
                    </a>
                    <address class="flex flex-col gap-1 text-sm not-italic leading-relaxed">
                        @foreach ($c['address'] as $line)<span>{{ $line }}</span>@endforeach
                        <a href="{{ $c['phone_href'] }}" class="mt-2 text-[#BFCDDE] hover:text-white {{ $focus }}">{{ $c['phone'] }}</a>
                        <a href="mailto:{{ $c['email'] }}" class="break-all text-[#BFCDDE] hover:text-white {{ $focus }}">{{ $c['email'] }}</a>
                        @isset($social['facebook'])
                            <a href="{{ $social['facebook'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-[#BFCDDE] hover:text-white {{ $focus }}"><svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="{{ $fbIcon }}" fill="currentColor"/></svg>Facebook<span class="sr-only"> (opens in a new tab)</span></a>
                        @endisset
                    </address>
                </div>

                @foreach ($columns as $heading => $items)
                    <nav aria-label="{{ $heading }}" class="min-w-0">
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
    </div>
</x-layout>