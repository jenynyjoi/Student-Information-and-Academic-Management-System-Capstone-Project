@props(['icon' => 'solar:clock-circle-bold', 'title', 'note'])

{{--
    A screen that is intentionally not wired to real data yet.

    Used in place of a fixture-data screen once its neighbours in the same
    portal go live — showing invented documents or an invented re-enrollment
    slot next to genuinely real clearance and correction data is worse than an
    honest "not yet" placeholder. Swap the caller back to the real markup once
    the screen is actually built; this component is not meant to persist next
    to it.
--}}
<div class="flex flex-col items-center justify-center gap-3.5 rounded-xl border border-dashed border-slate-200 bg-white px-6 py-16 text-center dark:border-slate-700 dark:bg-slate-800">
    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-700">
        <iconify-icon icon="{{ $icon }}" width="26" class="text-slate-400"></iconify-icon>
    </div>
    <div>
        <h3 class="m-0 text-[15px] font-bold text-slate-800 dark:text-slate-100">{{ $title }}</h3>
        <p class="mx-auto mt-1.5 max-w-100 text-[12.5px] leading-relaxed text-slate-500 dark:text-slate-400">{{ $note }}</p>
    </div>
</div>
