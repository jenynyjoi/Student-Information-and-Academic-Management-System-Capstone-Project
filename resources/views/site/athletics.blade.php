@php
    $teams = config('mmsc_site.athletics');
    $highlights = array_values(array_filter(config('mmsc_site.stories'), fn ($s) => $s['group'] === 'athletics'));
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mmsc-orange';
@endphp
<x-site-page title="Athletics — My Messiah School of Cavite" heading="Athletics" eyebrow="Teams & tournaments" current="athletics" image="img8-ms0j5mv7-iyk9.jpg"
             description="Basketball, volleyball, and football at My Messiah School of Cavite — from the Municipal Meet to the ECSU Meet and city tournaments."
             :crumbs="[['Athletics']]">

    {{-- TEAMS --}}
    <section aria-labelledby="teams-title" class="bg-white px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0A2540]">
        <div class="mx-auto max-w-6xl">
            <p class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">Play with purpose</p>
            <h2 id="teams-title" class="mt-3 max-w-2xl font-serif text-2xl font-extrabold leading-tight text-mmsc-blue dark:text-white sm:text-[32px]">Teams That Represent MMSC With Heart</h2>
            <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>
            <p class="mt-4 max-w-3xl text-sm leading-relaxed text-[#697585] dark:text-slate-300">Our student-athletes build teamwork, discipline, and character on the court and the field — from the Municipal Meet all the way to the ECSU Meet and city tournaments. Hover or tap a card to read more.</p>

            <ul class="mt-10 grid grid-cols-1 gap-8 sm:grid-cols-2">
                @foreach ($teams as $t)
                    <li id="{{ $t['slug'] }}" class="scroll-mt-32">
                        <article tabindex="0" class="group relative block h-[340px] overflow-hidden bg-[#0A2540] shadow-lg focus-visible:outline focus-visible:outline-4 focus-visible:outline-mmsc-orange">
                            <div class="absolute inset-0">
                                <x-image-slot :label="$t['title'] . ' photo'" :src="$t['image']" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110 motion-reduce:transition-none" />
                            </div>
                            <div class="absolute inset-0 bg-gradient-to-t from-[#0A2540]/90 via-[#0A2540]/20 to-transparent"></div>
                            <span class="absolute left-0 top-5 bg-mmsc-orange px-3 py-1 text-xs font-bold uppercase tracking-wider text-white">{{ $t['tag'] }}</span>
                            <div class="absolute inset-x-0 bottom-0 p-6 text-white">
                                <h3 class="font-serif text-2xl font-bold">{{ $t['title'] }}</h3>
                                <p class="mt-1 text-sm text-sky-100">{{ $t['blurb'] }}</p>
                            </div>
                            <div class="absolute inset-0 flex translate-y-full flex-col justify-end bg-[#0D4C8F]/95 p-6 text-white transition-transform duration-500 ease-out group-hover:translate-y-0 group-focus-within:translate-y-0 group-focus:translate-y-0 motion-reduce:transition-none">
                                <h3 class="font-serif text-2xl font-bold">{{ $t['title'] }}</h3>
                                <span class="mt-3 block h-[3px] w-12 bg-mmsc-orange"></span>
                                <p class="mt-3 text-sm leading-relaxed text-sky-50">{{ $t['detail'] }}</p>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- HIGHLIGHTS --}}
    <section aria-labelledby="hl-title" class="bg-[#F4F6F7] px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0d2f52]">
        <div class="mx-auto max-w-6xl">
            <p class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">From the field</p>
            <h2 id="hl-title" class="mt-3 font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[32px]">Athletics Highlights</h2>
            <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>

            <div class="mt-12 flex flex-col gap-14">
                @foreach ($highlights as $h)
                    <article class="grid grid-cols-1 items-center gap-6 md:grid-cols-2 md:gap-10">
                        <div class="relative {{ $loop->odd ? 'md:order-1' : 'md:order-2' }}">
                            <div class="absolute -bottom-3 {{ $loop->odd ? '-right-3' : '-left-3' }} h-full w-full border-2 border-mmsc-orange" aria-hidden="true"></div>
                            <x-image-slot :label="$h['title']" :src="$h['image']" class="relative h-[240px] w-full object-cover sm:h-[300px]" />
                        </div>
                        <div class="border-l-4 border-mmsc-orange pl-6 {{ $loop->odd ? 'md:order-2' : 'md:order-1' }}">
                            <p class="text-xs font-bold uppercase tracking-widest text-mmsc-orange-deep">{{ $h['tag'] }}@if ($h['year']) · {{ $h['year'] }}@endif</p>
                            <h3 class="mt-2 font-serif text-xl font-extrabold text-mmsc-blue dark:text-white sm:text-2xl">{{ $h['title'] }}</h3>
                            <p class="mt-3 text-sm leading-relaxed text-[#5b6675] dark:text-slate-300">{{ $h['summary'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-14 flex flex-wrap items-center gap-4 border-t-4 border-mmsc-orange bg-white p-6 shadow-md dark:bg-[#123A63]">
                <p class="flex-1 text-sm text-[#5b6675] dark:text-slate-300">Want your child to be part of an MMSC team? Talk to our team about programs and requirements.</p>
                <a href="{{ route('site.contact') }}" class="bg-mmsc-orange px-7 py-3 text-sm font-bold uppercase tracking-wider text-white shadow-md transition-colors hover:bg-amber-600 {{ $focus }}">Contact Us</a>
            </div>
        </div>
    </section>
</x-site-page>