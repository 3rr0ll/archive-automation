<div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg overflow-hidden transition-colors">
    <div class="overflow-auto max-h-[calc(100vh-17.5rem)]">
        <table class="w-full text-left border-collapse">
            <thead class="sticky top-0 z-10 bg-zinc-50 dark:bg-zinc-900">
                <tr class="border-b border-zinc-200 dark:border-zinc-800 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                    <th x-show="$store.auth.isAdmin" class="w-10 pl-4 pr-2 py-2 text-center">
                        <input type="checkbox"
                               :checked="allVisibleDeploymentsSelected"
                               @change="toggleVisibleDeploymentSelection()"
                               class="rounded border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 checked:bg-current dark:checked:bg-current checked:border-transparent text-zinc-900 dark:text-zinc-500 focus:ring-zinc-500 cursor-pointer"
                               title="Select page">
                    </th>
                    <th class="px-4 py-2">Domain</th>
                    <th class="px-4 py-2">Server</th>
                    <th class="px-4 py-2">Version</th>
                    <th class="px-4 py-2">Deployed</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="px-4 py-2 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800 text-xs">
                <template x-for="item in displayedDeployments" :key="'table-' + item.id">
                    <tr @click="window.location.href = '/deployments/' + (item.hash || item.id) + '/logs'"
                        class="hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition cursor-pointer">
                        <!-- Admin Select Checkbox -->
                        <td x-show="$store.auth.isAdmin" class="pl-4 pr-2 py-1.5 text-center align-middle" @click.stop>
                            <input x-show="item.status !== 'processing'"
                                   type="checkbox"
                                   :checked="selectedDeploymentIds.includes(item.id)"
                                   @change="toggleDeploymentSelection(item.id)"
                                   class="rounded border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 checked:bg-current dark:checked:bg-current checked:border-transparent text-zinc-900 dark:text-zinc-500 focus:ring-zinc-500 cursor-pointer"
                                   title="Select deployment">
                        </td>

                        <!-- Domain -->
                        <td class="px-4 py-1.5 align-middle max-w-[260px]">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="font-medium text-zinc-900 dark:text-zinc-100 truncate" x-text="item.domain"></span>
                                <x-dashboard.subfolder-badge />
                            </div>
                        </td>

                        <!-- Server -->
                        <td class="px-4 py-1.5 align-middle whitespace-nowrap text-zinc-600 dark:text-zinc-300">
                            <div class="flex items-center gap-1.5">
                                <x-lucide-history x-show="item.deployment_type === 'redirect'" class="size-3.5 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                <x-lucide-server x-show="item.deployment_type !== 'redirect'" class="size-3.5 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                <span class="truncate max-w-[160px]"
                                      x-text="item.deployment_type === 'redirect' ? 'Historical DNS' : (item.server ? item.server.name : 'Unknown server')"></span>
                            </div>
                        </td>

                        <!-- Version -->
                        <td class="px-4 py-1.5 align-middle whitespace-nowrap font-mono text-[11px] text-zinc-500 dark:text-zinc-400"
                            x-text="item.version || '—'"></td>

                        <!-- Deployed -->
                        <td class="px-4 py-1.5 align-middle whitespace-nowrap text-zinc-500 dark:text-zinc-400"
                            x-text="formatDate(item.created_at)"></td>

                        <!-- Status -->
                        <td class="px-4 py-1.5 align-middle whitespace-nowrap">
                            <template x-if="isItemActive(item)">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium bg-zinc-100 dark:bg-zinc-800 text-zinc-800 dark:text-zinc-200 border border-zinc-200 dark:border-zinc-700">
                                    <span class="size-1.5 rounded-full bg-zinc-900 dark:bg-zinc-100 animate-pulse"></span>
                                    In Progress
                                </span>
                            </template>
                            <template x-if="!isItemActive(item)">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium bg-zinc-50 dark:bg-zinc-800/60 text-zinc-700 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-700">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                    Active
                                </span>
                            </template>
                        </td>

                        <!-- Actions -->
                        <td class="px-4 py-1.5 align-middle whitespace-nowrap text-right" @click.stop>
                            <div class="inline-flex items-center justify-end gap-1">
                                <a :href="'https://' + item.domain"
                                   target="_blank"
                                   rel="noopener"
                                   class="p-1 text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 transition rounded border border-zinc-200 dark:border-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-800"
                                   title="Visit website">
                                    <x-lucide-external-link class="size-3.5" />
                                </a>
                                <button x-show="$store.auth.isAdmin && item.status !== 'processing'"
                                        type="button"
                                        @click="deleteDeploymentPrompt(item)"
                                        class="p-1 text-zinc-400 hover:text-red-600 dark:hover:text-rose-400 transition rounded border border-zinc-200 dark:border-zinc-800 hover:bg-red-50 dark:hover:bg-rose-950/30 cursor-pointer"
                                        title="Delete deployment and RunCloud app">
                                    <x-lucide-trash-2 class="size-3.5" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</div>
