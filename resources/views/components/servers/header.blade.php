<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-bold text-zinc-900 dark:text-zinc-100 tracking-tight">Servers</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
            Manage your connected servers, server IDs, and IP configurations.
        </p>
    </div>
    <div class="flex items-center gap-3">
        <button type="button" 
                @click="syncFromRunCloud()" 
                :disabled="isSyncing" 
                class="h-8 inline-flex items-center justify-center gap-1.5 px-3 border border-transparent dark:border-zinc-700/80 text-xs font-medium rounded-md text-white bg-zinc-900 hover:bg-zinc-800 disabled:opacity-50 focus:outline-none transition-colors shadow-sm cursor-pointer">
            <span x-show="isSyncing" class="animate-spin inline-block size-3 border-2 border-white border-t-transparent rounded-full"></span>
            <x-lucide-refresh-cw x-show="!isSyncing" class="size-3.5" />
            <span x-text="isSyncing ? 'Syncing' : 'Sync from RunCloud'"></span>
        </button>
    </div>
</div>
