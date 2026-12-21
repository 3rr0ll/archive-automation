<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-bold text-zinc-900 dark:text-zinc-100 tracking-tight">Google Search Console</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
            Manage service accounts for automatic domain verification, sitemap submission, and indexing.
        </p>
    </div>
    <div class="flex items-center gap-2.5">
        <button type="button"
                @click="syncAllAccounts()"
                :disabled="isSyncing || accounts.length === 0"
                class="h-8 inline-flex items-center justify-center gap-1.5 px-3 border border-zinc-200 dark:border-zinc-800 text-xs font-medium rounded-md text-zinc-700 dark:text-zinc-300 bg-white dark:bg-[#18181b] hover:bg-zinc-50 dark:hover:bg-zinc-800/60 disabled:opacity-50 focus:outline-none transition-colors shadow-sm cursor-pointer">
            <x-lucide-refresh-cw class="size-3.5" ::class="isSyncing ? 'animate-spin' : ''" />
            <span x-text="isSyncing ? 'Syncing...' : 'Sync Counts'"></span>
        </button>
        <a href="{{ route('google.redirect') }}"
           class="h-8 inline-flex items-center justify-center gap-1.5 px-3 border border-transparent dark:border-zinc-700/80 text-xs font-medium rounded-md text-white bg-zinc-900 hover:bg-zinc-800 focus:outline-none transition-colors shadow-sm cursor-pointer">
            <x-lucide-log-in class="size-3.5" />
            <span>Connect with Google (OAuth)</span>
        </a>
    </div>
</div>

