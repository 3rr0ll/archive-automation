<div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg transition-colors">
    <!-- Empty State (No accounts in database) -->
    <template x-if="accounts.length === 0">
        <div class="p-12 text-center">
            <div class="size-12 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center mx-auto mb-3 text-zinc-400 dark:text-zinc-500">
                <x-lucide-globe class="size-6" />
            </div>
            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">No Google account connected</h3>
            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 max-w-sm mx-auto">
                Connect your Google account with OAuth to automatically manage and verify domains in Search Console.
            </p>
            <a href="{{ route('google.redirect') }}"
               class="mt-4 h-8 inline-flex items-center gap-1.5 px-3 text-xs font-medium rounded-md text-white bg-zinc-900 hover:bg-zinc-800 border border-transparent dark:border-zinc-700/80 transition cursor-pointer shadow-sm">
                <x-lucide-log-in class="size-3.5" />
                <span>Connect with Google (OAuth)</span>
            </a>
        </div>
    </template>

    <!-- Filtered Empty State (No match for search) -->
    <template x-if="accounts.length > 0 && filteredAccounts.length === 0">
        <div class="p-12 text-center">
            <div class="size-10 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center mx-auto mb-3 text-zinc-400 dark:text-zinc-500">
                <x-lucide-search class="size-5" />
            </div>
            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">No matching accounts found</h3>
            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">Try adjusting your search terms or status filters.</p>
        </div>
    </template>

    <!-- Table -->
    <template x-if="filteredAccounts.length > 0">
        <div class="overflow-x-auto sm:overflow-visible">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50/80 dark:bg-zinc-900/50 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                        <th class="px-4 py-2 rounded-tl-lg">Account</th>
                        <th class="px-4 py-2">Client Email</th>
                        <th class="hidden md:table-cell px-4 py-2">Owner</th>
                        <th class="px-4 py-2">Status</th>
                        <th class="px-4 py-2">Properties</th>
                        <th class="hidden sm:table-cell px-4 py-2">Added</th>
                        <th class="px-4 py-2 text-right rounded-tr-lg">Actions</th>
                    </tr>
                </thead>
                <tbody class="text-xs">
                    <template x-for="(account, index) in filteredAccounts" :key="account.id">
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition-colors"
                            :class="index < filteredAccounts.length - 1 ? 'border-b border-zinc-200 dark:border-zinc-800' : ''"
                            x-data="{ open: false }">
                            <!-- Account Name -->
                            <td class="px-4 py-2.5 align-middle whitespace-nowrap"
                                :class="index === filteredAccounts.length - 1 ? 'rounded-bl-lg' : ''">
                                <div class="flex items-center gap-2 min-w-0">
                                    <x-lucide-globe class="size-3.5 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                    <span class="font-medium text-zinc-900 dark:text-zinc-100 truncate max-w-[200px]" x-text="account.name"></span>
                                </div>
                            </td>

                            <!-- Client Email -->
                            <td class="px-4 py-2.5 align-middle whitespace-nowrap font-mono text-[11px] text-zinc-600 dark:text-zinc-400">
                                <span class="truncate block max-w-[260px]" x-text="account.client_email"></span>
                            </td>

                            <!-- Owner -->
                            <td class="hidden md:table-cell px-4 py-2.5 align-middle whitespace-nowrap text-zinc-600 dark:text-zinc-400"
                                x-text="account.owner_email || '—'"></td>

                            <!-- Status -->
                            <td class="px-4 py-2.5 align-middle whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium border"
                                      :class="account.is_active
                                          ? 'bg-zinc-50 dark:bg-zinc-800/60 text-zinc-700 dark:text-zinc-300 border-zinc-200 dark:border-zinc-700'
                                          : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400 border-zinc-200 dark:border-zinc-700'">
                                    <span class="size-1.5 rounded-full" :class="account.is_active ? 'bg-emerald-500' : 'bg-zinc-400 dark:bg-zinc-500'"></span>
                                    <span x-text="account.is_active ? 'Active' : 'Inactive'"></span>
                                </span>
                            </td>

                            <!-- Properties Count -->
                            <td class="px-4 py-2.5 align-middle whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 font-mono text-[11px]"
                                      :class="propertyUsageClass(account)"
                                      :title="propertyUsageTitle(account)">
                                    <x-lucide-refresh-cw x-show="syncingId === account.id || isSyncing"
                                                         style="display: none;"
                                                         class="size-3 animate-spin text-zinc-400 dark:text-zinc-500" />
                                    <span x-text="formatPropertyUsage(account)"></span>
                                </span>
                            </td>

                            <!-- Added -->
                            <td class="hidden sm:table-cell px-4 py-2.5 align-middle whitespace-nowrap text-zinc-500 dark:text-zinc-400"
                                x-text="formatDate(account.created_at)"></td>

                            <!-- Actions -->
                            <td class="px-4 py-2.5 align-middle whitespace-nowrap text-right"
                                :class="index === filteredAccounts.length - 1 ? 'rounded-br-lg' : ''">
                                <div class="relative inline-block">
                                    <button type="button"
                                            @click="open = !open"
                                            @click.away="open = false"
                                            class="text-zinc-400 hover:text-zinc-600 dark:text-zinc-500 dark:hover:text-zinc-300 focus:outline-none rounded p-1 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors cursor-pointer"
                                            title="Actions">
                                        <x-lucide-ellipsis-vertical class="size-4" />
                                    </button>
                                    <div x-show="open"
                                         x-transition.opacity
                                         style="display: none;"
                                         class="absolute right-0 z-50 w-44 rounded-md bg-white dark:bg-[#18181b] py-1 border border-zinc-200 dark:border-zinc-800 shadow-lg text-xs text-left focus:outline-none"
                                         :class="filteredAccounts.length > 1 && index === filteredAccounts.length - 1 ? 'bottom-full mb-1 origin-bottom-right' : 'top-full mt-1 origin-top-right'"
                                         role="menu">
                                        <button type="button"
                                                @click="syncAccount(account); open = false;"
                                                :disabled="syncingId === account.id || isSyncing"
                                                class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer disabled:opacity-50"
                                                role="menuitem">
                                            <x-lucide-refresh-cw class="size-3.5 text-zinc-400 dark:text-zinc-500" ::class="syncingId === account.id ? 'animate-spin' : ''" />
                                            <span x-text="syncingId === account.id ? 'Syncing...' : 'Sync Count'"></span>
                                        </button>

                                        <button type="button"
                                                @click="testAccount(account); open = false;"
                                                :disabled="testingId === account.id"
                                                class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer disabled:opacity-50"
                                                role="menuitem">
                                            <x-lucide-activity class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                                            <span x-text="testingId === account.id ? 'Testing...' : 'Test Connection'"></span>
                                        </button>

                                        <template x-if="!account.is_active">
                                            <button type="button"
                                                    @click="activateAccount(account); open = false;"
                                                    :disabled="activatingId === account.id"
                                                    class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 cursor-pointer disabled:opacity-50"
                                                    role="menuitem">
                                                <x-lucide-check class="size-3.5" />
                                                <span x-text="activatingId === account.id ? 'Activating...' : 'Set Active'"></span>
                                            </button>
                                        </template>

                                        <button type="button"
                                                @click="deleteAccount(account); open = false;"
                                                class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-red-600 dark:text-rose-300/90 hover:bg-red-50 dark:hover:bg-rose-950/30 cursor-pointer"
                                                role="menuitem">
                                            <x-lucide-trash-2 class="size-3.5 text-red-500 dark:text-rose-400" />
                                            <span>Delete</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </template>
</div>
