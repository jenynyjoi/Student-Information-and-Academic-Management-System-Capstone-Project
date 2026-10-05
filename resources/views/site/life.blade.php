@php
    $experience = config('mmsc_site.campus_experience');
    $stories = array_values(array_filter(config('mmsc_site.stories'), fn ($s) => $s['group'] === 'life'));
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mmsc-orange';
@endphp
<x-site-page title="MMSC Life — My Messiah School of Cavite" heading="MMSC Life" eyebrow="Campus & student life" current="life" image="img6-ms0h608q-ummb.jpg"
             description="Dining, arts and culture, health and wellness, campus journalism, leadership, and school events at My Messiah School of Cavite."
             :crumbs="[['MMSC Life']]">

    {{-- CAMPUS EXPERIENCE --}}
    <section aria-labelledby="campus-title" class="bg-white px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0A2540]">
        <div class="mx-auto max-w-6xl">
            <p class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">The Campus Experience</p>
            <h2 id="campus-title" class="mt-3 max-w-2xl font-serif text-2xl font-extrabold leading-tight text-mmsc-blue dark:text-white sm:text-[32px]">Everyday Life at My Messiah School of Cavite</h2>
            <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>
            <p class="mt-4 max-w-3xl text-sm leading-relaxed text-[#697585] dark:text-slate-300">A guided look designed for prospective students and their families. Come see our facilities, meet our community, and get a feel for everyday life at MMSC.</p>

            <ul class="mt-10 grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($experience as $e)
                    <li class="group flex flex-col bg-white shadow-md dark:bg-[#123A63]">
                        <div class="overflow-hidden">
                            <x-image-slot :label="$e['title'] . ' photo'" :src="$e['image']" class="h-[220px] w-full object-cover transition-transform duration-700 group-hover:scale-105 motion-reduce:transition-none" />
                        </div>
                        <div class="flex flex-1 flex-col gap-2 border-b-4 border-mmsc-orange p-5">
                            <h3 class="font-serif text-lg font-bold text-mmsc-blue dark:text-white">{{ $e['title'] }}</h3>
                            <p class="text-sm leading-relaxed text-[#5b6675] dark:text-slate-300">{{ $e['desc'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- STUDENT LIFE HIGHLIGHTS --}}
    <section aria-labelledby="stories-title" class="bg-[#F4F6F7] px-4 py-14 sm:px-6 sm:py-24 dark:bg-[#0d2f52]">
        <div class="mx-auto max-w-6xl">
            <p class="text-[13px] font-semibold uppercase tracking-[.1em] text-mmsc-orange-deep">Student Life</p>
            <h2 id="stories-title" class="mt-3 font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[32px]">Moments From Around Our Campus</h2>
            <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>

            <ul class="mt-10 grid grid-cols-1 gap-8 sm:grid-cols-2">
                @foreach ($stories as $s)
                    <li class="group flex flex-col bg-white shadow-md dark:bg-[#123A63]">
                        <div class="relative overflow-hidden">
                            <x-image-slot :label="$s['title']" :src="$s['image']" class="h-56 w-full object-cover transition-transform duration-700 group-hover:scale-105 motion-reduce:transition-none" />
                            <span class="absolute left-0 top-4 bg-mmsc-orange px-3 py-1 text-xs font-bold uppercase tracking-wider text-white">{{ $s['tag'] }}</span>
                        </div>
                        <div class="flex flex-1 flex-col gap-2 border-b-4 border-mmsc-orange p-5">
                            @if ($s['year'])<p class="text-xs font-semibold text-[#697585] dark:text-slate-300">{{ $s['year'] }}</p>@endif
                            <h3 class="font-serif text-lg font-bold leading-snug text-mmsc-blue dark:text-white">{{ $s['title'] }}</h3>
                            <p class="text-sm leading-relaxed text-[#5b6675] dark:text-slate-300">{{ $s['summary'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-12 flex flex-wrap items-center gap-4 border-t-4 border-mmsc-orange bg-white p-6 shadow-md dark:bg-[#123A63]">
                <p class="flex-1 text-sm text-[#5b6675] dark:text-slate-300">Want to see MMSC in person? Contact us to arrange a campus visit.</p>
                <a href="{{ route('site.contact') }}" class="bg-mmsc-orange px-7 py-3 text-sm font-bold uppercase tracking-wider text-white shadow-md transition-colors hover:bg-amber-600 {{ $focus }}">Plan a Visit</a>
            </div>
        </div>
    </section>
</x-site-page>