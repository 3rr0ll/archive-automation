@if(auth()->check())
@php
    $healthData = app(\App\Services\Prober\ServerHealthCheckService::class)->getLatestResults();
    $initialDownServers = $healthData['down_servers'] ?? [];
@endphp

<div
    x-data="serverDownAlert(@js($initialDownServers))"
    x-show="isVisible"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
    x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
    role="alert"
    class="pointer-events-auto max-w-3xl w-fit bg-white/95 dark:bg-zinc-900/95 backdrop-blur-md text-zinc-900 dark:text-zinc-100 border border-zinc-200 dark:border-zinc-800 rounded-lg shadow-lg"
>
    <div class="px-3.5 py-2 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0 text-xs">
            <span class="size-5 rounded-full bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0 border border-red-200/60 dark:border-red-500/20">
                <x-lucide-alert-circle class="size-3 stroke-[2.5]" />
            </span>
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span class="font-semibold text-zinc-900 dark:text-zinc-100" x-text="label"></span>
                <template x-for="server in downServers" :key="server.server_id">
                    <span class="inline-flex items-center gap-1.5 bg-zinc-100 dark:bg-zinc-800/80 border border-zinc-200/80 dark:border-zinc-700/80 px-2 py-0.5 rounded-md text-zinc-700 dark:text-zinc-300">
                        <span class="font-medium" x-text="server.server_name"></span>
                        <span class="text-zinc-400 dark:text-zinc-500">&middot;</span>
                        <span class="font-mono font-semibold text-red-600 dark:text-red-400" x-text="`HTTP ${server.down_status}`"></span>
                        <span class="text-zinc-500 dark:text-zinc-400 truncate max-w-[180px]" x-text="server.domain"></span>
                    </span>
                </template>
            </div>
        </div>
        <button
            type="button"
            @click="dismiss()"
            class="text-zinc-400 hover:text-zinc-600 dark:text-zinc-500 dark:hover:text-zinc-300 p-0.5 rounded transition-colors cursor-pointer shrink-0"
            aria-label="Dismiss server alert"
        >
            <x-lucide-x class="size-3.5" />
        </button>
    </div>
</div>
@endif
