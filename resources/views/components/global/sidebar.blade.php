<aside class="relative" x-data="{ mobileOpen: false }" @open-sidebar.window="mobileOpen = true">
    <!-- Mobile Backdrop -->
    <div x-show="mobileOpen"
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="mobileOpen = false"
         class="fixed inset-0 bg-zinc-900/40 backdrop-blur-xs z-40 md:hidden"
         style="display: none;"></div>

    <!-- Mobile Sidebar Drawer -->
    <div x-show="mobileOpen"
         x-transition:enter="transition ease-in-out duration-300 transform"
         x-transition:enter-start="-translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in-out duration-300 transform"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="-translate-x-full"
         @keydown.escape.window="mobileOpen = false"
         class="fixed inset-y-0 left-0 z-50 w-56 bg-[#fafafa] dark:bg-[#121214] border-r border-zinc-200 dark:border-zinc-800 flex flex-col md:hidden transition-colors"
         style="display: none;">

        <!-- Brand Header -->
        <div class="flex items-center justify-between px-3.5 h-14 border-b border-zinc-200 dark:border-zinc-800 shrink-0">
            <span class="text-xs font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 truncate">Archive Automation</span>
            <button type="button" @click="mobileOpen = false" class="p-1 rounded-md text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition">
                <x-lucide-x class="size-4" />
            </button>
        </div>

        <!-- Navigation Links -->
        <div class="flex-1 overflow-y-auto px-2 py-3">
            <ul role="list" class="space-y-0.5">
                <li class="px-2.5 mb-1">
                    <span class="text-[10px] font-medium text-zinc-400 dark:text-zinc-500 uppercase tracking-wider">Platform</span>
                </li>
                <li>
                    @php $isActive = request()->is('dashboard*'); @endphp
                    <a href="/dashboard" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-md font-medium text-[13px] transition-colors {{ $isActive ? 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-900 dark:text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' }}">
                        <x-lucide-layout-grid class="size-4 shrink-0 {{ $isActive ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-zinc-100' }}" />
                        <span class="truncate">Dashboard</span>
                    </a>
                </li>

                <li class="px-2.5 mt-5 mb-1">
                    <span class="text-[10px] font-medium text-zinc-400 dark:text-zinc-500 uppercase tracking-wider">Settings</span>
                </li>
                <li>
                    @php $isActive = request()->is('environment-variables*'); @endphp
                    <a href="/environment-variables" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-md font-medium text-[13px] transition-colors {{ $isActive ? 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-900 dark:text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' }}">
                        <x-lucide-sliders-horizontal class="size-4 shrink-0 {{ $isActive ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-zinc-100' }}" />
                        <span class="truncate">Environment Variables</span>
                    </a>
                </li>
                @if(auth()->user()?->isAdmin())
                    <li>
                        @php $isActive = request()->is('google-search-console*'); @endphp
                        <a href="/google-search-console" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-md font-medium text-[13px] transition-colors {{ $isActive ? 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-900 dark:text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' }}">
                            <x-lucide-globe class="size-4 shrink-0 {{ $isActive ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-zinc-100' }}" />
                            <span class="truncate">Search Console</span>
                        </a>
                    </li>
                @endif
                <li>
                    @php $isActive = request()->is('servers*'); @endphp
                    <a href="/servers" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-md font-medium text-[13px] transition-colors {{ $isActive ? 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-900 dark:text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' }}">
                        <x-lucide-server class="size-4 shrink-0 {{ $isActive ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-zinc-100' }}" />
                        <span class="truncate">Servers</span>
                    </a>
                </li>
                <li>
                    @php $isActive = request()->is('users*'); @endphp
                    <a href="/users" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-md font-medium text-[13px] transition-colors {{ $isActive ? 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-900 dark:text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' }}">
                        <x-lucide-users class="size-4 shrink-0 {{ $isActive ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-zinc-100' }}" />
                        <span class="truncate">Users</span>
                    </a>
                </li>
                <li>
                    @php $isActive = request()->is('bulk-delete*'); @endphp
                    <a href="/bulk-delete" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-md font-medium text-[13px] transition-colors {{ $isActive ? 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-900 dark:text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' }}">
                        <x-lucide-trash-2 class="size-4 shrink-0 {{ $isActive ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-zinc-100' }}" />
                        <span class="truncate">Bulk Delete</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Desktop Fixed Sidebar -->
    <div class="hidden md:fixed md:bottom-0 md:z-40 md:flex md:w-56 md:flex-col border-r border-zinc-200 dark:border-zinc-800 bg-[#fafafa] dark:bg-[#121214] transition-all duration-200"
         style="top: var(--server-alert-height, 0px);"
         :class="{ 'sidebar-collapsed-nav': $store.sidebar?.collapsed }">
        <!-- Brand Header -->
        <div class="flex items-center h-14 border-b border-zinc-200 dark:border-zinc-800 shrink-0 transition-all duration-200"
             :class="$store.sidebar?.collapsed ? 'px-0 justify-center' : 'px-3.5'">
            <span x-show="!$store.sidebar?.collapsed" class="text-xs font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 truncate">Archive Automation</span>
            <span x-show="$store.sidebar?.collapsed" class="text-xs font-bold tracking-tight text-zinc-900 dark:text-zinc-100" style="display: none;">AA</span>
        </div>

        <!-- Navigation Links -->
        <div class="flex-1 overflow-y-auto overflow-x-hidden px-2 py-3">
            <ul role="list" class="space-y-0.5">
                <li class="px-2.5 mb-1" x-show="!$store.sidebar?.collapsed">
                    <span class="text-[10px] font-medium text-zinc-400 dark:text-zinc-500 uppercase tracking-wider">Platform</span>
                </li>
                <li>
                    @php $isActive = request()->is('dashboard*'); @endphp
                    <a href="/dashboard"
                       :title="$store.sidebar?.collapsed ? 'Dashboard' : ''"
                       class="group flex items-center rounded-md font-medium text-[13px] transition-colors {{ $isActive ? 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-900 dark:text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' }}"
                       :class="$store.sidebar?.collapsed ? 'justify-center p-2' : 'gap-2.5 px-2.5 py-1.5'">
                        <x-lucide-layout-grid class="size-4 shrink-0 {{ $isActive ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-zinc-100' }}" />
                        <span x-show="!$store.sidebar?.collapsed" class="truncate">Dashboard</span>
                    </a>
                </li>
                @if(auth()->user()?->isAdmin())
                    <li class="px-2.5 mt-5 mb-1" x-show="!$store.sidebar?.collapsed">
                        <span class="text-[10px] font-medium text-zinc-400 dark:text-zinc-500 uppercase tracking-wider">Settings</span>
                    </li>
                    <li class="my-2 border-t border-zinc-200 dark:border-zinc-800/80" x-show="$store.sidebar?.collapsed" style="display: none;"></li>
                    <li>
                        @php $isActive = request()->is('environment-variables*'); @endphp
                        <a href="/environment-variables"
                           :title="$store.sidebar?.collapsed ? 'Environment Variables' : ''"
                           class="group flex items-center rounded-md font-medium text-[13px] transition-colors {{ $isActive ? 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-900 dark:text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' }}"
                           :class="$store.sidebar?.collapsed ? 'justify-center p-2' : 'gap-2.5 px-2.5 py-1.5'">
                            <x-lucide-sliders-horizontal class="size-4 shrink-0 {{ $isActive ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-zinc-100' }}" />
                            <span x-show="!$store.sidebar?.collapsed" class="truncate">Environment Variables</span>
                        </a>
                    </li>
                    <li>
                        @php $isActive = request()->is('google-search-console*'); @endphp
                        <a href="/google-search-console"
                           :title="$store.sidebar?.collapsed ? 'Google Search Console' : ''"
                           class="group flex items-center rounded-md font-medium text-[13px] transition-colors {{ $isActive ? 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-900 dark:text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' }}"
                           :class="$store.sidebar?.collapsed ? 'justify-center p-2' : 'gap-2.5 px-2.5 py-1.5'">
                            <x-lucide-globe class="size-4 shrink-0 {{ $isActive ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-zinc-100' }}" />
                            <span x-show="!$store.sidebar?.collapsed" class="truncate">Search Console</span>
                        </a>
                    </li>
                    <li>
                        @php $isActive = request()->is('servers*'); @endphp
                        <a href="/servers"
                           :title="$store.sidebar?.collapsed ? 'Servers' : ''"
                           class="group flex items-center rounded-md font-medium text-[13px] transition-colors {{ $isActive ? 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-900 dark:text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' }}"
                           :class="$store.sidebar?.collapsed ? 'justify-center p-2' : 'gap-2.5 px-2.5 py-1.5'">
                            <x-lucide-server class="size-4 shrink-0 {{ $isActive ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-zinc-100' }}" />
                            <span x-show="!$store.sidebar?.collapsed" class="truncate">Servers</span>
                        </a>
                    </li>
                    <li>
                        @php $isActive = request()->is('users*'); @endphp
                        <a href="/users"
                           :title="$store.sidebar?.collapsed ? 'Users' : ''"
                           class="group flex items-center rounded-md font-medium text-[13px] transition-colors {{ $isActive ? 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-900 dark:text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' }}"
                           :class="$store.sidebar?.collapsed ? 'justify-center p-2' : 'gap-2.5 px-2.5 py-1.5'">
                            <x-lucide-users class="size-4 shrink-0 {{ $isActive ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-zinc-100' }}" />
                            <span x-show="!$store.sidebar?.collapsed" class="truncate">Users</span>
                        </a>
                    </li>
                    <li>
                        @php $isActive = request()->is('bulk-delete*'); @endphp
                        <a href="/bulk-delete"
                           :title="$store.sidebar?.collapsed ? 'Bulk Delete' : ''"
                           class="group flex items-center rounded-md font-medium text-[13px] transition-colors {{ $isActive ? 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-900 dark:text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' }}"
                           :class="$store.sidebar?.collapsed ? 'justify-center p-2' : 'gap-2.5 px-2.5 py-1.5'">
                            <x-lucide-trash-2 class="size-4 shrink-0 {{ $isActive ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-zinc-100' }}" />
                            <span x-show="!$store.sidebar?.collapsed" class="truncate">Bulk Delete</span>
                        </a>
                    </li>
                @endif
            </ul>
        </div>

        <!-- Sidebar Footer with Collapse/Expand Toggle -->
        <div class="border-t border-zinc-200 dark:border-zinc-800 p-2 shrink-0 bg-[#fafafa] dark:bg-[#121214] transition-colors flex items-center"
             :class="$store.sidebar?.collapsed ? 'justify-center' : 'justify-start px-2.5'">
            <button type="button"
                    @click="$store.sidebar?.toggle()"
                    class="p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 dark:text-zinc-500 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60 transition cursor-pointer select-none inline-flex items-center justify-center"
                    :title="$store.sidebar?.collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                    aria-label="Toggle sidebar collapse">
                <span class="inline-flex items-center justify-center transition-transform duration-200"
                      :class="$store.sidebar?.collapsed ? 'rotate-180' : ''">
                    <x-lucide-panel-left-close class="size-4 shrink-0" />
                </span>
            </button>
        </div>
    </div>
</aside>
