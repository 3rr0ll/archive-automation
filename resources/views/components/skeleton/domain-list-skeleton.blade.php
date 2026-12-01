<!-- Domain Table Loading Skeleton -->
<div x-show="isFetchingDeployments" class="animate-pulse select-none" aria-hidden="true">
    <div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg overflow-hidden transition-colors">
        <div class="overflow-hidden h-[calc(100vh-17.5rem)]">
            <table class="w-full text-left border-collapse">
                <thead class="bg-zinc-50 dark:bg-zinc-900 border-b border-zinc-200 dark:border-zinc-800">
                    <tr>
                        <th class="px-4 py-2.5"><div class="h-3 w-16 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div></th>
                        <th class="px-4 py-2.5"><div class="h-3 w-14 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div></th>
                        <th class="px-4 py-2.5"><div class="h-3 w-14 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div></th>
                        <th class="px-4 py-2.5"><div class="h-3 w-16 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div></th>
                        <th class="px-4 py-2.5"><div class="h-3 w-12 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div></th>
                        <th class="px-4 py-2.5 text-right"><div class="h-3 w-14 bg-zinc-200/80 dark:bg-zinc-800 rounded ml-auto"></div></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @for ($i = 0; $i < 14; $i++)
                        <tr>
                            <td class="px-4 py-2.5">
                                <div class="h-3.5 bg-zinc-200/80 dark:bg-zinc-800 rounded" style="width: {{ 110 + (($i * 37) % 80) }}px"></div>
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-1.5">
                                    <div class="size-3.5 rounded bg-zinc-200/70 dark:bg-zinc-800 shrink-0"></div>
                                    <div class="h-3 w-24 bg-zinc-200/70 dark:bg-zinc-800 rounded"></div>
                                </div>
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="h-3 w-12 bg-zinc-200/60 dark:bg-zinc-800/80 rounded"></div>
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="h-3 w-14 bg-zinc-200/60 dark:bg-zinc-800/80 rounded"></div>
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="h-5 w-16 bg-zinc-200/70 dark:bg-zinc-800 rounded"></div>
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <div class="size-6 rounded bg-zinc-200/60 dark:bg-zinc-800 ml-auto"></div>
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
    </div>
</div>
