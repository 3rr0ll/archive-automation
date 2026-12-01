<div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg transition-colors">
    <!-- Empty State (No deployments matching search) -->
    <template x-if="filteredFound.length === 0">
        <div class="px-6 py-12 text-center text-zinc-500 dark:text-zinc-400 text-sm">
            <div class="flex flex-col items-center justify-center">
                <div class="size-10 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center mb-3 text-zinc-400 dark:text-zinc-500">
                    <x-lucide-globe class="size-5" />
                </div>
                <span class="font-medium text-zinc-900 dark:text-zinc-100">No matching deployments found</span>
                <span class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">None of the searched domains match existing deployments.</span>
            </div>
        </div>
    </template>

    <!-- Results Table -->
    <template x-if="filteredFound.length > 0">
        <div class="overflow-x-auto sm:overflow-visible">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50/80 dark:bg-zinc-900/50 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                        <th class="w-10 pl-4 pr-2 py-2 text-center rounded-tl-lg">
                            <input type="checkbox"
                                   :checked="allFoundSelected"
                                   @change="toggleSelectAll()"
                                   class="rounded border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 checked:bg-current dark:checked:bg-current checked:border-transparent text-zinc-900 dark:text-zinc-500 focus:ring-zinc-500 cursor-pointer"
                                   title="Select all">
                        </th>
                        <th class="px-4 py-2">
                            <span>Domain</span>
                            <span class="ml-1 font-normal normal-case text-zinc-400 dark:text-zinc-500" x-show="selectedIds.length > 0" x-text="`(${selectedIds.length} selected)`"></span>
                        </th>
                        <th class="px-4 py-2">Server</th>
                        <th class="hidden md:table-cell px-4 py-2">Source / Deployed</th>
                        <th class="px-4 py-2">Status</th>
                        <th class="px-4 py-2 text-right rounded-tr-lg">Actions</th>
                    </tr>
                </thead>
                <tbody class="text-xs">
                    <template x-for="(item, index) in paginatedFound" :key="item.id">
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition-colors"
                            :class="index < paginatedFound.length - 1 ? 'border-b border-zinc-200 dark:border-zinc-800' : ''"
                            x-data="{ open: false }">
                            <!-- Checkbox -->
                            <td class="pl-4 pr-2 py-2 text-center align-middle">
                                <input type="checkbox"
                                       :disabled="item.status === 'processing'"
                                       :checked="selectedIds.includes(item.id)"
                                       @change="toggleSelection(item.id)"
                                       class="rounded border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 checked:bg-current dark:checked:bg-current checked:border-transparent text-zinc-900 dark:text-zinc-500 focus:ring-zinc-500 disabled:opacity-40 cursor-pointer">
                            </td>

                            <!-- Domain -->
                            <td class="px-4 py-2 align-middle whitespace-nowrap max-w-[260px]">
                                <template x-if="item.source === 'runcloud'">
                                    <span class="font-medium text-zinc-900 dark:text-zinc-100 truncate block" x-text="item.domain"></span>
                                </template>
                                <template x-if="item.source !== 'runcloud'">
                                    <a :href="`/deployments/${item.hash || item.id}/logs`"
                                       class="font-medium text-zinc-900 dark:text-zinc-100 hover:underline truncate block"
                                       x-text="item.domain"></a>
                                </template>
                            </td>

                            <!-- Server -->
                            <td class="px-4 py-2 align-middle whitespace-nowrap text-zinc-600 dark:text-zinc-300">
                                <div class="flex items-center gap-1.5" x-show="item.server">
                                    <x-lucide-server class="size-3.5 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                    <span class="truncate max-w-[160px]" x-text="item.server?.name"></span>
                                </div>
                                <span x-show="!item.server" class="text-zinc-400 dark:text-zinc-500">—</span>
                            </td>

                            <!-- Source / Deployed -->
                            <td class="hidden md:table-cell px-4 py-2 align-middle whitespace-nowrap text-zinc-500 dark:text-zinc-400">
                                <template x-if="item.source === 'runcloud'">
                                    <span>RunCloud Direct</span>
                                </template>
                                <template x-if="item.source !== 'runcloud'">
                                    <span x-text="formatDate(item.created_at)"></span>
                                </template>
                            </td>

                            <!-- Status -->
                            <td class="px-4 py-2 align-middle whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium capitalize border"
                                      :class="{
                                          'bg-zinc-50 dark:bg-zinc-800/60 text-zinc-700 dark:text-zinc-300 border-zinc-200 dark:border-zinc-700': item.status === 'completed',
                                          'bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 border-zinc-200 dark:border-zinc-700': item.status === 'pending' || item.status === 'runcloud',
                                          'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border-blue-200/60 dark:border-blue-800/60': item.status === 'processing',
                                          'bg-red-50 dark:bg-rose-950/40 text-red-700 dark:text-rose-300/90 border-red-200/60 dark:border-rose-900/40': item.status === 'failed'
                                      }">
                                    <span class="size-1.5 rounded-full"
                                          :class="{
                                              'bg-emerald-500': item.status === 'completed',
                                              'bg-zinc-400': item.status === 'pending' || item.status === 'runcloud',
                                              'bg-blue-500 animate-pulse': item.status === 'processing',
                                              'bg-red-500': item.status === 'failed'
                                          }"></span>
                                    <span x-text="item.status === 'runcloud' ? 'RunCloud App' : item.status"></span>
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-2 align-middle whitespace-nowrap text-right">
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
                                         class="absolute right-0 z-50 w-40 rounded-md bg-white dark:bg-[#18181b] py-1 border border-zinc-200 dark:border-zinc-800 shadow-lg text-xs text-left focus:outline-none"
                                         :class="paginatedFound.length > 1 && index === paginatedFound.length - 1 ? 'bottom-full mb-1 origin-bottom-right' : 'top-full mt-1 origin-top-right'"
                                         role="menu">
                                        <template x-if="item.source !== 'runcloud'">
                                            <a :href="`/deployments/${item.hash || item.id}/logs`"
                                               class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                                               role="menuitem">
                                                <x-lucide-file-text class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                                                <span>View Logs</span>
                                            </a>
                                        </template>
                                        <a :href="`https://${item.domain}`"
                                           target="_blank"
                                           rel="noopener"
                                           class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                                           role="menuitem">
                                            <x-lucide-external-link class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                                            <span>Visit Site</span>
                                        </a>
                                        <template x-if="item.status !== 'processing'">
                                            <div>
                                                <div class="border-t border-zinc-100 dark:border-zinc-800 my-1"></div>
                                                <button type="button"
                                                        @click="confirmDeleteSingle(item); open = false;"
                                                        class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-red-600 dark:text-rose-400 hover:bg-red-50 dark:hover:bg-rose-950/30 cursor-pointer"
                                                        role="menuitem">
                                                    <x-lucide-trash-2 class="size-3.5 text-red-500 dark:text-rose-400" />
                                                    <span>Delete</span>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </template>

    <!-- Pagination Footer -->
    <div x-show="filteredFound.length > 0" class="px-4 py-2.5 border-t border-zinc-200 dark:border-zinc-800 flex flex-col sm:flex-row items-center justify-between gap-4 bg-zinc-50/50 dark:bg-zinc-900/50 rounded-b-lg">
        <div class="text-xs text-zinc-500 dark:text-zinc-400">
            Showing <span class="font-medium text-zinc-900 dark:text-zinc-100" x-text="((currentPage - 1) * perPage) + 1"></span>
            to <span class="font-medium text-zinc-900 dark:text-zinc-100" x-text="Math.min(currentPage * perPage, filteredFound.length)"></span>
            of <span class="font-medium text-zinc-900 dark:text-zinc-100" x-text="filteredFound.length"></span> deployments
        </div>

        <div class="flex items-center gap-1.5">
            <button type="button"
                    @click="prevPage()"
                    :disabled="currentPage === 1"
                    class="inline-flex items-center px-2.5 py-1 border border-zinc-200 dark:border-zinc-800 text-xs font-medium rounded text-zinc-700 dark:text-zinc-300 bg-white dark:bg-[#18181b] hover:bg-zinc-50 dark:hover:bg-zinc-800 disabled:opacity-40 transition cursor-pointer">
                <x-lucide-chevron-left class="size-3.5 mr-1" />
                <span>Prev</span>
            </button>
            <span class="text-xs text-zinc-500 dark:text-zinc-400 px-1.5">
                Page <span x-text="currentPage"></span> of <span x-text="totalPages"></span>
            </span>
            <button type="button"
                    @click="nextPage()"
                    :disabled="currentPage === totalPages"
                    class="inline-flex items-center px-2.5 py-1 border border-zinc-200 dark:border-zinc-800 text-xs font-medium rounded text-zinc-700 dark:text-zinc-300 bg-white dark:bg-[#18181b] hover:bg-zinc-50 dark:hover:bg-zinc-800 disabled:opacity-40 transition cursor-pointer">
                <span>Next</span>
                <x-lucide-chevron-right class="size-3.5 ml-1" />
            </button>
        </div>
    </div>
</div>
