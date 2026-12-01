<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-bold text-zinc-900 dark:text-zinc-100 tracking-tight">Google Search Console</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
            Manage service accounts for automatic domain verification, sitemap submission, and indexing.
        </p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('google.redirect') }}"
           class="h-8 inline-flex items-center justify-center gap-1.5 px-3 border border-transparent dark:border-zinc-700/80 text-xs font-medium rounded-md text-white bg-zinc-900 hover:bg-zinc-800 focus:outline-none transition-colors shadow-sm cursor-pointer">
            <x-lucide-log-in class="size-3.5" />
            <span>Connect with Google (OAuth)</span>
        </a>
    </div>
</div>

