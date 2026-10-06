{{--
    <x-site.footer />   Quick Links band + footer. Used by the landing page and every inner page.
    Anchors point at url('/') so they work from any page.
--}}
@php
    $root = url('/');
    $c = config('mmsc_site.contact');
    $social = array_filter($c['social']);
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mmsc-orange';

    $quickLinks = [
        ['label' => 'Admission Process',      'desc' => 'Steps & requirements',   'href' => route('site.admissions')],
        ['label' => 'Apply Now',              'desc' => 'Start your application', 'href' => route('apply.now')],
        ['label' => 'Academic Calendar',      'desc' => 'Key dates & events',     'href' => route('site.calendar')],
        ['label' => 'Programs Offered',       'desc' => 'Preschool to Grade 12',  'href' => $root . '#programs'],
        ['label' => 'Scholarships',           'desc' => 'ESC Grant & SHS Voucher', 'href' => $root . '#scholarships'],
        ['label' => 'Contact Us',             'desc' => 'We are here to help',    'href' => route('site.contact')],
    ];

    $columns = [
        'Admissions' => [
            ['Admission Process', route('site.admissions')],
            ['Apply for Admission', route('apply.now')],
            ['Key Dates & Deadlines', route('site.calendar')],
            ['Scholarships', $root . '#scholarships'],
            ['Admission FAQs', $root . '#faq'],
        ],
        'School Life' => [
            ['Campus Tour', $root . '#gallery'],
            ['Events & Highlights', route('site.calendar') . '#highlights'],
            ['Athletics', $root . '#athletics'],
            ['School Achievements', $root . '#achievements'],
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
                    <li><a href="{{ $social['facebook'] }}" target="_blank" rel="noopener noreferrer" aria-label="MMSC on Facebook" class="text-[#93a5ba] hover:text-white {{ $focus }}"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M13.5 21v-8h2.7l.4-3.2h-3.1V7.7c0-.9.3-1.6 1.6-1.6h1.7V3.2C16.5 3.1 15.4 3 14.2 3c-2.6 0-4.4 1.6-4.4 4.5v2.3H7v3.2h2.8V21h3.7z" fill="currentColor"/></svg></a></li>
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