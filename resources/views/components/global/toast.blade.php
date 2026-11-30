@php
    $initialToasts = [];
    if (session('success')) {
        $initialToasts[] = ['message' => session('success'), 'type' => 'success', 'duration' => 4000];
    }
    if (session('error')) {
        $initialToasts[] = ['message' => session('error'), 'type' => 'error', 'duration' => 5000];
    }
    if (session('warning')) {
        $initialToasts[] = ['message' => session('warning'), 'type' => 'warning', 'duration' => 4000];
    }
    if (session('info')) {
        $initialToasts[] = ['message' => session('info'), 'type' => 'info', 'duration' => 3000];
    }
@endphp

<div x-data="toastManager(@js($initialToasts))"
class="fixed bottom-5 right-5 z-[100] flex flex-col gap-2.5 max-w-sm w-full pointer-events-none"
role="region"
aria-live="polite">
    <template x-for="item in toasts" :key="item.id">
        <div x-show="true"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-3 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-2 scale-95"
             class="pointer-events-auto flex items-center justify-between gap-3 px-4 py-3 rounded-lg border bg-white shadow-lg text-sm text-zinc-900 border-zinc-200 font-sans">
            
            <div class="flex items-center gap-2.5 min-w-0">
                <!-- Status Icons -->
                <template x-if="item.type === 'success'">
                    <span class="size-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 border border-emerald-200/60">
                        <x-lucide-check class="size-3 stroke-[2.5]" />
                    </span>
                </template>

                <template x-if="item.type === 'error'">
                    <span class="size-5 rounded-full bg-red-50 text-red-600 flex items-center justify-center shrink-0 border border-red-200/60">
                        <x-lucide-alert-circle class="size-3 stroke-[2.5]" />
                    </span>
                </template>

                <template x-if="item.type === 'warning'">
                    <span class="size-5 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-200/60">
                        <x-lucide-alert-triangle class="size-3 stroke-[2.5]" />
                    </span>
                </template>

                <template x-if="item.type === 'info'">
                    <span class="size-5 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-200/60">
                        <x-lucide-info class="size-3 stroke-[2.5]" />
                    </span>
                </template>

                <span class="truncate font-medium text-xs text-zinc-800" x-text="item.message"></span>
            </div>

            <!-- Dismiss Button -->
            <button type="button" 
                    @click="remove(item.id)" 
                    class="text-zinc-400 hover:text-zinc-600 rounded p-0.5 transition cursor-pointer shrink-0"
                    title="Dismiss">
                <x-lucide-x class="size-3.5" />
            </button>
        </div>
    </template>
</div>
