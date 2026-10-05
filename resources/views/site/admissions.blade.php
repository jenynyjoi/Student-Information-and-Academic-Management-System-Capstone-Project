@php
    $steps = config('mmsc_site.admission_steps');
    $programs = config('mmsc_site.programs');
    $requirements = config('mmsc_site.requirements');
    $faqs = config('mmsc_site.faqs');
    $c = config('mmsc_site.contact');
    $sy = config('mmsc.academic_year');
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($c['map_query']);
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mmsc-orange';
@endphp
<x-site-page title="Admission Process — My Messiah School of Cavite" heading="Admission Process" eyebrow="Admission" current="admissions" description="How to apply to My Messiah School of Cavite: the six-step online admission process, requirements, key dates, and where to submit documents." :crumbs="[['Admission Process']]">
        {{-- DETAIL ABOUT HOW TO APPLY --}}
        <section aria-labelledby="how-title" class="bg-white px-4 py-14 sm:px-6 sm:py-20 dark:bg-[#0A2540]">
            <div class="mx-auto grid max-w-6xl grid-cols-1 gap-10 lg:grid-cols-2 lg:gap-16">
                <div>
                    <p class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">SY {{ $sy }}</p>
                    <h2 id="how-title" class="mt-3 font-serif text-2xl font-extrabold leading-tight text-mmsc-blue dark:text-white sm:text-[32px]">Detail About How To Apply</h2>
                    <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>
                    <p class="mt-5 text-base leading-relaxed text-[#5b6675] dark:text-slate-300">Embarking on the admissions process is the first step towards becoming part of a community where every student is recognized and celebrated for their unique qualities and potential.</p>
                    <p class="mt-4 text-base leading-relaxed text-[#5b6675] dark:text-slate-300">Applying takes place online, followed by a short visit to the Registrar's Office to verify your documents. The six steps below walk you through the whole process.</p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ route('apply.now') }}" class="bg-mmsc-orange px-8 py-3.5 text-sm font-bold uppercase tracking-wider text-white shadow-md transition-colors hover:bg-amber-600 {{ $focus }}">Apply Now</a>
                        <a href="{{ route('site.contact') }}" class="border border-mmsc-blue px-8 py-3.5 text-sm font-bold uppercase tracking-wider text-mmsc-blue transition-colors hover:bg-mmsc-blue hover:text-white dark:border-white/60 dark:text-white dark:hover:bg-white dark:hover:text-[#0D4C8F] {{ $focus }}">Ask a Question</a>
                    </div>
                </div>

                <div>
                    <h3 class="sr-only">Levels offered</h3>
                    <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ($programs as $p)
                            <li class="border-l-4 border-mmsc-orange bg-[#F4F6F7] p-5 dark:bg-white/5">
                                <div class="font-serif text-lg font-bold text-mmsc-blue dark:text-white">{{ $p['title'] }}</div>
                                <div class="mt-0.5 text-xs font-semibold uppercase tracking-wide text-mmsc-orange-deep">{{ $p['ages'] }}</div>
                                <p class="mt-2 text-sm leading-relaxed text-[#5b6675] dark:text-slate-300">{{ $p['desc'] }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        {{-- THE APPLICATION PROCESS --}}
        <section aria-labelledby="process-title" class="bg-[#F4F6F7] px-4 py-14 sm:px-6 sm:py-20 dark:bg-[#0d2f52]">
            <div class="mx-auto max-w-6xl">
                <p class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">Step by step</p>
                <h2 id="process-title" class="mt-3 font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[30px]">The Application Process</h2>
                <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>

                <ol class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($steps as $s)
                        <li class="flex gap-4 border-t-4 border-mmsc-orange bg-white p-6 shadow-md dark:bg-[#123A63]">
                            <span aria-hidden="true" class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-mmsc-blue font-serif text-lg font-bold text-white">{{ $s['n'] }}</span>
                            <div>
                                <h3 class="font-serif text-lg font-bold text-mmsc-blue dark:text-white"><span class="sr-only">Step {{ (int) $s['n'] }}: </span>{{ $s['title'] }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-[#5b6675] dark:text-slate-300">{{ $s['desc'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- THINGS TO KNOW FIRST --}}
        <section aria-labelledby="know-title" class="bg-white px-4 py-14 sm:px-6 sm:py-20 dark:bg-[#0A2540]">
            <div class="mx-auto grid max-w-6xl grid-cols-1 gap-10 lg:grid-cols-5 lg:gap-14">
                <div class="lg:col-span-3">
                    <h2 id="know-title" class="font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[30px]">Things To Know First</h2>
                    <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>
                    <p class="mt-5 text-base leading-relaxed text-[#5b6675] dark:text-slate-300">Prepare these before you begin so you can finish your application in one sitting:</p>
                    <ul class="mt-5 space-y-3">
                        @foreach ($requirements as $r)
                            <li class="flex items-start gap-3 text-sm leading-relaxed text-[#1c2530] dark:text-slate-200">
                                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" class="mt-0.5 flex-none text-mmsc-orange"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="M7.5 12.5l3 3 6-6.5" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <span>{{ $r }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <aside aria-labelledby="where-title" class="bg-gradient-to-br from-[#0D4C8F] to-[#0D6FA5] p-8 text-white shadow-lg lg:col-span-2">
                    <h2 id="where-title" class="font-serif text-xl font-bold">Where to submit documents</h2>
                    <p class="mt-3 text-sm leading-relaxed text-sky-100">Bring your original documents and printed E-Application Form to the MMSC Registrar's Office for verification.</p>
                    <address class="mt-5 text-sm not-italic leading-relaxed">
                        <strong class="block text-white">My Messiah School of Cavite, Inc.</strong>
                        @foreach ($c['address'] as $line)<span class="block">{{ $line }}</span>@endforeach
                    </address>
                    @if ($c['hours'])
                        <p class="mt-3 text-sm"><span class="font-semibold">Office hours:</span> {{ $c['hours'] }}</p>
                    @endif
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="mt-6 inline-block border border-white/70 px-5 py-2.5 text-sm font-bold transition-colors hover:bg-white hover:text-[#0D4C8F] {{ $focus }}">Get directions<span class="sr-only"> (opens in a new tab)</span></a>
                </aside>
            </div>
        </section>

        {{-- WHEN TO APPLY (live from the Announcement table, same $keyDates as the landing page) --}}
        <section id="key-dates" aria-labelledby="when-title" class="scroll-mt-24 bg-[#F4F6F7] px-4 py-14 sm:px-6 sm:py-20 dark:bg-[#0d2f52]">
            <div class="mx-auto max-w-6xl">
                <p class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">Key dates and deadlines</p>
                <h2 id="when-title" class="mt-3 font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[30px]">When To Apply?</h2>
                <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>

                <div class="mt-8 overflow-x-auto border-t-4 border-mmsc-orange bg-white shadow-md dark:bg-white/5">
                    @if ($keyDates->isNotEmpty())
                        <table class="w-full min-w-[34rem] text-left text-sm">
                            <caption class="sr-only">Important dates for the {{ $sy }} school year</caption>
                            <thead class="bg-[#F4F6F7] text-xs font-bold uppercase tracking-wide text-[#697585] dark:bg-white/5 dark:text-slate-400">
                                <tr><th scope="col" class="px-6 py-3">Event</th><th scope="col" class="px-6 py-3">Date</th><th scope="col" class="px-6 py-3">Description</th></tr>
                            </thead>
                            <tbody class="divide-y divide-[#eef1f4] dark:divide-white/10">
                                @foreach ($keyDates as $d)
                                    <tr>
                                        <th scope="row" class="px-6 py-4 font-bold text-mmsc-blue dark:text-mmsc-sky">{{ $d['event'] }}</th>
                                        <td class="px-6 py-4 text-[#697585] dark:text-slate-300">{{ $d['date'] }}</td>
                                        <td class="px-6 py-4 text-[#697585] dark:text-slate-300">{{ $d['desc'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="px-6 py-8 text-center text-sm text-[#697585] dark:text-slate-400">Key dates for this school year have not been published yet — check back soon.</p>
                    @endif
                </div>
                <a href="{{ route('site.calendar') }}" class="mt-5 inline-block text-sm font-bold text-mmsc-blue hover:underline dark:text-mmsc-sky {{ $focus }}">View the full calendar →</a>
            </div>
        </section>

        {{-- FAQ --}}
        <section aria-labelledby="faq-title" class="bg-white px-4 py-14 sm:px-6 sm:py-20 dark:bg-[#0A2540]" x-data="{ openFaq: null }">
            <div class="mx-auto max-w-3xl">
                <h2 id="faq-title" class="text-center font-serif text-2xl font-black text-mmsc-blue dark:text-white sm:text-[30px]">Frequently Asked Questions</h2>
                <span class="mx-auto mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>
                <div class="mt-10 flex flex-col bg-[#F4F6F7] px-6 shadow-md dark:bg-white/5">
                    @foreach ($faqs as $i => $f)
                        <div class="{{ $i > 0 ? 'border-t border-[#dde3ea] dark:border-white/10' : '' }}">
                            <h3>
                                <button type="button" @click="openFaq = openFaq === {{ $i }} ? null : {{ $i }}" :aria-expanded="(openFaq === {{ $i }}).toString()" aria-controls="adm-faq-{{ $i }}" id="adm-faq-btn-{{ $i }}"
                                        class="flex w-full items-center justify-between gap-4 py-5 text-left {{ $focus }}">
                                    <span class="text-sm font-semibold text-[#0D2530] dark:text-slate-200 sm:text-[15px]">{{ $f['q'] }}</span>
                                    <span aria-hidden="true" class="flex-none text-lg font-bold text-mmsc-blue dark:text-white" x-text="openFaq === {{ $i }} ? '−' : '+'"></span>
                                </button>
                            </h3>
                            <div id="adm-faq-{{ $i }}" role="region" aria-labelledby="adm-faq-btn-{{ $i }}" x-show="openFaq === {{ $i }}" x-collapse class="pb-6 text-sm leading-relaxed text-[#697585] dark:text-slate-400">{{ $f['a'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- READY TO APPLY --}}
        <section aria-labelledby="cta-title" class="bg-gradient-to-r from-[#0D4C8F] to-[#0D6FA5] px-4 py-12 sm:px-6 sm:py-14">
            <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-6 sm:flex-row sm:items-center">
                <div>
                    <h2 id="cta-title" class="font-serif text-2xl font-extrabold text-white sm:text-3xl">Ready to apply?</h2>
                    <p class="mt-2 max-w-md text-sm text-sky-100">Our admissions team is here to support you every step of the way.</p>
                </div>
                <a href="{{ route('apply.now') }}" class="w-full flex-none bg-mmsc-orange px-8 py-3.5 text-center text-sm font-bold uppercase tracking-wider text-white shadow-md transition-colors hover:bg-amber-600 sm:w-auto {{ $focus }}">Apply Now</a>
            </div>
        </section>
    
</x-site-page>