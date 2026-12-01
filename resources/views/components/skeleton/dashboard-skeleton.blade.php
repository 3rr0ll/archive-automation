<div class="space-y-8 animate-pulse select-none" aria-hidden="true">
    <!-- Top Search, Filter & Actions Bar Skeleton -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
        <div class="h-8 flex-1 bg-zinc-200/70 dark:bg-zinc-800 rounded-md"></div>
        <div class="flex items-center gap-2 shrink-0 justify-between sm:justify-end">
            <div class="h-8 w-48 bg-zinc-200/70 dark:bg-zinc-800 rounded-md"></div>
            <div class="h-8 w-32 bg-zinc-200/70 dark:bg-zinc-800 rounded-md"></div>
        </div>
    </div>

    <!-- Main Layout -->
    <div class="flex flex-col lg:flex-row gap-8 items-start">
        <!-- Left Column: Queue & Failed Domains Skeleton -->
        <div class="w-full lg:w-72 xl:w-80 shrink-0 space-y-8">
            <!-- Queue Table Card -->
            <div>
                <div class="h-4 w-20 bg-zinc-200/80 dark:bg-zinc-800 rounded mb-4"></div>
                <div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg overflow-hidden transition-colors">
                    <div class="flex items-center justify-between px-4 py-2.5 border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50/80 dark:bg-zinc-900/50">
                        <div class="h-3 w-14 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div>
                        <div class="h-3 w-10 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div>
                    </div>
                    <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @for ($i = 0; $i < 2; $i++)
                            <div class="flex items-center justify-between px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="size-4 rounded-full bg-zinc-200/70 dark:bg-zinc-800"></div>
                                    <div class="h-3.5 w-28 bg-zinc-200/70 dark:bg-zinc-800 rounded"></div>
                                </div>
                                <div class="h-3 w-14 bg-zinc-200/60 dark:bg-zinc-800/80 rounded"></div>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>

            <!-- Failed Domains Table Card -->
            <div>
                <div class="h-4 w-32 bg-zinc-200/80 dark:bg-zinc-800 rounded mb-4"></div>
                <div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg overflow-hidden transition-colors">
                    <div class="flex items-center justify-between px-4 py-2.5 border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50/80 dark:bg-zinc-900/50">
                        <div class="h-3 w-14 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div>
                        <div class="h-3 w-12 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div>
                    </div>
                    <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @for ($i = 0; $i < 2; $i++)
                            <div class="flex items-center justify-between px-4 py-3">
                                <div class="space-y-1.5">
                                    <div class="h-3.5 w-28 bg-zinc-200/70 dark:bg-zinc-800 rounded"></div>
                                    <div class="h-2.5 w-14 bg-zinc-200/60 dark:bg-zinc-800/80 rounded"></div>
                                </div>
                                <div class="h-5 w-14 bg-zinc-200/70 dark:bg-zinc-800 rounded"></div>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Deployed Domains Table Skeleton -->
        <div class="flex-1 min-w-0 w-full">
            <div class="flex items-center justify-between mb-4">
                <div class="h-4 w-36 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div>
            </div>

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
    </div>
</div>
