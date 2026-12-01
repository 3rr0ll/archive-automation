<div class="bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-lg transition-colors">
    <div class="overflow-x-auto sm:overflow-visible">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50/80 dark:bg-zinc-900/50 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                    <th class="px-4 py-2 rounded-tl-lg">Key</th>
                    <th class="px-4 py-2">Type</th>
                    <th class="px-4 py-2">Value</th>
                    <th class="hidden sm:table-cell px-4 py-2">Added</th>
                    <th class="px-4 py-2 text-right rounded-tr-lg">Actions</th>
                </tr>
            </thead>
            <template x-for="(item, index) in filteredItems" :key="item.id">
                <tbody class="text-xs" x-data="{ open: false, showConfigValue: false }">
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition-colors"
                        :class="[
                            index < filteredItems.length - 1 || editingId === item.id ? 'border-b border-zinc-200 dark:border-zinc-800' : '',
                            editingId === item.id ? 'bg-zinc-50/60 dark:bg-zinc-900/40' : ''
                        ]">
                        <!-- Key -->
                        <td class="px-4 py-2 align-middle whitespace-nowrap"
                            :class="index === filteredItems.length - 1 && editingId !== item.id ? 'rounded-bl-lg' : ''">
                            <div class="flex items-center gap-2 min-w-0">
                                <x-lucide-lock class="size-3.5 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                <span class="font-medium font-mono text-zinc-900 dark:text-zinc-100 truncate max-w-[260px]" x-text="item.key"></span>
                            </div>
                        </td>

                        <!-- Type -->
                        <td class="px-4 py-2 align-middle whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium border capitalize"
                                  :class="item.type === 'secret'
                                      ? 'bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 border-zinc-200 dark:border-zinc-700'
                                      : 'bg-zinc-50 dark:bg-zinc-800/60 text-zinc-600 dark:text-zinc-400 border-zinc-200 dark:border-zinc-700'"
                                  x-text="item.type"></span>
                        </td>

                        <!-- Value -->
                        <td class="px-4 py-2 align-middle whitespace-nowrap">
                            <template x-if="item.type === 'secret'">
                                <span class="font-mono text-[11px] text-zinc-400 dark:text-zinc-500">••••••••</span>
                            </template>
                            <template x-if="item.type === 'config'">
                                <div class="flex items-center gap-1.5">
                                    <button type="button"
                                            @click="showConfigValue = !showConfigValue"
                                            class="text-zinc-400 hover:text-zinc-700 dark:text-zinc-500 dark:hover:text-zinc-200 focus:outline-none p-0.5 rounded transition-colors cursor-pointer"
                                            :title="showConfigValue ? 'Hide value' : 'Show value'">
                                        <x-lucide-eye x-show="!showConfigValue" class="size-3.5" />
                                        <x-lucide-eye-off x-show="showConfigValue" style="display: none;" class="size-3.5" />
                                    </button>
                                    <span x-show="!showConfigValue" class="font-mono text-[11px] text-zinc-400 dark:text-zinc-500">Hidden</span>
                                    <span x-show="showConfigValue"
                                          style="display: none;"
                                          class="font-mono text-[11px] text-zinc-700 dark:text-zinc-300 bg-zinc-100 dark:bg-zinc-800 px-2 py-0.5 rounded border border-zinc-200 dark:border-zinc-700 truncate max-w-xs"
                                          x-text="item.value || ''"></span>
                                </div>
                            </template>
                        </td>

                        <!-- Added -->
                        <td class="hidden sm:table-cell px-4 py-2 align-middle whitespace-nowrap text-zinc-500 dark:text-zinc-400"
                            x-text="formatDate(item.created_at)"></td>

                        <!-- Actions -->
                        <td class="px-4 py-2 align-middle whitespace-nowrap text-right"
                            :class="index === filteredItems.length - 1 && editingId !== item.id ? 'rounded-br-lg' : ''">
                            <div class="relative inline-block">
                                <button type="button"
                                        @click="open = !open"
                                        @click.away="open = false"
                                        class="text-zinc-400 hover:text-zinc-600 dark:text-zinc-500 dark:hover:text-zinc-300 focus:outline-none rounded p-1 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors cursor-pointer">
                                    <x-lucide-ellipsis-vertical class="size-4" />
                                </button>
                                <div x-show="open"
                                     x-transition.opacity
                                     style="display: none;"
                                     class="absolute right-0 z-50 w-40 rounded-md bg-white dark:bg-[#18181b] py-1 border border-zinc-200 dark:border-zinc-800 focus:outline-none shadow-lg text-xs text-left"
                                     :class="filteredItems.length > 1 && index === filteredItems.length - 1 ? 'bottom-full mb-1 origin-bottom-right' : 'top-full mt-1 origin-top-right'"
                                     role="menu">
                                    <button type="button"
                                            @click="copyKey(item.key); open = false;"
                                            class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                                            role="menuitem">
                                        <x-lucide-copy class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                                        <span>Copy Name</span>
                                    </button>
                                    <button type="button"
                                            @click="startEdit(item); open = false;"
                                            class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                                            role="menuitem">
                                        <x-lucide-pencil class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                                        <span>Edit</span>
                                    </button>
                                    <button type="button"
                                            @click="deleteVariable(item.id); open = false;"
                                            class="flex items-center gap-2 w-full text-left px-3.5 py-2 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 cursor-pointer"
                                            role="menuitem">
                                        <x-lucide-trash-2 class="size-3.5 text-red-500" />
                                        <span>Delete</span>
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>

                    <!-- Inline Edit Row directly below the edited item -->
                    <tr x-show="editingId === item.id"
                        style="display: none;"
                        :class="index < filteredItems.length - 1 ? 'border-b border-zinc-200 dark:border-zinc-800' : ''">
                        <td colspan="5"
                            class="p-4 bg-zinc-50/50 dark:bg-zinc-900/40"
                            :class="index === filteredItems.length - 1 ? 'rounded-b-lg' : ''">
                            <div class="space-y-4">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">Key</label>
                                        <input type="text"
                                               :value="editForm.key"
                                               readonly
                                               disabled
                                               class="block w-full h-8 rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-100 dark:bg-zinc-900 px-3 text-xs text-zinc-500 dark:text-zinc-400 font-mono cursor-not-allowed select-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">Type</label>
                                        <input type="text"
                                               :value="editForm.type"
                                               readonly
                                               disabled
                                               class="block w-full h-8 rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-100 dark:bg-zinc-900 px-3 text-xs text-zinc-500 dark:text-zinc-400 capitalize cursor-not-allowed select-none">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">Value</label>
                                    <textarea rows="3"
                                              x-model="editForm.value"
                                              :disabled="editForm.isRevealing"
                                              :placeholder="editForm.isRevealing ? 'Loading current value...' : (editForm.type === 'secret' ? 'Enter a new secret value (leave blank to keep existing)' : 'Enter value')"
                                              class="block w-full rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 dark:placeholder:text-zinc-500 font-mono focus:border-zinc-400 dark:focus:border-zinc-600 focus:outline-none transition resize-y"></textarea>
                                    <template x-if="editForm.type === 'secret'">
                                        <p class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-1">Leave blank to keep existing encrypted value, or enter a new value to update.</p>
                                    </template>
                                    <template x-if="editForm.errors.value">
                                        <p class="text-xs text-red-500 mt-1" x-text="editForm.errors.value[0]"></p>
                                    </template>
                                </div>

                                <div class="flex items-center justify-end gap-2 pt-2 border-t border-zinc-200 dark:border-zinc-800">
                                    <button type="button"
                                            @click="cancelEdit()"
                                            class="h-8 inline-flex items-center gap-1.5 px-3 text-xs font-medium text-zinc-700 dark:text-zinc-300 bg-white dark:bg-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-700 border border-zinc-200 dark:border-zinc-700 rounded-md transition cursor-pointer">
                                        <x-lucide-x class="size-3.5" />
                                        <span>Cancel</span>
                                    </button>
                                    <button type="button"
                                            @click="saveEdit()"
                                            :disabled="editForm.isSaving"
                                            class="h-8 inline-flex items-center justify-center px-3.5 text-xs font-medium text-white bg-zinc-900 hover:bg-zinc-800 dark:border dark:border-zinc-700/80 disabled:opacity-50 rounded-md transition gap-1.5 cursor-pointer shadow-sm">
                                        <span x-show="editForm.isSaving" class="animate-spin inline-block size-3 border-2 border-white border-t-transparent rounded-full"></span>
                                        <x-lucide-save x-show="!editForm.isSaving" class="size-3.5" />
                                        <span x-text="editForm.isSaving ? 'Saving' : 'Save'"></span>
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </template>

            <!-- Empty State -->
            <template x-if="filteredItems.length === 0">
                <tbody>
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-zinc-500 dark:text-zinc-400 text-sm">
                            <div class="flex flex-col items-center justify-center">
                                <div class="size-10 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center mb-3">
                                    <x-lucide-lock class="size-5 text-zinc-400 dark:text-zinc-500" />
                                </div>
                                <span class="font-medium text-zinc-700 dark:text-zinc-200 mb-1">No variables found</span>
                                <span class="text-xs text-zinc-400 dark:text-zinc-500" x-text="searchQuery || typeFilter !== 'all' ? 'Try adjusting your search or filters.' : 'Get started by adding your first variable.'"></span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </template>
        </table>
    </div>
</div>
