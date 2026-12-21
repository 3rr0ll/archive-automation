<div class="mx-auto space-y-5 animate-pulse select-none" aria-hidden="true">
    <!-- Header Skeleton -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1.5">
            <div class="h-6 w-52 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div>
            <div class="h-3.5 w-80 bg-zinc-200/60 dark:bg-zinc-800/80 rounded"></div>
        </div>
        <div class="flex items-center gap-2.5">
            <div class="h-8 w-28 bg-zinc-200/70 dark:bg-zinc-800 rounded-md"></div>
            <div class="h-8 w-44 bg-zinc-200/70 dark:bg-zinc-800 rounded-md"></div>
        </div>
    </div>

    <!-- Filters Bar Skeleton -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
        <div class="h-8 flex-1 bg-zinc-200/70 dark:bg-zinc-800 rounded-md"></div>
        <div class="flex items-center gap-2 shrink-0 justify-between sm:justify-end">
            <div class="flex items-center gap-2.5">
            <div class="h-8 w-28 bg-zinc-200/70 dark:bg-zinc-800 rounded-md"></div>
            <div class="h-8 w-44 bg-zinc-200/70 dark:bg-zinc-800 rounded-md"></div>
        </div>
            <div class="h-8 w-28 bg-zinc-200/70 dark:bg-zinc-800 rounded-md"></div>
        </div>
    </div>

    <!-- Service Accounts Table Skeleton -->
    <div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg overflow-hidden transition-colors">
        <table class="w-full text-left border-collapse">
            <thead class="bg-zinc-50/80 dark:bg-zinc-900/50 border-b border-zinc-200 dark:border-zinc-800">
                <tr>
                    <th class="px-4 py-2"><div class="h-3 w-16 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div></th>
                    <th class="px-4 py-2"><div class="h-3 w-20 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div></th>
                    <th class="hidden md:table-cell px-4 py-2"><div class="h-3 w-14 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div></th>
                    <th class="px-4 py-2"><div class="h-3 w-12 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div></th>
                    <th class="px-4 py-2"><div class="h-3 w-16 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div></th>
                    <th class="hidden sm:table-cell px-4 py-2"><div class="h-3 w-12 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div></th>
                    <th class="px-4 py-2 text-right"><div class="h-3 w-14 bg-zinc-200/80 dark:bg-zinc-800 rounded ml-auto"></div></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @for ($i = 0; $i < 4; $i++)
                    <tr>
                        <td class="px-4 py-2.5">
                            <div class="flex items-center gap-2">
                                <div class="size-3.5 rounded bg-zinc-200/70 dark:bg-zinc-800 shrink-0"></div>
                                <div class="h-3.5 w-32 bg-zinc-200/80 dark:bg-zinc-800 rounded"></div>
                            </div>
                        </td>
                        <td class="px-4 py-2.5"><div class="h-3 w-44 bg-zinc-200/70 dark:bg-zinc-800 rounded"></div></td>
                        <td class="hidden md:table-cell px-4 py-2.5"><div class="h-3 w-28 bg-zinc-200/60 dark:bg-zinc-800/80 rounded"></div></td>
                        <td class="px-4 py-2.5"><div class="h-5 w-16 bg-zinc-200/70 dark:bg-zinc-800 rounded"></div></td>
                        <td class="px-4 py-2.5"><div class="h-3 w-16 bg-zinc-200/70 dark:bg-zinc-800 rounded"></div></td>
                        <td class="hidden sm:table-cell px-4 py-2.5"><div class="h-3 w-20 bg-zinc-200/60 dark:bg-zinc-800/80 rounded"></div></td>
                        <td class="px-4 py-2.5 text-right"><div class="size-5 rounded bg-zinc-200/60 dark:bg-zinc-800 ml-auto"></div></td>
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>
</div>
