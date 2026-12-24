@if(auth()->check())
@php
    $gscPropertyStatus = app(\App\Services\GoogleSearchConsole\GoogleSearchConsoleService::class)->getCachedPropertyLimitStatus();
@endphp

<div
    x-data="gscPropertyFullAlert(@js($gscPropertyStatus))"
    x-show="isVisible"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
    x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
    role="alert"
    class="pointer-events-auto max-w-2xl w-fit bg-white/95 dark:bg-zinc-900/95 backdrop-blur-md text-zinc-900 dark:text-zinc-100 border border-zinc-200 dark:border-zinc-800 rounded-lg shadow-lg"
>
    <div class="px-3.5 py-2 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0 text-xs">
            <span class="size-5 rounded-full bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0 border border-red-200/60 dark:border-red-500/20">
                <x-lucide-alert-circle class="size-3 stroke-[2.5]" />
            </span>
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span class="font-semibold text-zinc-900 dark:text-zinc-100">GSC Property Full</span>
                <span class="inline-flex items-center gap-1.5 bg-zinc-100 dark:bg-zinc-800/80 border border-zinc-200/80 dark:border-zinc-700/80 px-2 py-0.5 rounded-md text-zinc-700 dark:text-zinc-300">
                    <span class="font-medium truncate max-w-[200px]" x-text="accountLabel"></span>
                    <span class="text-zinc-400 dark:text-zinc-500">&middot;</span>
                    <span class="font-mono font-semibold text-red-600 dark:text-red-400" x-text="`${status.property_count}/${status.property_limit}`"></span>
                </span>
            </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            <button
                type="button"
                @click="recheck()"
                :disabled="isChecking"
                class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-medium rounded-md border border-zinc-200 dark:border-zinc-700 bg-zinc-50 hover:bg-zinc-100 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 text-zinc-700 dark:text-zinc-200 disabled:opacity-50 transition-colors cursor-pointer"
                title="Recheck live GSC property count"
            >
                <x-lucide-refresh-cw class="size-3" x-bind:class="isChecking ? 'animate-spin' : ''" />
                <span x-text="isChecking ? 'Checking...' : 'Recheck'"></span>
            </button>
            <button
                type="button"
                @click="dismiss()"
                class="text-zinc-400 hover:text-zinc-600 dark:text-zinc-500 dark:hover:text-zinc-300 p-0.5 rounded transition-colors cursor-pointer shrink-0"
                aria-label="Dismiss GSC property limit alert"
            >
                <x-lucide-x class="size-3.5" />
            </button>
        </div>
    </div>
</div>
@endif
