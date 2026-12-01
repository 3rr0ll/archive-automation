<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
    <div class="relative flex-1">
        <div class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none">
            <x-lucide-search class="size-3.5 text-zinc-400" />
        </div>
        <input type="text" 
               x-model.debounce.350ms="searchQuery" 
               class="block w-full h-8 pl-8 pr-3 text-xs text-zinc-900 dark:text-zinc-100 border border-zinc-200 dark:border-zinc-800 rounded-md bg-white dark:bg-[#18181b] focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-zinc-900 dark:focus:border-zinc-100 transition placeholder:text-zinc-400 dark:placeholder:text-zinc-500" 
               placeholder="Search Domains...">
    </div>
    
    <div class="flex items-center gap-2 shrink-0 justify-between sm:justify-end">
        <!-- Deployment Type Filter (Server-side) -->
        <div class="h-8 flex items-center p-0.5 border border-zinc-200 dark:border-zinc-800 rounded-md bg-white dark:bg-[#18181b] text-[11px] font-medium">
            <button type="button"
                    @click="deploymentTypeFilter = ''"
                    :class="deploymentTypeFilter === '' ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center justify-center rounded transition focus:outline-none cursor-pointer">
                All
            </button>
            <button type="button"
                    @click="deploymentTypeFilter = 'full'"
                    :class="deploymentTypeFilter === 'full' ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center gap-1 justify-center rounded transition focus:outline-none cursor-pointer">
                <x-lucide-server class="size-3" />
                <span>Server</span>
            </button>
            <button type="button"
                    @click="deploymentTypeFilter = 'redirect'"
                    :class="deploymentTypeFilter === 'redirect' ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center gap-1 justify-center rounded transition focus:outline-none cursor-pointer">
                <x-lucide-history class="size-3" />
                <span>Historical</span>
            </button>
        </div>

        <!-- Add / New Deployment Button (opens Drawer) -->
        <button type="button" 
                @click="openModal()" 
                class="h-8 inline-flex items-center gap-1.5 px-3 text-xs font-medium rounded-md text-white bg-zinc-900 hover:bg-zinc-800 border border-transparent dark:border-zinc-700/80 transition shadow-sm cursor-pointer shrink-0">
            <x-lucide-plus class="size-3.5" />
            <span>New Deployment</span>
        </button>
    </div>
</div>

