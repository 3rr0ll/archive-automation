<div>
    <div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg overflow-hidden transition-colors">
        <div class="overflow-auto max-h-[calc(100vh-19rem)]">
            <table class="w-full text-left border-collapse">
                <thead class="sticky top-0 z-10 bg-zinc-50 dark:bg-zinc-900">
                    <tr class="border-b border-zinc-200 dark:border-zinc-800 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                        <th class="px-4 py-2">User</th>
                        <th class="px-4 py-2">Email</th>
                        <th class="px-4 py-2">Role</th>
                        <th class="hidden sm:table-cell px-4 py-2">Added</th>
                        <th class="px-4 py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="text-xs">
                    <template x-for="(user, index) in paginatedItems" :key="user.id">
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition"
                            :class="index < paginatedItems.length - 1 ? 'border-b border-zinc-200 dark:border-zinc-800' : ''"
                            x-data="{ open: false }">
                            <!-- User Name -->
                            <td class="px-4 py-1.5 align-middle whitespace-nowrap">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="size-6 rounded-full bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 flex items-center justify-center font-semibold text-[10px] shrink-0"
                                         x-text="getInitial(user.name)"></div>
                                    <span class="font-medium text-zinc-900 dark:text-zinc-100 truncate max-w-[180px]" x-text="user.name"></span>
                                    <template x-if="user.id === currentUserId">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 border border-zinc-200 dark:border-zinc-700">You</span>
                                    </template>
                                </div>
                            </td>

                            <!-- Email -->
                            <td class="px-4 py-1.5 align-middle whitespace-nowrap text-zinc-600 dark:text-zinc-400">
                                <span class="truncate block max-w-[240px]" x-text="user.email"></span>
                            </td>

                            <!-- Role -->
                            <td class="px-4 py-1.5 align-middle whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium capitalize"
                                      :class="user.role === 'admin'
                                          ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900'
                                          : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-700'"
                                      x-text="user.role || 'user'"></span>
                            </td>

                            <!-- Added -->
                            <td class="hidden sm:table-cell px-4 py-1.5 align-middle whitespace-nowrap text-zinc-500 dark:text-zinc-400"
                                x-text="formatDate(user.created_at)"></td>

                            <!-- Actions -->
                            <td class="px-4 py-1.5 align-middle whitespace-nowrap text-right">
                                <div class="inline-block"
                                     x-data="{
                                         open: false,
                                         top: 0,
                                         left: 0,
                                         toggle(btn) {
                                             if (this.open) { this.open = false; return; }
                                             const rect = btn.getBoundingClientRect();
                                             const menuW = 176;
                                             const menuH = 120;
                                             this.left = Math.max(8, rect.right - menuW);
                                             this.top = (rect.bottom + menuH > window.innerHeight) ? rect.top - menuH - 4 : rect.bottom + 4;
                                             this.open = true;
                                         }
                                     }">
                                    <button type="button"
                                            @click="toggle($el)"
                                            @click.away="open = false"
                                            @keydown.escape.window="open = false"
                                            class="text-zinc-400 hover:text-zinc-600 dark:text-zinc-500 dark:hover:text-zinc-300 focus:outline-none rounded p-1 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors cursor-pointer"
                                            title="Actions">
                                        <x-lucide-ellipsis-vertical class="size-4" />
                                    </button>
                                    <div x-show="open"
                                         x-transition.opacity
                                         style="display: none;"
                                         :style="`top: ${top}px; left: ${left}px;`"
                                         class="fixed z-50 w-44 rounded-md bg-white dark:bg-[#18181b] py-1 border border-zinc-200 dark:border-zinc-800 shadow-lg text-xs text-left focus:outline-none"
                                         role="menu">
                                        <button type="button"
                                                @click="openEditModal(user); open = false;"
                                                class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                                                role="menuitem">
                                            <x-lucide-pencil class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                                            <span>Edit Profile</span>
                                        </button>
                                        <button type="button"
                                                @click="openPasswordModal(user); open = false;"
                                                class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                                                role="menuitem">
                                            <x-lucide-key-round class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                                            <span>Reset Password</span>
                                        </button>
                                        <template x-if="user.id !== currentUserId && user.role !== 'admin'">
                                            <div>
                                                <div class="border-t border-zinc-100 dark:border-zinc-800 my-1"></div>
                                                <button type="button"
                                                        @click="deleteUserPrompt(user); open = false;"
                                                        class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 cursor-pointer"
                                                        role="menuitem">
                                                    <x-lucide-trash-2 class="size-3.5 text-red-500" />
                                                    <span>Delete User</span>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <!-- Empty State -->
                    <template x-if="filteredItems.length === 0">
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-zinc-500 dark:text-zinc-400 text-sm">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="size-10 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center mb-3">
                                        <x-lucide-users class="size-5 text-zinc-400 dark:text-zinc-500" />
                                    </div>
                                    <span class="font-medium text-zinc-700 dark:text-zinc-200 mb-1">No users found</span>
                                    <span class="text-xs text-zinc-400 dark:text-zinc-500" x-text="searchQuery ? 'Try adjusting your search or filters.' : 'Add a new user using the button above.'"></span>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination Controls (matching Dashboard) -->
    <template x-if="filteredItems.length > 0">
        <div class="mt-3 flex flex-col sm:flex-row items-center justify-between gap-4 pt-2.5 border-t border-zinc-200 dark:border-zinc-800 text-xs text-zinc-600 dark:text-zinc-400">
            <!-- Count and Per Page selector -->
            <div class="flex items-center gap-3 w-full sm:w-auto justify-between sm:justify-start">
                <span>
                    Showing <span class="font-medium text-zinc-900 dark:text-zinc-100" x-text="paginationFrom"></span> to <span class="font-medium text-zinc-900 dark:text-zinc-100" x-text="paginationTo"></span> of <span class="font-medium text-zinc-900 dark:text-zinc-100" x-text="filteredItems.length"></span> users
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
                            <template x-for="val in [20, 30, 50]" :key="'user-opt-'+val">
                                <button type="button"
                                        @click="perPage = val; currentPage = 1; open = false;"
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
                    <template x-for="p in totalPages" :key="'p-'+p">
                        <button type="button"
                                x-show="p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)"
                                @click="goToPage(p)"
                                :class="p === currentPage ? 'bg-zinc-900 text-white border-zinc-900 dark:bg-zinc-800 dark:border-zinc-700/80 dark:text-zinc-100' : 'bg-white dark:bg-[#18181b] text-zinc-700 dark:text-zinc-300 hover:bg-zinc-50 dark:hover:bg-zinc-800 border-zinc-200 dark:border-zinc-800'"
                                class="min-w-[28px] h-7 px-2 rounded border text-xs font-medium transition cursor-pointer flex items-center justify-center"
                                x-text="p">
                        </button>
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
