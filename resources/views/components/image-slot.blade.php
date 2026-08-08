@props(['label' => 'Photo', 'src' => null, 'objectPosition' => null])
@if ($src)
    <div {{ $attributes->merge(['class' => 'overflow-hidden']) }}>
        <img
            src="{{ asset('images/'.$src) }}"
            alt="{{ $label }}"
            class="h-full w-full object-cover"
            @if ($objectPosition) style="object-position: {{ $objectPosition }}" @endif
        >
    </div>
@else
    <div {{ $attributes->merge(['class' => 'flex items-center justify-center overflow-hidden bg-gradient-to-br from-slate-200 to-slate-300 dark:from-slate-700 dark:to-slate-800']) }}>
        <div class="flex flex-col items-center gap-2 px-4 text-center text-slate-500 dark:text-slate-400">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" class="opacity-70">
                <rect x="3" y="4" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.6" />
                <circle cx="8.5" cy="9.5" r="1.75" stroke="currentColor" stroke-width="1.6" />
                <path d="M21 16l-5.5-5.5a1.5 1.5 0 00-2.12 0L4 19" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span class="text-[11px] font-medium leading-snug">{{ $label }}</span>
        </div>
    </div>
@endif
