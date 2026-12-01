<div>
    <div class="flex items-center justify-between gap-3 mb-4">
        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 flex items-center">
            <span>Queue</span>
            <span class="text-xs font-normal text-zinc-500 dark:text-zinc-400 ml-1.5" x-text="`(${queueItems.length})`"></span>
        </h2>
    </div>

    <div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg overflow-hidden transition-colors">
        <div class="flex items-center justify-between px-4 py-2.5 border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50/80 dark:bg-zinc-900/50 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
            <span>Domain</span>
            <span>Step</span>
        </div>

        <template x-if="queueItems.length === 0">
            <div class="px-4 py-8 text-center">
                <x-lucide-check-circle-2 class="size-5 text-zinc-300 dark:text-zinc-600 mx-auto mb-2" />
                <p class="text-xs text-zinc-600 dark:text-zinc-400 font-medium">All queues are clear</p>
                <p class="text-[11px] text-zinc-400 dark:text-zinc-500 mt-0.5">No deployments running</p>
            </div>
        </template>

        <ul class="divide-y divide-zinc-200 dark:divide-zinc-800 text-xs" x-show="queueItems.length > 0">
            <template x-for="item in queueItems" :key="item.id || item.domain">
                <li class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition cursor-pointer"
                    @click="if (item.id) window.location.href = '/deployments/' + (item.hash || item.id) + '/logs'">
                    <div class="flex items-center gap-2.5 text-zinc-900 dark:text-zinc-100 min-w-0">
                        <!-- Circular Progress Bar -->
                        <div class="relative size-4 flex items-center justify-center shrink-0">
                            <svg class="size-4 -rotate-90 transform" viewBox="0 0 36 36">
                                <!-- Background Track -->
                                <path class="text-zinc-200 dark:text-zinc-800" stroke-width="4" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                                <!-- Progress Indicator -->
                                <path class="text-zinc-900 dark:text-zinc-100 transition-all duration-1000 ease-out"
                                      :stroke-dasharray="`${getDeploymentProgress(item)}, 100`"
                                      stroke-width="4"
                                      stroke-linecap="round"
                                      stroke="currentColor"
                                      fill="none"
                                      d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                            </svg>
                        </div>
                        <span class="truncate font-medium" x-text="item.domain"></span>
                    </div>
                    <span class="text-[11px] text-zinc-500 dark:text-zinc-400 shrink-0 text-right capitalize" x-text="getStepLabel(item.current_step)"></span>
                </li>
            </template>
        </ul>
    </div>
</div>
