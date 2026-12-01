<div class="flex-1 min-w-0 w-full">
    <div class="flex items-center justify-between gap-3 mb-4">
        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 flex items-center">
            <span>Deployed Domains</span>
            <span class="text-xs font-normal text-zinc-500 dark:text-zinc-400 ml-1.5" x-text="`(${totalDeploymentsCount})`"></span>
        </h2>
        <div x-show="$store.auth.isAdmin && selectedDeploymentIds.length > 0" class="flex items-center gap-2">
            <button type="button"
                    @click="deleteSelectedDeploymentsPrompt()"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-medium rounded-md border border-red-200 dark:border-rose-900/40 text-red-700 dark:text-rose-300/90 bg-white dark:bg-zinc-900 hover:bg-red-50 dark:hover:bg-rose-950/40 transition cursor-pointer">
                <x-lucide-trash-2 class="size-3.5" />
                <span x-text="`Delete (${selectedDeploymentIds.length})`"></span>
            </button>
        </div>
    </div>

    <!-- Domain List Loading Skeleton -->
    <x-skeleton.domain-list-skeleton />

    <!-- Content (hidden during search / pagination fetch) -->
    <div x-show="!isFetchingDeployments">
        <!-- Empty State -->
        <template x-if="displayedDeployments.length === 0">
            <div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg p-12 text-center transition-colors">
                <div class="size-12 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center mx-auto mb-3 text-zinc-400 dark:text-zinc-500">
                    <x-lucide-globe class="size-6" />
                </div>
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">No domains deployed yet</h3>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 max-w-sm mx-auto">Get started by launching a new deployment from an archived website snapshot.</p>
                <button type="button"
                        @click="openModal()"
                        class="mt-4 inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-md text-white bg-zinc-900 hover:bg-zinc-800 border border-transparent dark:border-zinc-700/80 transition cursor-pointer shadow-sm">
                    <x-lucide-plus class="size-3.5" />
                    <span>New Deployment</span>
                </button>
            </div>
        </template>

        <!-- Table View -->
        <template x-if="displayedDeployments.length > 0">
            <x-dashboard.domain-table />
        </template>
    </div>

    <!-- Pagination Controls -->
    <template x-if="totalDeploymentsCount > 0">
        <div class="mt-3 flex flex-col sm:flex-row items-center justify-between gap-4 pt-2.5 border-t border-zinc-200 dark:border-zinc-800 text-xs text-zinc-600 dark:text-zinc-400">
            <!-- Count and Per Page selector -->
            <div class="flex items-center gap-3 w-full sm:w-auto justify-between sm:justify-start">
                <span>
                    Showing <span class="font-medium text-zinc-900 dark:text-zinc-100" x-text="paginationFrom"></span> to <span class="font-medium text-zinc-900 dark:text-zinc-100" x-text="paginationTo"></span> of <span class="font-medium text-zinc-900 dark:text-zinc-100" x-text="totalDeploymentsCount"></span> domains
                </span>
                <div class="flex items-center gap-1.5">
                    <span class="text-zinc-400 dark:text-zinc-500">Per page:</span>
                    <div class="relative" x-data="{ open: false }">
                        <button type="button"
                                @click="open = !open"
                                @click.away="open = false"
                                class="inline-flex items-center justify-between gap-1.5 h-7 px-2.5 text-xs font-medium border border-zinc-200 dark:border-zinc-800 rounded bg-white dark:bg-[#18181b] text-zinc-700 dark:text-zinc-300 hover:bg-zinc-50 dark:hover:bg-zinc-800 outline-none focus:outline-none transition cursor-pointer">
                            <span class="font-medium text-zinc-900 dark:text-zinc-100" x-text="perPage"></span>
                            <x-lucide-chevron-down class="size-3 text-zinc-400 dark:text-zinc-500 transition-transform duration-200" ::class="open ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="open"
                             x-transition.opacity
                             style="display: none;"
                             class="absolute left-0 bottom-full mb-1 z-50 w-20 rounded-md bg-white dark:bg-[#18181b] py-1 border border-zinc-200 dark:border-zinc-800 shadow-lg text-xs focus:outline-none"
                             role="menu">
                            <template x-for="val in [20, 30, 50]" :key="'domain-opt-'+val">
                                <button type="button"
                                        @click="changePerPage(val); open = false;"
                                        class="flex items-center justify-between w-full px-2.5 py-1.5 text-left text-xs text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                                        :class="perPage === val ? 'bg-zinc-50 dark:bg-zinc-800/60 font-semibold text-zinc-900 dark:text-zinc-100' : ''"
                                        role="menuitem">
                                    <span x-text="val"></span>
                                    <x-lucide-check x-show="perPage === val" class="size-3 text-zinc-900 dark:text-zinc-100" />
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Page Buttons -->
            <div class="flex items-center gap-1.5" x-show="totalPages > 1">
                <button type="button"
                        @click="prevPage()"
                        :disabled="currentPage === 1"
                        :class="currentPage === 1 ? 'opacity-40 cursor-not-allowed text-zinc-400 dark:text-zinc-600' : 'hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300 cursor-pointer'"
                        class="px-2.5 py-1 rounded border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-[#18181b] inline-flex items-center gap-1 transition">
                    <x-lucide-chevron-left class="size-3.5" />
                    <span>Prev</span>
                </button>

                <div class="flex items-center gap-1">
                    <template x-for="(p, idx) in visiblePages" :key="'p-'+idx+'-'+p">
                        <div>
                            <template x-if="p === '...'">
                                <span class="min-w-[28px] h-7 px-1 text-xs text-zinc-400 dark:text-zinc-500 flex items-center justify-center select-none font-medium">…</span>
                            </template>
                            <template x-if="p !== '...'">
                                <button type="button"
                                        @click="goToPage(p)"
                                        :class="p === currentPage ? 'bg-zinc-900 text-white border-zinc-900 dark:bg-zinc-800 dark:border-zinc-700/80 dark:text-zinc-100' : 'bg-white dark:bg-[#18181b] text-zinc-700 dark:text-zinc-300 hover:bg-zinc-50 dark:hover:bg-zinc-800 border-zinc-200 dark:border-zinc-800'"
                                        class="min-w-[28px] h-7 px-2 rounded border text-xs font-medium transition cursor-pointer flex items-center justify-center"
                                        x-text="p">
                                </button>
                            </template>
                        </div>
                    </template>
                </div>

                <button type="button"
                        @click="nextPage()"
                        :disabled="currentPage === totalPages"
                        :class="currentPage === totalPages ? 'opacity-40 cursor-not-allowed text-zinc-400 dark:text-zinc-600' : 'hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300 cursor-pointer'"
                        class="px-2.5 py-1 rounded border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-[#18181b] inline-flex items-center gap-1 transition">
                    <span>Next</span>
                    <x-lucide-chevron-right class="size-3.5" />
                </button>
            </div>
        </div>
    </template>
</div>
