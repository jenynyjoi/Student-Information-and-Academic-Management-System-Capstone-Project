@php
    $programs = [
        ['title' => 'Preschool', 'ages' => 'Nursery – Kindergarten', 'desc' => 'Play-based learning that builds curiosity, language, and social skills.'],
        ['title' => 'Elementary', 'ages' => 'Grades 1 – 6', 'desc' => 'A strong academic core paired with values formation, grades 1–6.'],
        ['title' => 'Junior High School', 'ages' => 'Grades 7 – 10', 'desc' => 'Deepening subject mastery and leadership through grades 7–10.'],
        ['title' => 'Senior High School', 'ages' => 'Grades 11 – 12', 'desc' => 'Track specialization preparing students for college and career.'],
    ];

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

    $admissionSteps = [
        ['n' => '01', 'title' => 'Click "Apply Now"', 'desc' => 'Click Apply Now on the homepage banner or menu to start your online registration, then sign in with your Google/Gmail account.'],
        ['n' => '02', 'title' => 'Fill Out Form & Upload Requirements', 'desc' => 'Complete the form with accurate details, then upload scanned PSA Birth Certificate, Report Card/Form 138, and 2x2 photo.'],
        ['n' => '03', 'title' => 'Review & Submit', 'desc' => 'Double-check your details and files, accept the data privacy agreement, and submit your application.'],
        ['n' => '04', 'title' => 'Download E-Application Form', 'desc' => 'Download your generated form with your unique Application Reference Code.'],
        ['n' => '05', 'title' => 'On-site Document Submission', 'desc' => "Visit the MMSC Registrar's Office with original documents and your printed E-Application Form for verification."],
        ['n' => '06', 'title' => 'Pay & Complete Enrollment', 'desc' => 'Choose your payment scheme, pay the reservation/down payment, and receive your official Student ID.'],
    ];

    /*
     * $announcements and $keyDates arrive from SchoolLandingController, read
     * live from the one real Announcement table — the hardcoded five rows that
     * used to live here (and the hero card's own invented headline) were the
     * reason this page could tell a family two different first days of school
     * in two different sections. See the controller for how the two surfaces
     * are told apart from one source.
     */

    $achievements = [
        ['title' => 'Academic Awards', 'desc' => 'Regional and division honors across multiple grade levels.', 'icon' => 'M8 4h8v3a4 4 0 01-8 0V4z M6 4H4v2a4 4 0 004 4 M18 4h2v2a4 4 0 01-4 4 M12 11v5 M9 19h6 M10 16h4v3h-4z'],
        ['title' => 'Board Performance', 'desc' => 'Strong passing rates among graduates in licensure examinations.', 'icon' => 'M9 3h6v6a3 3 0 01-6 0V3z M5 21l4-4 M15 21l-4-4 M12 17v-2'],
        ['title' => 'Sports Championships', 'desc' => 'Division and regional titles in basketball, volleyball, and athletics.', 'icon' => 'M12 2l2.5 6.5L21 9l-5 4.5L17.5 21 12 17l-5.5 4L8 13.5 3 9l6.5-.5L12 2z'],
        ['title' => 'Community Outreach', 'desc' => 'Yearly feeding programs and relief drives led by students and staff.', 'icon' => 'M12 21s-7-4.5-9.5-9C1 8.5 3 5 6.5 5c2 0 3.5 1.2 5.5 3.5C14 6.2 15.5 5 17.5 5 21 5 23 8.5 21.5 12c-2.5 4.5-9.5 9-9.5 9z'],
        ['title' => 'School Recognition', 'desc' => 'Certified by DepEd as a Center of Excellence in values education.', 'icon' => 'M12 3l7 4v5c0 5-3.5 8-7 9-3.5-1-7-4-7-9V7l7-4z M9 12l2 2 4-4'],
    ];

    $campusExperience = [
        ['title' => 'Dining On Campus', 'desc' => 'A guided look at our dining hall and everyday student favorites, from morning snacks to shared lunches with friends.'],
        ['title' => 'Arts & Culture', 'desc' => 'See where students rehearse, perform, and celebrate Filipino heritage through music, dance, and the visual arts.'],
        ['title' => 'Health & Wellness', 'desc' => 'A walk through our clinic and wellness programs that keep students healthy, supported, and ready to learn.'],
    ];

    $faqs = [
        ['q' => 'What documents are required?', 'a' => 'A completed application form, PSA birth certificate, report card or school records (if transferring), and 2x2 photos. Our admissions office will confirm the full checklist once you submit your inquiry.'],
        ['q' => 'Is there an entrance exam or interview?', 'a' => 'Yes, applicants take a short grade-appropriate assessment and join a family interview as part of the admissions process.'],
        ['q' => "How will I know if I've been accepted?", 'a' => 'Admission results are released through your applicant portal and by email, followed by a confirmation period to secure your slot.'],
        ['q' => 'Who can I contact for help?', 'a' => 'Reach our admissions office at info@mmsc.edu.ph or (046) 000-0000, or visit us in Panza, Dasmariñas, Cavite.'],
    ];

    $mainNavLinks = [
        ['href' => '#about', 'label' => 'About'],
        ['href' => '#key-dates', 'label' => 'Calendar'],
        ['href' => '#news', 'label' => 'Contact'],
    ];

    $secondaryNavLinks = [
        ['href' => '#programs', 'label' => 'Academics'],
        ['href' => '#admission', 'label' => 'Admission'],
        ['href' => '#gallery', 'label' => 'MMSC Life'],
        ['href' => '#news', 'label' => 'News & Events'],
        ['href' => '#athletics', 'label' => 'Athletics'],
    ];
