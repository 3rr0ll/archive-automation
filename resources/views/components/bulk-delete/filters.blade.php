<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
    <div class="relative flex-1 min-w-0">
        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none">
            <x-lucide-search class="size-3.5 text-zinc-400 dark:text-zinc-500" />
        </div>
        <input type="text"
               x-model.debounce.300ms="searchQuery"
               @input="currentPage = 1"
               class="block w-full h-8 pl-8 pr-3 border border-zinc-200 dark:border-zinc-800 rounded-md text-xs text-zinc-900 dark:text-zinc-100 placeholder-zinc-400 dark:placeholder-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-zinc-900 dark:focus:border-zinc-100 bg-white dark:bg-[#18181b] transition"
               placeholder="Search domain, server, or user...">
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0 justify-between sm:justify-end">
        <!-- Status Filter Dropdown -->
        <div class="relative" x-data="{ open: false }">
            <button type="button"
                    @click="open = !open"
                    @click.away="open = false"
                    class="h-8 inline-flex items-center justify-between gap-2 px-2.5 text-xs font-medium border border-zinc-200 dark:border-zinc-800 rounded-md bg-white dark:bg-[#18181b] text-zinc-700 dark:text-zinc-300 hover:bg-zinc-50 dark:hover:bg-zinc-800/60 outline-none focus:outline-none cursor-pointer">
                <span class="font-medium text-zinc-900 dark:text-zinc-100 capitalize truncate"
                      x-text="statusFilter === 'all' ? 'Status: All' : statusFilter"></span>
                <x-lucide-chevron-down class="size-3.5 text-zinc-400 dark:text-zinc-500" />
            </button>
            <div x-show="open"
                 style="display: none;"
                 class="absolute left-0 sm:right-0 sm:left-auto z-50 mt-1 w-40 rounded-md bg-white dark:bg-[#18181b] py-1 border border-zinc-200 dark:border-zinc-800 shadow-lg text-xs focus:outline-none"
                 role="menu">
                <template x-for="st in ['all', 'completed', 'runcloud', 'pending', 'processing', 'failed']" :key="st">
                    <button type="button"
                            @click="statusFilter = st; currentPage = 1; open = false;"
                            class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer capitalize transition-colors"
                            :class="statusFilter === st ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''"
                            role="menuitem">
                        <span x-text="st === 'all' ? 'All Statuses' : st"></span>
                        <x-lucide-check x-show="statusFilter === st" class="size-3 text-zinc-900 dark:text-zinc-100" />
                    </button>
                </template>
            </div>
        </div>

        <!-- Sort By Dropdown -->
        <div class="relative" x-data="{ open: false }">
            <button type="button"
                    @click="open = !open"
                    @click.away="open = false"
                    class="h-8 inline-flex items-center justify-between gap-2 px-2.5 text-xs font-medium border border-zinc-200 dark:border-zinc-800 rounded-md bg-white dark:bg-[#18181b] text-zinc-700 dark:text-zinc-300 hover:bg-zinc-50 dark:hover:bg-zinc-800/60 outline-none focus:outline-none cursor-pointer">
                <span class="font-medium text-zinc-900 dark:text-zinc-100 truncate"
                      x-text="sortBy === 'domain' ? 'Sort: Domain' : (sortBy === 'newest' ? 'Sort: Newest' : (sortBy === 'oldest' ? 'Sort: Oldest' : 'Sort: Status'))"></span>
                <x-lucide-chevron-down class="size-3.5 text-zinc-400 dark:text-zinc-500" />
            </button>
            <div x-show="open"
                 style="display: none;"
                 class="absolute right-0 z-50 mt-1 w-40 rounded-md bg-white dark:bg-[#18181b] py-1 border border-zinc-200 dark:border-zinc-800 shadow-lg text-xs focus:outline-none"
                 role="menu">
                <button type="button" @click="sortBy = 'domain'; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'domain' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''">
                    <span>Domain Name</span>
                    <x-lucide-check x-show="sortBy === 'domain'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <button type="button" @click="sortBy = 'newest'; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'newest' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''">
                    <span>Newest First</span>
                    <x-lucide-check x-show="sortBy === 'newest'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <button type="button" @click="sortBy = 'oldest'; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'oldest' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''">
                    <span>Oldest First</span>
                    <x-lucide-check x-show="sortBy === 'oldest'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <button type="button" @click="sortBy = 'status'; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'status' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''">
                    <span>Status</span>
                    <x-lucide-check x-show="sortBy === 'status'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
            </div>
        </div>
    </div>
</div>
