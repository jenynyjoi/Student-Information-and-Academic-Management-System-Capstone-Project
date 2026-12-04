@props(['items', 'count'])

<div class="relative" x-data="{ notificationMenuOpen: false }" @click.outside="notificationMenuOpen = false">
    <button
        @click="notificationMenuOpen = !notificationMenuOpen"
        :aria-expanded="notificationMenuOpen"
        :aria-label="{{ $count }} ? 'Notifications, ' + {{ $count }} + ' items need attention' : 'Notifications'"
        class="relative flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer"
    >
        <iconify-icon icon="solar:bell-linear" width="18"></iconify-icon>
        <span x-show="{{ $count }}" x-cloak class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full border border-[#0D4C8F] bg-red-500 px-0.75 text-[9px] font-bold leading-none text-white" x-text="{{ $count }} > 99 ? '99+' : {{ $count }}"></span>
    </button>
    <div x-show="notificationMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-[80] w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_12px_35px_-8px_rgba(15,23,42,.25)] dark:border-slate-700 dark:bg-slate-800">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-slate-700">
            <span class="text-[13px] font-semibold text-slate-800 dark:text-slate-100">Notifications</span>
            <span class="text-[10.5px] text-slate-400" x-text="{{ $count }} ? {{ $count }} + ' need attention' : 'All caught up'"></span>
        </div>
        <div x-show="!{{ $items }}.length" class="px-4 py-6 text-center text-[12px] text-slate-500 dark:text-slate-300">
            No outstanding items.
        </div>
        <template x-for="(item, index) in {{ $items }}" :key="item.key || index">
            <button @click="notificationMenuOpen = false; openPortalNotification(item)" class="flex w-full items-center gap-3 border-0 border-b border-slate-100 bg-white px-4 py-3 text-left last:border-b-0 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700">
                <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-blue-50 text-mmsc-blue dark:bg-blue-950 dark:text-blue-200">
                    <iconify-icon :icon="item.icon || 'solar:bell-linear'" width="16"></iconify-icon>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[11.5px] font-semibold text-slate-700 dark:text-slate-100" x-text="item.title"></span>
                    <span class="mt-0.5 block text-[10.5px] text-slate-400" x-text="item.detail"></span>
                </span>
                <span x-show="item.count" class="rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-950 dark:text-blue-200" x-text="item.count"></span>
            </button>
        </template>
    </div>
</div>
