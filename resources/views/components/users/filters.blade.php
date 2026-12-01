<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 mb-4">
    <div class="relative flex-1 min-w-0">
        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none">
            <x-lucide-search class="size-3.5 text-zinc-400 dark:text-zinc-500" />
        </div>
        <input type="text"
               x-model.debounce.300ms="searchQuery"
               @input="currentPage = 1"
               class="block w-full h-8 pl-8 pr-3 border border-zinc-200 dark:border-zinc-800 rounded-md text-xs text-zinc-900 dark:text-zinc-100 placeholder-zinc-400 dark:placeholder-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-zinc-900 dark:focus:border-zinc-100 bg-white dark:bg-[#18181b] transition"
               placeholder="Search user by name, email, or role...">
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0 justify-between sm:justify-end">
        <!-- Role Filter (Segmented, matching Dashboard) -->
        <div class="h-8 flex items-center p-0.5 border border-zinc-200 dark:border-zinc-800 rounded-md bg-white dark:bg-[#18181b] text-[11px] font-medium">
            <button type="button"
                    @click="roleFilter = 'all'; currentPage = 1;"
                    :class="roleFilter === 'all' ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center justify-center rounded transition focus:outline-none cursor-pointer">
                All
            </button>
            <button type="button"
                    @click="roleFilter = 'admin'; currentPage = 1;"
                    :class="roleFilter === 'admin' ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center justify-center rounded transition focus:outline-none cursor-pointer">
                Admin
            </button>
            <button type="button"
                    @click="roleFilter = 'user'; currentPage = 1;"
                    :class="roleFilter === 'user' ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200'"
                    class="h-full px-2.5 flex items-center justify-center rounded transition focus:outline-none cursor-pointer">
                User
            </button>
        </div>

        <!-- Sort By Dropdown -->
        <div class="relative" x-data="{
            open: false,
            get currentLabel() {
                const labels = {
                    'newest': 'Sort: Newest',
                    'name': 'Sort: Name',
                    'email': 'Sort: Email',
                    'oldest': 'Sort: Oldest'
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
                <button type="button" @click="sortBy = 'newest'; currentPage = 1; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'newest' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''" role="menuitem">
                    <span>Newest</span>
                    <x-lucide-check x-show="sortBy === 'newest'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <button type="button" @click="sortBy = 'name'; currentPage = 1; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'name' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''" role="menuitem">
                    <span>Name</span>
                    <x-lucide-check x-show="sortBy === 'name'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <button type="button" @click="sortBy = 'email'; currentPage = 1; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'email' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''" role="menuitem">
                    <span>Email</span>
                    <x-lucide-check x-show="sortBy === 'email'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
                <button type="button" @click="sortBy = 'oldest'; currentPage = 1; open = false;" class="flex items-center justify-between w-full px-3 py-1.5 text-left text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer" :class="sortBy === 'oldest' ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''" role="menuitem">
                    <span>Oldest</span>
                    <x-lucide-check x-show="sortBy === 'oldest'" class="size-3 text-zinc-900 dark:text-zinc-100" />
                </button>
            </div>
        </div>
    </div>
</div>
