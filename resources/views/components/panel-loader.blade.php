@props(['when', 'label' => 'Loading…', 'note' => null, 'rows' => 6, 'failed' => null, 'retry' => null])

{{--
    The loader a lazily-fetched portal tab shows on its first open.

    Portals seed only the screen the user lands on; every other tab asks the
    server for its own data the first time it is opened, because the database is
    remote and each query is a fixed round trip whatever it returns. That is a
    second or two the Registrar is looking at the tab they just clicked, so the
    tab has to say it is working rather than render as an empty screen — an
    empty table and a table that has not arrived look identical, and only one of
    them is a problem.

    Skeleton rows rather than a bare spinner: they hold the panel's height, so
    the page does not jump when the real rows land.

    Usage:
        <x-panel-loader when="loadingTab('sectioning')" label="Loading the sectioning board…" />

    `when` is an Alpine expression, evaluated against the host component.
--}}

<div x-show="{{ $when }}" x-cloak {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900']) }}>
    <div class="mb-4 flex items-center gap-2.5">
        <svg class="h-4 w-4 flex-none animate-spin text-[#0d4c8f]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-20"></circle>
            <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
        </svg>
        <div class="min-w-0">
            <p class="text-[13px] font-semibold text-slate-700 dark:text-slate-200">{{ $label }}</p>
            @if ($note)
                <p class="text-[11.5px] text-slate-400">{{ $note }}</p>
            @endif
        </div>
    </div>

    <div class="space-y-2.5" aria-hidden="true">
        @for ($i = 0; $i < $rows; $i++)
            <div class="flex items-center gap-3">
                <div class="h-8 w-8 flex-none animate-pulse rounded-lg bg-slate-100 dark:bg-slate-800"></div>
                <div class="h-3 animate-pulse rounded bg-slate-100 dark:bg-slate-800" style="width: {{ [72, 58, 65, 48, 68, 54, 61, 45][$i % 8] }}%"></div>
            </div>
        @endfor
    </div>

    <span class="sr-only" role="status">{{ $label }}</span>
</div>

@if ($failed && $retry)
    {{--
        A fetch that did not come back says so, and offers the way out.

        The alternative is an empty panel, which reads as "there is nothing
        here" — a Registrar would take that at face value and conclude the
        school has no sections. Nothing is retried automatically: a request
        that failed once against a remote database usually fails again, and a
        panel that quietly retries forever is worse than one that waits to be
        asked.
    --}}
    <div x-show="{{ $failed }}" x-cloak {{ $attributes->merge(['class' => 'rounded-xl border border-[#fecaca] bg-[#fef2f2] p-5 dark:border-red-900/50 dark:bg-red-950/20']) }}>
        <div class="flex flex-wrap items-center gap-3">
            <iconify-icon icon="solar:danger-triangle-bold" width="18" class="flex-none text-[#dc2626]"></iconify-icon>
            <p class="m-0 min-w-0 flex-1 text-[12.5px] text-[#991b1b] dark:text-red-300">
                This did not load. Nothing is wrong with the record — the request to the server did not come back.
            </p>
            <button type="button" @click="{{ $retry }}" class="flex h-8 flex-none items-center gap-1.5 rounded-lg border border-[#dc2626] bg-white px-3 text-[12px] font-semibold text-[#dc2626] dark:bg-transparent">
                <iconify-icon icon="solar:refresh-linear" width="14"></iconify-icon>Try again
            </button>
        </div>
    </div>
@endif
