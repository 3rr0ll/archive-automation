@if(auth()->check())
@php
    $healthData = app(\App\Services\Prober\ServerHealthCheckService::class)->getLatestResults();
    $initialDownServers = $healthData['down_servers'] ?? [];
@endphp

<div
    x-data="serverDownAlert(@js($initialDownServers))"
    x-show="isVisible"
    x-cloak
    role="alert"
    class="sticky top-0 z-[60] w-full bg-red-600 text-white border-b border-red-700 shadow-sm"
>
    <div class="w-full px-4 sm:px-6 py-1.5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2 min-w-0 text-xs">
            <svg class="w-4 h-4 shrink-0 text-red-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
            </svg>
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span class="font-semibold uppercase tracking-wide" x-text="label"></span>
                <template x-for="server in downServers" :key="server.server_id">
                    <span class="inline-flex items-center gap-1 bg-red-700/80 border border-red-500/50 px-2 py-0.5 rounded text-red-50">
                        <span class="font-semibold" x-text="server.server_name"></span>
                        <span>— HTTP</span>
                        <span class="font-mono font-semibold" x-text="server.down_status"></span>
                        <span>on</span>
                        <span class="underline" x-text="server.domain"></span>
                    </span>
                </template>
            </div>
        </div>
        <button
            type="button"
            @click="dismiss()"
            class="text-red-100 hover:text-white p-0.5 rounded transition-colors cursor-pointer shrink-0"
            aria-label="Dismiss server alert"
        >
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
</div>
@endif
