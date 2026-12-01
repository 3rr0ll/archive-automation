<div>
    <div class="flex items-center justify-between gap-3 mb-4">
        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 flex items-center">
            <span>Failed Domains</span>
            <span class="text-xs font-normal text-zinc-500 dark:text-zinc-400 ml-1.5" x-text="`(${failedDeployments.length})`"></span>
        </h2>
    </div>

    <div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg overflow-hidden transition-colors">
        <div class="flex items-center justify-between px-4 py-2.5 border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50/80 dark:bg-zinc-900/50 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
            <span>Domain</span>
            <span>Status</span>
        </div>

        <template x-if="failedDeployments.length === 0">
            <div class="px-4 py-8 text-center">
                <div class="size-7 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mx-auto mb-2 border border-emerald-100 dark:border-emerald-800/60">
                    <x-lucide-check class="size-3.5" />
                </div>
                <p class="text-xs font-medium text-zinc-600 dark:text-zinc-400">No failed automations</p>
                <p class="text-[11px] text-zinc-400 dark:text-zinc-500 mt-0.5">All deployment tasks succeeded</p>
            </div>
        </template>

        <template x-if="failedDeployments.length > 0">
            <ul class="max-h-64 overflow-y-auto overflow-x-hidden divide-y divide-zinc-200 dark:divide-zinc-800 text-xs">
                <template x-for="item in failedDeployments" :key="item.id">
                    <li class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition cursor-pointer"
                        @click="window.location.href = '/deployments/' + (item.hash || item.id) + '/logs'">
                        <div class="min-w-0">
                            <p class="font-medium text-zinc-900 dark:text-zinc-100 truncate" x-text="item.domain"></p>
                            <p class="text-[11px] text-zinc-400 dark:text-zinc-500 mt-0.5" x-text="formatDate(item.created_at)"></p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium bg-red-50 dark:bg-rose-950/40 text-red-700 dark:text-rose-300/90 border border-red-200 dark:border-rose-900/40">
                                <span class="size-1.5 rounded-full bg-red-500"></span>
                                Failed
                            </span>
                            <button x-show="$store.auth.isAdmin"
                                    type="button"
                                    @click.stop="deleteDeploymentPrompt(item)"
                                    class="p-1.5 text-zinc-400 hover:text-red-600 dark:hover:text-rose-400 transition rounded-md border border-zinc-200 dark:border-zinc-800 hover:bg-red-50 dark:hover:bg-rose-950/30 cursor-pointer"
                                    title="Delete deployment and RunCloud app">
                                <x-lucide-trash-2 class="size-3.5" />
                            </button>
                        </div>
                    </li>
                </template>
            </ul>
        </template>
    </div>
</div>
