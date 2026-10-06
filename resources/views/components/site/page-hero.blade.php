{{--
    Inner-page title banner (Kingster style): photo, brand overlay, eyebrow, the page's ONE <h1>, breadcrumbs.
    <x-site.page-hero eyebrow="Admission" title="Admission Process" :crumbs="[['Admission Process']]" />
    Each crumb is [label] (current page) or [label, href].
--}}
@props(['eyebrow' => null, 'title', 'image' => 'hero-photo.jpg', 'crumbs' => []])

<section class="relative isolate overflow-hidden bg-[#0A2540]">
    <x-image-slot :label="$title" :src="$image" class="absolute inset-0 -z-10 h-full w-full object-cover" />
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[#0A2540]/90 via-[#0A2540]/70 to-[#0A2540]/40"></div>

    <div class="mx-auto max-w-6xl px-6 py-14 text-white sm:px-8 sm:py-20">
        @if ($eyebrow)
            <p class="text-[13px] font-semibold uppercase tracking-[.15em] text-mmsc-orange">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-2 font-serif text-3xl font-extrabold leading-tight drop-shadow sm:text-5xl">{{ $title }}</h1>
        <span class="mt-5 block h-[3px] w-14 bg-mmsc-orange"></span>

        <nav aria-label="Breadcrumb" class="mt-5 text-sm text-slate-200">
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