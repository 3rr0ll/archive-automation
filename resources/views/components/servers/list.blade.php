<div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg transition-colors">
    <div class="overflow-x-auto sm:overflow-visible">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50/80 dark:bg-zinc-900/50 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                    <th class="px-4 py-2 rounded-tl-lg">Server</th>
                    <th class="px-4 py-2">IP Address</th>
                    <th class="px-4 py-2">Storage</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="hidden sm:table-cell px-4 py-2">Added</th>
                    <th class="px-4 py-2 text-right rounded-tr-lg">Actions</th>
                </tr>
            </thead>
            <tbody class="text-xs">
                <template x-for="(item, index) in filteredItems" :key="item.id">
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition-colors"
                        :class="index < filteredItems.length - 1 ? 'border-b border-zinc-200 dark:border-zinc-800' : ''"
                        x-data="{ open: false }"
                        x-init="if (!storages[item.server_id]) loadStorage(item.server_id)">
                        <!-- Server Name -->
                        <td class="px-4 py-2.5 align-middle whitespace-nowrap"
                            :class="index === filteredItems.length - 1 ? 'rounded-bl-lg' : ''">
                            <div class="flex items-center gap-2 min-w-0">
                                <x-lucide-server class="size-3.5 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                <span class="font-medium text-zinc-900 dark:text-zinc-100 truncate max-w-[200px]" x-text="item.name"></span>
                            </div>
                        </td>

                        <!-- IP Address -->
                        <td class="px-4 py-2 align-middle whitespace-nowrap font-mono text-[11px] text-zinc-700 dark:text-zinc-300"
                            x-text="item.ip_address"></td>

                        <!-- Storage -->
                        <td class="px-4 py-2.5 align-middle whitespace-nowrap">
                            <template x-if="!storages[item.server_id] || storages[item.server_id].loading">
                                <div class="flex items-center gap-2">
                                    <span class="w-16 h-1.5 rounded-full bg-zinc-200 dark:bg-zinc-800 animate-pulse"></span>
                                    <span class="text-[11px] text-zinc-400 dark:text-zinc-500 animate-pulse">Loading…</span>
                                </div>
                            </template>

                            <template x-if="storages[item.server_id] && !storages[item.server_id].loading && !storages[item.server_id].error">
                                <div class="flex items-center gap-2 font-mono text-[11px]"
                                     :title="`${formatBytes(storages[item.server_id].available)} free`">
                                    <span class="w-16 h-1.5 rounded-full bg-zinc-200 dark:bg-zinc-800 overflow-hidden shrink-0">
                                        <span class="block h-full rounded-full"
                                              :class="storages[item.server_id].percent >= 90 ? 'bg-red-500' : (storages[item.server_id].percent >= 75 ? 'bg-amber-500' : 'bg-emerald-500')"
                                              :style="`width: ${storages[item.server_id].percent}%`"></span>
                                    </span>
                                    <span class="text-zinc-700 dark:text-zinc-300"
                                          x-text="`${formatBytes(storages[item.server_id].used)} / ${formatBytes(storages[item.server_id].total)} (${storages[item.server_id].percent}%)`"></span>
                                </div>
                            </template>

                            <template x-if="storages[item.server_id] && storages[item.server_id].error">
                                <button type="button"
                                        @click="loadStorage(item.server_id, true)"
                                        class="text-[11px] font-medium text-red-500 dark:text-red-400 hover:underline cursor-pointer"
                                        :title="storages[item.server_id].error + ' (click to retry)'">
                                    Storage unavailable
                                </button>
                            </template>
                        </td>

                        <!-- Status -->
                        <td class="px-4 py-2.5 align-middle whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium border"
                                  :class="item.is_active
                                      ? 'bg-zinc-50 dark:bg-zinc-800/60 text-zinc-700 dark:text-zinc-300 border-zinc-200 dark:border-zinc-700'
                                      : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400 border-zinc-200 dark:border-zinc-700'">
                                <span class="size-1.5 rounded-full" :class="item.is_active ? 'bg-emerald-500' : 'bg-zinc-400 dark:bg-zinc-500'"></span>
                                <span x-text="item.is_active ? 'Active' : 'Inactive'"></span>
                            </span>
                        </td>

                        <!-- Added -->
                        <td class="hidden sm:table-cell px-4 py-2.5 align-middle whitespace-nowrap text-zinc-500 dark:text-zinc-400"
                            x-text="formatDate(item.created_at)"></td>

                        <!-- Actions -->
                        <td class="px-4 py-2.5 align-middle whitespace-nowrap text-right"
                            :class="index === filteredItems.length - 1 ? 'rounded-br-lg' : ''">
                            <div class="inline-flex items-center justify-end gap-2">
                                <span x-show="syncingWebsitesId === item.id" x-cloak role="status" class="text-[11px] text-zinc-500 dark:text-zinc-400">
                                    Syncing…
                                </span>

                                <div class="relative">
                                    <button type="button"
                                            @click="open = !open"
                                            @click.away="open = false"
                                            class="text-zinc-400 hover:text-zinc-600 dark:text-zinc-500 dark:hover:text-zinc-300 focus:outline-none rounded p-1 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors cursor-pointer">
                                        <x-lucide-ellipsis-vertical class="size-4" />
                                    </button>
                                    <div x-show="open"
                                         x-transition.opacity
                                         style="display: none;"
                                         class="absolute right-0 z-50 w-44 rounded-md bg-white dark:bg-[#18181b] py-1 border border-zinc-200 dark:border-zinc-800 focus:outline-none shadow-lg text-xs text-left"
                                         :class="filteredItems.length > 1 && index === filteredItems.length - 1 ? 'bottom-full mb-1 origin-bottom-right' : 'top-full mt-1 origin-top-right'"
                                         role="menu">
                                        <button type="button"
                                                @click="copyText(item.ip_address, 'IP Address'); open = false;"
                                                class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                                                role="menuitem">
                                            <x-lucide-copy class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                                            <span>Copy Server IP</span>
                                        </button>
                                        <button type="button"
                                                @click="copyText(String(item.server_id), 'Server ID'); open = false;"
                                                class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                                                role="menuitem">
                                            <x-lucide-hash class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                                            <span>Copy Server ID</span>
                                        </button>
                                        <button type="button"
                                                @click="copyText(item.name, 'Server Name'); open = false;"
                                                class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                                                role="menuitem">
                                            <x-lucide-copy class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                                            <span>Copy Name</span>
                                        </button>
                                        <div class="border-t border-zinc-100 dark:border-zinc-800 my-1"></div>
                                        <button type="button"
                                                @click="syncWebsites(item); open = false"
                                                :disabled="syncingWebsitesId !== null"
                                                class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                                role="menuitem">
                                            <x-lucide-refresh-cw class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                                            <span>Sync websites</span>
                                        </button>
                                        <button type="button"
                                                @click="toggleActive(item); open = false;"
                                                class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                                                role="menuitem">
                                            <x-lucide-power class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                                            <span x-text="item.is_active ? 'Set Inactive' : 'Set Active'"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                </template>

                <!-- Empty State -->
                <template x-if="filteredItems.length === 0">
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-zinc-500 dark:text-zinc-400 text-sm">
                            <div class="flex flex-col items-center justify-center">
                                <div class="size-10 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center mb-3">
                                    <x-lucide-server class="size-5 text-zinc-400 dark:text-zinc-500" />
                                </div>
                                <span class="font-medium text-zinc-700 dark:text-zinc-200 mb-1">No servers found</span>
                                <span class="text-xs text-zinc-400 dark:text-zinc-500" x-text="searchQuery ? 'Try adjusting your search or filters.' : 'Sync servers from RunCloud using the button above.'"></span>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</div>
