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
                    @click="deploymentTypeFilter = ''; hasSubfoldersFilter = false;"
                    :class="deploymentTypeFilter === '' && !hasSubfoldersFilter ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center justify-center rounded transition focus:outline-none cursor-pointer">
                All
            </button>
            <button type="button"
                    @click="deploymentTypeFilter = 'full'; hasSubfoldersFilter = false;"
                    :class="deploymentTypeFilter === 'full' && !hasSubfoldersFilter ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center gap-1 justify-center rounded transition focus:outline-none cursor-pointer">
                <x-lucide-server class="size-3" />
                <span>Server</span>
            </button>
            <button type="button"
                    @click="deploymentTypeFilter = ''; hasSubfoldersFilter = true;"
                    :class="hasSubfoldersFilter ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center gap-1 justify-center rounded transition focus:outline-none cursor-pointer">
                <x-lucide-folder-tree class="size-3" />
                <span>Subfolder</span>
            </button>
            <button type="button"
                    @click="deploymentTypeFilter = 'redirect'; hasSubfoldersFilter = false;"
                    :class="deploymentTypeFilter === 'redirect' && !hasSubfoldersFilter ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center gap-1 justify-center rounded transition focus:outline-none cursor-pointer">
                <x-lucide-history class="size-3" />
                <span>Historical</span>
            </button>
        </div>

        <!-- Sort By Dropdown -->
        <div class="relative" x-data="{
            open: false,
            get currentLabel() {
                const labels = {
                    'newest': 'Sort: Newest',
                    'oldest': 'Sort: Oldest',
                    'domain_asc': 'Sort: Domain A–Z',
                    'domain_desc': 'Sort: Domain Z–A'
                };
                return labels[sortBy] || 'Sort: Newest';
            }
        }">
            <button type="button"
                    @click="open = !open"
                    @click.away="open = false"
                    class="h-8 inline-flex items-center justify-between gap-2 px-2.5 text-xs font-medium border border-zinc-200 dark:border-zinc-800 rounded-md bg-white dark:bg-[#18181b] text-zinc-700 dark:text-zinc-300 hover:bg-zinc-50 dark:hover:bg-zinc-800/60 outline-none focus:outline-none cursor-pointer">
                <span class="font-medium text-zinc-900 dark:text-zinc-100 truncate" x-text="currentLabel"></span>
                <x-lucide-chevron-down class="size-3.5 text-zinc-400 dark:text-zinc-500" />
            </button>
            <div x-show="open"
                 style="display: none;"
                 class="absolute right-0 z-50 mt-1 w-40 rounded-md bg-white dark:bg-[#18181b] py-1 border border-zinc-200 dark:border-zinc-800 shadow-lg text-xs focus:outline-none"
                 role="menu">
                <button type="button"
                        @click="sortBy = 'newest'; open = false;"
                        class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                        :class="sortBy === 'newest' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''"
                        role="menuitem">
                    <span>Newest</span>
                    <x-lucide-check x-show="sortBy === 'newest'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <button type="button"
                        @click="sortBy = 'oldest'; open = false;"
                        class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                        :class="sortBy === 'oldest' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''"
                        role="menuitem">
                    <span>Oldest</span>
                    <x-lucide-check x-show="sortBy === 'oldest'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <button type="button"
                        @click="sortBy = 'domain_asc'; open = false;"
                        class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                        :class="sortBy === 'domain_asc' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''"
                        role="menuitem">
                    <span>Domain A–Z</span>
                    <x-lucide-check x-show="sortBy === 'domain_asc'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <button type="button"
                        @click="sortBy = 'domain_desc'; open = false;"
                        class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                        :class="sortBy === 'domain_desc' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''"
                        role="menuitem">
                    <span>Domain Z–A</span>
                    <x-lucide-check x-show="sortBy === 'domain_desc'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
            </div>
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