@endphp
<x-layout title="My Messiah School of Cavite" body-class="font-body text-[#1c2530] bg-slate-50">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Roboto+Serif:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    </x-slot:head>

    <div x-data="{
            heroSlide: 0,
            announcementSlide: 0,
            openFaq: null,
            mobileNavOpen: false,
            init() { setInterval(() => { this.heroSlide = (this.heroSlide + 1) % 3 }, 5000) }
        }">

        {{-- PRIMARY TOP HEADER --}}
        <header class="sticky top-0 z-50 border-b border-slate-200 bg-[#F4F6F8] px-4 py-2.5 sm:px-8 dark:border-slate-700 dark:bg-[#0A2540]">
            <div class="mx-auto flex max-w-7xl items-center justify-between">
                <div class="flex items-center gap-3">
                    <x-mmsc-logo class="h-9 w-9 sm:h-10 sm:w-10" />
                    <div class="font-serif text-sm font-medium uppercase tracking-wide text-[#0D4C8F] sm:text-base dark:text-white">
                        My Messiah School of Cavite
                    </div>
                </div>

                <div class="hidden items-center gap-10 lg:flex">
                    @foreach ($mainNavLinks as $link)
                        <a href="{{ $link['href'] }}" class="text-sm font-semibold text-slate-700 hover:text-mmsc-orange dark:text-slate-200">{{ $link['label'] }}</a>
                    @endforeach

                    <div class="flex items-center gap-6 rounded-md bg-white px-5 py-2.5 shadow-sm dark:bg-white/5">
                        <a href="{{ route('portal.login') }}" class="flex items-center gap-1.5 text-xs font-bold text-[#0D4C8F] transition-colors hover:text-mmsc-orange dark:text-white">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6" stroke="currentColor" stroke-width="2"/></svg>
                            myMMSC Portal
                        </a>

                        <a href="{{ route('apply.now') }}" class="flex items-center gap-1.5 text-xs font-bold text-[#0D4C8F] transition-colors hover:text-mmsc-orange dark:text-white">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke="currentColor" stroke-width="2"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="2"/></svg>
                            Apply Now
                        </a>
                    </div>

                    <button @click="dark = !dark" aria-label="Toggle dark mode" class="text-slate-600 hover:text-mmsc-blue dark:text-slate-300">
                        <svg x-show="!dark" width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M21 12.8A9 9 0 1111.2 3 7 7 0 0021 12.8z" fill="currentColor"/></svg>
                        <svg x-show="dark" x-cloak width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M12 4V2M12 22v-2M4 12H2M22 12h-2M5 5L3.6 3.6M20.4 20.4L19 19M5 19l-1.4 1.4M20.4 3.6L19 5M12 7a5 5 0 100 10 5 5 0 000-10z" fill="currentColor"/></svg>
                    </button>

                      <button aria-label="Search" class="text-slate-600 hover:text-mmsc-blue dark:text-slate-300">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="M21 21l-4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    </button>
                </div>

                {{-- Mobile-only controls: dark toggle stays reachable next to the
                     hamburger even before the drawer opens. --}}
                <div class="flex items-center gap-2 lg:hidden">
                    <button @click="dark = !dark" aria-label="Toggle dark mode" class="flex h-9 w-9 items-center justify-center text-slate-600 dark:text-slate-300">
                        <svg x-show="!dark" width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M21 12.8A9 9 0 1111.2 3 7 7 0 0021 12.8z" fill="currentColor"/></svg>
                        <svg x-show="dark" x-cloak width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M12 4V2M12 22v-2M4 12H2M22 12h-2M5 5L3.6 3.6M20.4 20.4L19 19M5 19l-1.4 1.4M20.4 3.6L19 5M12 7a5 5 0 100 10 5 5 0 000-10z" fill="currentColor"/></svg>
                    </button>
                    <button @click="mobileNavOpen = !mobileNavOpen" :aria-expanded="mobileNavOpen.toString()" aria-label="Toggle menu" class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 text-slate-700 dark:text-white">
                        <svg x-show="!mobileNavOpen" width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        <svg x-show="mobileNavOpen" x-cloak width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    </button>
                </div>
            </div>

            {{-- MOBILE NAV DRAWER
                 Everything that lives in the desktop header + secondary blue
                 bar (nav links, portal, apply, academics/admission/etc.) also
                 needs to exist somewhere on mobile — this is that somewhere. --}}
            <div x-show="mobileNavOpen" x-cloak x-collapse @click.outside="mobileNavOpen = false" class="lg:hidden">
                <nav class="mt-3 flex flex-col gap-1 border-t border-slate-200 pt-3 dark:border-slate-700">
                    @foreach ($mainNavLinks as $link)
                        <a href="{{ $link['href'] }}" @click="mobileNavOpen = false" class="rounded-md px-2 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-white/5">{{ $link['label'] }}</a>
                    @endforeach
                    <div class="my-1 border-t border-slate-200 dark:border-slate-700"></div>
                    @foreach ($secondaryNavLinks as $link)
                        <a href="{{ $link['href'] }}" @click="mobileNavOpen = false" class="rounded-md px-2 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-white/5">{{ $link['label'] }}</a>
                    @endforeach
                    <div class="mt-2 flex flex-col gap-2.5 border-t border-slate-200 pt-3 dark:border-slate-700">
                        <a href="{{ route('portal.login') }}" class="flex items-center gap-2 rounded-md bg-slate-100 px-3 py-2.5 text-sm font-bold text-[#0D4C8F] dark:bg-white/5 dark:text-white">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6" stroke="currentColor" stroke-width="2"/></svg>
                            myMMSC Portal
                        </a>
                        <a href="{{ route('apply.now') }}" class="flex items-center justify-center gap-1.5 rounded-md bg-mmsc-orange px-3 py-2.5 text-sm font-bold text-white">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke="currentColor" stroke-width="2"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="2"/></svg>
                            Apply Now
                        </a>
                    </div>
                </nav>
            </div>
        </header>

        {{-- SECONDARY BLUE NAVIGATION BAR (desktop only — mirrored in the mobile drawer above) --}}
        <nav class="hidden bg-[#0D4C8F] px-8 py-2.5 lg:block">
            <div class="mx-auto flex max-w-7xl items-center justify-between text-sm font-semibold text-white">
                <a href="#" class="flex items-center text-white hover:text-amber-300">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
                @foreach ($secondaryNavLinks as $link)
                    <a href="{{ $link['href'] }}" class="hover:text-amber-300">{{ $link['label'] }}</a>
                @endforeach
            </div>
        </nav>

        {{-- MAIN HERO BANNER --}}
        <section class="relative min-h-[420px] overflow-hidden sm:min-h-[480px] lg:min-h-[520px]">
            @foreach (['hero-photo.jpg', 'img6-ms0h608q-ummb.jpg', 'img8-ms0j5mv7-iyk9.jpg'] as $slide)
                <div class="absolute inset-0 transition-opacity duration-1000" x-show="heroSlide === {{ $loop->index }}" x-transition.opacity>
                    <x-image-slot label="Students at school event" :src="$slide" class="h-full w-full object-cover" />
                </div>
            @endforeach

            <!-- Blue gradient overlay for legibility -->
            <div class="absolute inset-0 bg-gradient-to-r from-[#0A2540]/75 via-[#0D4C8F]/40 to-transparent"></div>
            <!-- Bottom fade blending into the panel below -->
            <div class="absolute inset-x-0 bottom-0 h-32 bg-gradient-to-b from-transparent to-[#0D6FA5] sm:h-40"></div>

            <div class="relative mx-auto flex h-full max-w-7xl flex-col justify-center px-6 py-16 text-white sm:px-12 sm:py-20">
                <h1 class="max-w-2xl font-serif text-2xl font-extrabold leading-tight drop-shadow-md xs:text-3xl sm:text-5xl">
                    Building Future Leaders with Faith and Excellence
                </h1>
                <p class="mt-4 max-w-xl text-sm text-slate-100 drop-shadow sm:text-lg">
                    Empowering young minds through holistic Christian education.
                </p>

                <!-- Hero Navigation Controls -->
                <div class="mt-10 flex items-center gap-3 text-sm font-regular text-white/80 sm:mt-16 lg:mt-24">
                    <button @click="heroSlide = (heroSlide - 1 + 3) % 3" aria-label="Previous slide" class="hover:text-white">←</button>
                    <template x-for="i in [0, 1, 2]" :key="i">
                        <span :class="heroSlide === i ? 'text-white underline' : 'text-white/60'">
                            <span x-text="i + 1"></span>
                        </span>
                    </template>
                    <button @click="heroSlide = (heroSlide + 1) % 3" aria-label="Next slide" class="hover:text-white">→</button>
                </div>
            </div>
        </section>

        {{-- SPLIT ANNOUNCEMENT & ENROLLMENT SECTION --}}
        <section class="grid grid-cols-1 lg:grid-cols-12">
            <!-- Left Side: Enrollment Callout -->
            <div class="bg-[#0D6FA5] p-8 text-white lg:col-span-7 sm:p-12 lg:p-16">
                <div class="max-w-lg">
                    <h2 class="font-serif text-xl font-semibold sm:text-2xl">
                        The Enrollment is Now Open for SY 2026–2027
                    </h2>
                    <p class="mt-4 text-sm text-sky-100 sm:text-base">
                        Empowering young minds through holistic education and strong Christian values.
                    </p>
                    <a href="{{ route('apply.now') }}" class="mt-8 inline-block rounded-md bg-[#F29C35] px-8 py-3.5 text-sm font-bold uppercase tracking-wider text-white shadow-md transition-all hover:bg-amber-600">
                        Apply Now
                    </a>
                </div>
            </div>

            <!-- Right Side: Announcement Card Overlap -->
            <div class="relative z-10 bg-[#0D6FA5] p-6 lg:col-span-5 lg:p-8"
                 x-data="{ notices: @js($announcements) }">
                <div class="rounded-xl bg-white p-6 shadow-2xl lg:-ml-16 lg:-mt-32 dark:bg-[#123A63]">
                    <template x-if="notices.length">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-widest text-[#F29C35]"
                                 x-text="notices[announcementSlide % notices.length].category_label">
                            </div>

                            <h3 class="mt-3 font-serif text-xl font-bold text-[#0D4C8F] dark:text-white sm:text-2xl"
                                x-text="notices[announcementSlide % notices.length].headline">
                            </h3>

                            <p class="mt-3 text-xs leading-relaxed text-slate-600 dark:text-slate-300 sm:text-sm"
                               x-text="notices[announcementSlide % notices.length].excerpt">
                            </p>

                            <a href="#key-dates" class="mt-4 inline-block text-xs font-bold text-slate-500 hover:text-mmsc-blue dark:text-slate-400">
                                View Details →
                            </a>

                            {{-- The carousel used to always show five positions
                                 regardless of how much real content existed. It
                                 now has exactly as many stops as there are
                                 published notices, and hides itself entirely
                                 rather than cycling through nothing when there
                                 is only one. --}}
                            <div x-show="notices.length > 1" class="mt-6 flex items-center gap-3 text-xs font-bold text-slate-400">
                                <button @click="announcementSlide = (announcementSlide - 1 + notices.length) % notices.length" class="hover:text-slate-700 dark:hover:text-white">←</button>
                                <template x-for="(n, i) in notices" :key="i">
                                    <span :class="(announcementSlide % notices.length) === i ? 'text-[#0D4C8F] font-bold dark:text-white' : 'text-slate-400'">
                                        <span x-text="i + 1"></span>
                                    </span>
                                </template>
                                <button @click="announcementSlide = (announcementSlide + 1) % notices.length" class="hover:text-slate-700 dark:hover:text-white">→</button>
                            </div>
                        </div>
                    </template>

                    {{-- An empty list is a real and common answer — the school
                         has not published a notice yet — and saying so beats an
                         invented headline that never changes. --}}
                    <template x-if="!notices.length">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-widest text-[#F29C35]">ANNOUNCEMENT</div>
                            <h3 class="mt-3 font-serif text-xl font-bold text-[#0D4C8F] dark:text-white sm:text-2xl">
                                Enrollment for S.Y. {{ config('mmsc.academic_year') }} is open
                            </h3>
                            <p class="mt-3 text-xs leading-relaxed text-slate-600 dark:text-slate-300 sm:text-sm">
                                Check back here for the latest news from the school. Ready to apply now? Click Apply Now to get started.
                            </p>
                        </div>
                    </template>
                </div>
            </div>
        </section>

        {{-- ABOUT / WELCOME --}}
        <section id="about" class="bg-white px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0A2540] transition-colors">
            <div class="mx-auto grid max-w-6xl grid-cols-1 items-center gap-10 md:grid-cols-2 md:gap-16">
                <div class="flex flex-col gap-5">
                    <div class="text-[13px] font-bold uppercase tracking-[.1em] text-mmsc-orange-deep">Welcome to MMSC</div>
                    <h2 class="font-serif text-2xl font-extrabold leading-tight text-mmsc-blue dark:text-white sm:text-[34px]">A Great Education Begins With the Right Community</h2>
                    <p class="max-w-md text-base leading-relaxed text-[#5b6675] dark:text-slate-300">At MMSC, education is more than just academic achievement — it is about nurturing curiosity, character, and lifelong confidence. We understand that finding a school that aligns with your family's values and your child's aspirations requires careful thought.</p>
                    <p class="max-w-md text-base leading-relaxed text-[#5b6675] dark:text-slate-300">Our holistic curriculum and supportive community are designed to give learners every advantage in an ever-changing world. Whether you are seeking a strong foundation for an early learner or a new academic path, we invite you to discover how an MMSC education prepares students to lead and succeed.</p>
                </div>
                <div class="relative">
                    <div class="absolute -bottom-5 -right-5 h-full w-full rounded-[18px] bg-slate-200 dark:bg-white/10"></div>
                    <x-image-slot label="Students at a school event" src="img6-ms0h608q-ummb.jpg" class="relative h-[260px] w-full rounded-[18px] sm:h-[320px]" />
                </div>
            </div>
        </section>

        {{-- PROGRAMS CAROUSEL --}}
        <section id="programs" class="bg-[#F4F6F7] px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0d2f52] transition-colors" x-data="{ programSlide: 0, programCount: {{ count($programs) }} }">
            <div class="mx-auto max-w-6xl">
                <div class="mx-auto mb-12 flex max-w-xl flex-col items-center gap-3 text-center">
                    <div class="text-[13px] font-bold uppercase tracking-[.1em] text-mmsc-orange-deep">Academics — Programs Offered</div>
                    <h2 class="font-serif text-2xl font-extrabold leading-tight text-mmsc-blue dark:text-white sm:text-[32px]">Explore Learning at My Messiah School of Cavite</h2>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-5">
                    @foreach ($programs as $i => $p)
                        <div x-show="programSlide === {{ $i }}" x-transition.opacity class="relative overflow-hidden rounded-[10px] sm:col-span-3">
                            <x-image-slot :label="$p['title'].' photo'" src="hero-photo.jpg" class="h-[220px] w-full sm:h-[260px] lg:h-[320px]" />
                            <div class="absolute bottom-0 left-0 bg-[#0D4C8F]/90 px-6 py-3 font-serif text-base font-bold text-white sm:text-lg">{{ $p['title'] }}</div>
                        </div>
                        <div x-show="programSlide === {{ $i }}" x-transition.opacity class="hidden overflow-hidden rounded-[10px] sm:col-span-2 sm:block">
                            <x-image-slot :label="$p['title'].' students'" src="img8-ms0j5mv7-iyk9.jpg" class="h-[260px] w-full lg:h-[320px]" />
                        </div>
                    @endforeach
                </div>

                <div class="mt-6 flex items-center gap-4">
                    <button @click="programSlide = (programSlide - 1 + programCount) % programCount" aria-label="Previous program" class="flex h-9 w-9 flex-none items-center justify-center rounded-full border border-[#c7d4e3] text-mmsc-blue hover:bg-white dark:border-white/20 dark:text-white">←</button>
                    <button @click="programSlide = (programSlide + 1) % programCount" aria-label="Next program" class="flex h-9 w-9 flex-none items-center justify-center rounded-full border-[1.5px] border-mmsc-blue bg-mmsc-blue text-white">→</button>
                    <div class="relative h-[3px] flex-1 overflow-hidden rounded-full bg-[#dde3ea] dark:bg-white/10">
                        <div class="absolute inset-y-0 left-0 rounded-full bg-mmsc-blue transition-all duration-300" :style="`width: ${100 / programCount}%; transform: translateX(${programSlide * 100}%)`"></div>
                    </div>
                </div>
            </div>
        </section>

        {{-- SCHOLARSHIP & FINANCIAL ASSISTANCE --}}
        <section id="scholarships" class="bg-white px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0A2540] transition-colors">
            <div class="mx-auto max-w-6xl">
                <div class="inline-block border-b-2 border-mmsc-orange-deep pb-1 text-[13px] font-bold uppercase tracking-[.1em] text-mmsc-orange-deep">Scholarship &amp; Financial Assistance</div>
                <h2 class="mt-3 max-w-2xl font-serif text-2xl font-extrabold leading-tight text-mmsc-blue dark:text-white sm:text-[30px]">Our scholarships recognise and support students who strive for excellence in all they do.</h2>
                <p class="mt-4 max-w-3xl text-sm leading-relaxed text-[#697585] dark:text-slate-300">At MMSC, we are committed to making quality private education accessible through Philippine government subsidy programs managed by the Private Education Assistance Committee (PEAC) under the E-GASTPE framework:</p>

                <div class="mt-12 flex flex-col gap-12 sm:gap-16">
                    @foreach ($scholarships as $s)
                        <div class="grid grid-cols-1 items-center gap-6 md:grid-cols-2 md:gap-8">
                            @if ($s['imageFirst'])
                                <x-image-slot :label="$s['label'].' flyer'" src="img8-ms0j5mv7-iyk9.jpg" class="h-[180px] w-full rounded-lg shadow-lg sm:h-[220px] md:order-1" />
                                <div class="md:order-2">
                                    <div class="flex flex-wrap items-baseline gap-x-6 gap-y-1">
                                        <div class="font-serif text-xl font-extrabold text-mmsc-blue dark:text-white sm:text-2xl">{{ $s['label'] }}</div>
                                        <div class="text-sm text-[#697585] dark:text-slate-400">{{ $s['grade'] }}<br>{{ $s['range'] }}</div>
                                    </div>
                                    <p class="mt-4 text-sm leading-relaxed text-[#697585] dark:text-slate-300">{{ $s['desc'] }}</p>
                                    <a href="#admission" class="mt-4 inline-block text-sm font-bold text-mmsc-blue dark:text-mmsc-sky">Read More →</a>
                                </div>
                            @else
                                <div class="md:order-1">
                                    <div class="flex flex-wrap items-baseline gap-x-6 gap-y-1">
                                        <div class="font-serif text-xl font-extrabold text-mmsc-blue dark:text-white sm:text-2xl">{{ $s['label'] }}</div>
                                        <div class="text-sm text-[#697585] dark:text-slate-400">{{ $s['grade'] }}<br>{{ $s['range'] }}</div>
                                    </div>
                                    <p class="mt-4 text-sm leading-relaxed text-[#697585] dark:text-slate-300">{{ $s['desc'] }}</p>
                                    <a href="#admission" class="mt-4 inline-block text-sm font-bold text-mmsc-blue dark:text-mmsc-sky">Read More →</a>
                                </div>
                                <x-image-slot :label="$s['label'].' flyer'" src="img8-ms0j5mv7-iyk9.jpg" class="h-[180px] w-full rounded-lg shadow-lg sm:h-[220px] md:order-2" />
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ADMISSION PROCESS + KEY DATES --}}
        <section id="admission" class="bg-gradient-to-b from-sky-50 to-blue-100 px-4 py-14 sm:px-6 sm:py-[90px] dark:from-[#0d2f52] dark:to-[#0a2540] transition-colors">
            <div class="mx-auto max-w-6xl">
                <div class="text-[13px] font-bold uppercase tracking-[.1em] text-mmsc-orange-deep">Admission Process</div>
                <h2 class="mt-3 font-serif text-2xl font-extrabold leading-tight text-mmsc-blue dark:text-white sm:text-[30px]">Detail About How To Apply</h2>

                <div class="mt-10 grid grid-cols-1 gap-8 md:grid-cols-2 md:gap-12" x-data="{ openAdmissionStep: null }">
                    <div class="relative order-2 md:order-1">
                        <div class="absolute -bottom-5 -right-5 h-full w-full rounded-[18px] bg-slate-200/70 dark:bg-white/10"></div>
                        <x-image-slot label="Admission process flyer" src="img8-ms0j5mv7-iyk9.jpg" class="relative h-[280px] w-full rounded-[18px] sm:h-[360px] md:h-[420px]" />
                    </div>

                    <div class="order-1 md:order-2">
                        <p class="mb-6 text-sm leading-relaxed text-[#697585] dark:text-slate-300">Embarking on the admissions process is the first step towards becoming a part of a community where every student is recognized and celebrated for their unique qualities and potential.</p>
                        <div class="flex flex-col">
                            @foreach ($admissionSteps as $i => $s)
                                <div class="{{ $i > 0 ? 'border-t border-[#c7d4e3]/60 dark:border-white/10' : '' }}">
                                    <button @click="openAdmissionStep = openAdmissionStep === {{ $i }} ? null : {{ $i }}" class="flex w-full items-center justify-between gap-4 py-4 text-left">
                                        <div class="flex items-baseline gap-3 sm:gap-4">
                                            <span class="text-sm font-bold text-mmsc-blue dark:text-mmsc-sky">{{ $s['n'] }}</span>
                                            <span class="text-sm font-semibold text-[#0D2C51] dark:text-slate-100 sm:text-[15px]">{{ $s['title'] }}</span>
                                        </div>
                                        <span class="flex-none text-lg font-bold text-mmsc-blue dark:text-white" x-text="openAdmissionStep === {{ $i }} ? '−' : '+'"></span>
                                    </button>
                                    <div x-show="openAdmissionStep === {{ $i }}" x-collapse class="pb-5 pl-8 text-[13.5px] leading-relaxed text-[#5b6675] dark:text-slate-400 sm:pl-9">{{ $s['desc'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div id="key-dates" class="mt-16 scroll-mt-24">
                    <div class="text-[13px] font-bold uppercase tracking-[.1em] text-mmsc-orange-deep">Key Dates and Deadlines</div>
                    <h2 class="mt-3 font-serif text-xl font-extrabold leading-tight text-mmsc-blue dark:text-white sm:text-[28px]">Important milestones for the upcoming school year (SY 2026–2027).</h2>
                    <p class="mt-4 max-w-3xl text-sm leading-relaxed text-[#697585] dark:text-slate-300">Our admission timeline ensures applicants stay on track. Applications open at the start of the enrollment season, with deadlines clearly announced for submissions, document requirements, and assessments. Admission results are released promptly, followed by a confirmation period for accepted students. Orientation activities then prepare new enrollees before classes officially begin.</p>

                    <div class="mt-8 overflow-hidden rounded-xl border border-[#dde3ea] bg-white shadow-sm dark:border-white/10 dark:bg-white/5">
                        @if ($keyDates->isNotEmpty())
                            {{-- Header row is desktop-only; on mobile each date renders
                                 as a labeled stacked card instead of a 3-col grid
                                 that would otherwise crush the description column. --}}
                            <div class="hidden grid-cols-3 gap-4 border-b border-[#eef1f4] bg-[#F4F6F7] px-6 py-3 text-xs font-bold uppercase tracking-wide text-[#697585] sm:grid dark:border-white/10 dark:bg-white/5 dark:text-slate-400">
                                <div>Event</div>
                                <div>Date</div>
                                <div>Description</div>
                            </div>
                            @foreach ($keyDates as $i => $d)
                                <div class="flex flex-col gap-1.5 px-6 py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:py-4 {{ $i > 0 ? 'border-t border-[#eef1f4] dark:border-white/10' : '' }}">
                                    <div class="text-sm font-bold text-mmsc-blue dark:text-mmsc-sky">{{ $d['event'] }}</div>
                                    <div class="text-sm text-[#697585] dark:text-slate-400">{{ $d['date'] }}</div>
                                    <div class="text-sm text-[#697585] dark:text-slate-400">{{ $d['desc'] }}</div>
                                </div>
                            @endforeach
                        @else
                            {{-- The Registrar has not yet linked an announcement to a
                                 calendar date. An empty list is a real and common
                                 answer this early in a school year, and saying so
                                 beats five invented milestones. --}}
                            <div class="px-6 py-8 text-center text-sm text-[#697585] dark:text-slate-400">
                                Key dates for this school year have not been published yet — check back soon.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- FAQ --}}
        <section id="faq" class="bg-[#ECF4F6] px-4 py-14 sm:px-6 sm:py-[90px] dark:bg-[#08213d] transition-colors">
            <div class="mx-auto max-w-3xl">
                <div class="mb-10">
                    <div class="text-center text-[13px] font-bold tracking-[.35em] text-mmsc-orange-deep">FAQS</div>
                    <h2 class="mt-3.5 text-center font-serif text-2xl font-black text-mmsc-blue dark:text-white sm:text-[32px]">Frequently Asked Questions</h2>
                </div>
                <div class="flex flex-col">
                    @foreach ($faqs as $i => $f)
                        <div class="{{ $i > 0 ? 'border-t border-[#dde3ea] dark:border-white/10' : '' }}">
                            <button @click="openFaq = openFaq === {{ $i }} ? null : {{ $i }}" class="flex w-full items-center justify-between gap-4 py-5 text-left">
                                <div class="text-sm font-semibold text-[#0D2530] dark:text-slate-200 sm:text-[15px]">{{ $f['q'] }}</div>
                                <span class="flex-none text-lg font-bold text-mmsc-blue dark:text-white" x-text="openFaq === {{ $i }} ? '−' : '+'"></span>
                            </button>
                            <div x-show="openFaq === {{ $i }}" x-collapse class="pb-6 text-sm leading-relaxed text-[#697585] dark:text-slate-400">{{ $f['a'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- READY TO APPLY CTA --}}
        <section class="bg-[#ECF4F6] px-4 pb-14 sm:px-6 sm:pb-[90px] dark:bg-[#08213d] transition-colors">
            <div class="mx-auto max-w-6xl">
                <div class="flex flex-col items-start justify-between gap-6 rounded-2xl bg-gradient-to-r from-[#0D4C8F] to-[#0D6FA5] px-6 py-8 shadow-lg sm:flex-row sm:items-center sm:px-12 sm:py-10">
                    <div>
                        <h3 class="font-serif text-xl font-extrabold text-white sm:text-3xl">Ready to apply?</h3>
                        <p class="mt-2 max-w-md text-sm text-sky-100">Our admissions team is here to support you every step of the way. We look forward to welcoming your family to our community.</p>
                    </div>
                    <a href="{{ route('apply.now') }}" class="w-full flex-none rounded-md bg-mmsc-orange px-8 py-3.5 text-center text-sm font-bold uppercase tracking-wider text-white shadow-md transition-colors hover:bg-amber-600 sm:w-auto">Apply Now</a>
                </div>
            </div>
        </section>

        {{-- MMSC LIFE / CAMPUS EXPERIENCE --}}
        <section id="gallery" class="bg-white px-4 py-14 sm:px-6 sm:py-[90px] dark:bg-[#0A2540] transition-colors">
            <div class="mx-auto max-w-6xl">
                <div class="text-[13px] font-bold uppercase tracking-[.1em] text-mmsc-orange-deep">MMSC Life</div>
                <h2 class="mt-3 font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[30px]">The Campus Experience</h2>
                <p class="mt-4 max-w-3xl text-sm leading-relaxed text-[#697585] dark:text-slate-300">A guided tour designed for prospective students and their families. Come see our facilities, meet our community, and get a feel for everyday life at MMSC.</p>

                <div class="mt-10 grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($campusExperience as $c)
                        <div class="flex flex-col gap-4">
                            <x-image-slot :label="$c['title'].' photo'" src="img6-ms0h608q-ummb.jpg" class="h-[190px] w-full rounded-lg" />
                            <div class="font-serif text-lg font-bold text-mmsc-blue dark:text-white">{{ $c['title'] }}</div>
                            <div class="text-sm leading-relaxed text-[#5b6675] dark:text-slate-400">{{ $c['desc'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ACHIEVEMENTS --}}
        <section id="achievements" class="bg-[#0d2f52] px-4 py-14 sm:px-6 sm:py-24">
            <div class="mx-auto max-w-6xl">
                <div class="mx-auto mb-12 flex max-w-xl flex-col items-center gap-3 text-center">
                    <div class="text-[13px] font-bold uppercase tracking-[.1em] text-mmsc-orange">Recognition</div>
                    <h2 class="font-serif text-2xl font-extrabold leading-tight text-white sm:text-[32px]">School Achievements</h2>
                    <p class="text-sm leading-relaxed text-[#9fb2c7] sm:text-[15px]">Milestones our students, teachers, and community have earned together.</p>
                </div>
                <div class="grid grid-cols-1 gap-5 xs:grid-cols-2 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($achievements as $ac)
                        <div class="flex flex-col gap-3 rounded-xl border border-white/10 bg-white/[.06] px-4.5 py-5.5">
                            <div class="flex h-10 w-10 flex-none items-center justify-center rounded-[10px] bg-mmsc-orange text-white">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="{{ $ac['icon'] }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </div>
                            <div class="text-[14.5px] font-bold text-white">{{ $ac['title'] }}</div>
                            <div class="text-[12.5px] leading-relaxed text-[#9fb2c7]">{{ $ac['desc'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- FOOTER --}}
        <footer id="news" class="bg-mmsc-blue-deep px-6 pb-8 pt-16 text-[#c7d4e3]">
            <div class="mx-auto grid max-w-6xl grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div class="flex flex-col gap-3.5">
                    <div class="flex items-center gap-2.5">
                        <x-mmsc-logo class="w-13 h-12" />
                        <div class="flex flex-col gap-1.5">
                            <div class="font-serif text-[15px] font-bold uppercase text-white">My Messiah School of Cavite, Inc.</div>
                            <div class="flex flex-col gap-0.5 text-sm">
                                <div>mmsc@gmail.com</div>
                                <div>NHA Compound, Brgy. Poblacion 4117</div>
                                <div>General Mariano Alvarez, Philippines<br><span class="text-[#BFCDDE]">0946 226 9257</span></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex flex-col gap-2.5">
                    <div class="mb-1.5 text-sm font-bold text-white">For New Applicants</div>
                    <a href="{{ route('apply.now') }}" class="text-sm text-[#93a5ba]">Apply for Admission</a>
                    <a href="#admission" class="text-sm text-[#93a5ba]">Admission Requirements</a>
                    <a href="#admission" class="text-sm text-[#93a5ba]">Tuition &amp; Fees</a>
                </div>
                <div class="flex flex-col gap-2.5">
                    <div class="mb-1.5 text-sm font-bold text-white">About</div>
                    <a href="#about" class="text-sm text-[#93a5ba]">Our Story</a>
                    <a href="#about" class="text-sm text-[#93a5ba]">Mission &amp; Vision</a>
                    <a href="#programs" class="text-sm text-[#93a5ba]">Faculty &amp; Staff</a>
                </div>
                <div class="flex flex-col gap-2.5">
                    <div class="mb-1.5 text-sm font-bold text-white">For Students &amp; Staff</div>
                    <a href="{{ route('portal.login') }}" class="text-sm text-[#93a5ba]">myMMSC Portal</a>
                    <a href="#programs" class="text-sm text-[#93a5ba]">Academic Calendar</a>
                    <a href="#about" class="text-sm text-[#93a5ba]">Staff Resources</a>
                </div>
            </div>
            <div class="mx-auto mt-10 flex max-w-6xl flex-wrap items-center justify-between gap-4 border-t border-[#155189] pt-6">
                <div class="text-[13px] text-[#6f849c]">© 2026 My Messiah School of Cavite. All rights reserved.</div>
                <div class="flex items-center gap-3.5">
                    <a href="#" aria-label="Facebook" class="text-[#93a5ba]"><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M13.5 21v-8h2.7l.4-3.2h-3.1V7.7c0-.9.3-1.6 1.6-1.6h1.7V3.2C16.5 3.1 15.4 3 14.2 3c-2.6 0-4.4 1.6-4.4 4.5v2.3H7v3.2h2.8V21h3.7z" fill="currentColor" /></svg></a>
                    <a href="#" aria-label="Instagram" class="text-[#93a5ba]"><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><rect x="3" y="3" width="18" height="18" rx="5" stroke="currentColor" stroke-width="1.6" /><circle cx="12" cy="12" r="4.2" stroke="currentColor" stroke-width="1.6" /><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor" /></svg></a>
                    <a href="#" aria-label="YouTube" class="text-[#93a5ba]"><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><rect x="2.5" y="6" width="19" height="12" rx="3.5" stroke="currentColor" stroke-width="1.6" /><path d="M10.5 9.8v4.4l3.8-2.2z" fill="currentColor" /></svg></a>
                </div>
            </div>
        </footer>
    </div>
</x-layout>