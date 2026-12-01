<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 mb-4">
    <div class="relative flex-1 min-w-0">
        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none">
            <x-lucide-search class="size-3.5 text-zinc-400 dark:text-zinc-500" />
        </div>
        <input type="text"
               x-model.debounce.300ms="searchQuery"
               class="block w-full h-8 pl-8 pr-3 border border-zinc-200 dark:border-zinc-800 rounded-md text-xs text-zinc-900 dark:text-zinc-100 placeholder-zinc-400 dark:placeholder-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-zinc-900 dark:focus:border-zinc-100 bg-white dark:bg-[#18181b] transition"
               placeholder="Search variables...">
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0 justify-between sm:justify-end">
        <!-- Type Filter (Segmented, matching Dashboard) -->
        <div class="h-8 flex items-center p-0.5 border border-zinc-200 dark:border-zinc-800 rounded-md bg-white dark:bg-[#18181b] text-[11px] font-medium">
            <button type="button"
                    @click="typeFilter = 'all'"
                    :class="typeFilter === 'all' ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center justify-center rounded transition focus:outline-none cursor-pointer">
                All
            </button>
            <button type="button"
                    @click="typeFilter = 'secret'"
                    :class="typeFilter === 'secret' ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center justify-center rounded transition focus:outline-none cursor-pointer">
                Secret
            </button>
            <button type="button"
                    @click="typeFilter = 'config'"
                    :class="typeFilter === 'config' ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center justify-center rounded transition focus:outline-none cursor-pointer">
                Config
            </button>
        </div>

        <!-- Sort By Dropdown -->
        <div class="relative" x-data="{
            open: false,
            get currentLabel() {
                const labels = {
                    'updated_desc': 'Updated (Newest)',
                    'updated_asc': 'Updated (Oldest)',
                    'created_desc': 'Added (Newest)',
                    'created_asc': 'Added (Oldest)',
                    'key_asc': 'Name (A-Z)',
                    'key_desc': 'Name (Z-A)'
                };
                return labels[sortBy] || 'Sort By';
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
                 class="absolute right-0 z-50 mt-1 w-48 rounded-md bg-white dark:bg-[#18181b] py-1 border border-zinc-200 dark:border-zinc-800 shadow-lg text-xs focus:outline-none"
                 role="menu">
                <button type="button" @click="sortBy = 'updated_desc'; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'updated_desc' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''" role="menuitem">
                    <span>Updated (Newest)</span>
                    <x-lucide-check x-show="sortBy === 'updated_desc'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <button type="button" @click="sortBy = 'updated_asc'; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'updated_asc' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''" role="menuitem">
                    <span>Updated (Oldest)</span>
                    <x-lucide-check x-show="sortBy === 'updated_asc'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <div class="border-t border-zinc-100 dark:border-zinc-800 my-1"></div>
                <button type="button" @click="sortBy = 'created_desc'; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'created_desc' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''" role="menuitem">
                    <span>Added (Newest)</span>
                    <x-lucide-check x-show="sortBy === 'created_desc'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <button type="button" @click="sortBy = 'created_asc'; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'created_asc' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''" role="menuitem">
                    <span>Added (Oldest)</span>
                    <x-lucide-check x-show="sortBy === 'created_asc'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <div class="border-t border-zinc-100 dark:border-zinc-800 my-1"></div>
                <button type="button" @click="sortBy = 'key_asc'; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'key_asc' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''" role="menuitem">
                    <span>Name (A-Z)</span>
                    <x-lucide-check x-show="sortBy === 'key_asc'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <button type="button" @click="sortBy = 'key_desc'; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'key_desc' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''" role="menuitem">
                    <span>Name (Z-A)</span>
                    <x-lucide-check x-show="sortBy === 'key_desc'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
            </div>
        </div>
    </div>
</div>
