{{--
| Shows session flash messages as toasts.
| Services/controllers flash with: ->with('success', '...') or ->with('error', '...')
| Validation errors show one error toast automatically.
--}}
@php
    $toasts = [];
    if (session('success')) $toasts[] = ['type' => 'success', 'message' => session('success')];
    if (session('error')) $toasts[] = ['type' => 'error', 'message' => session('error')];
    if ($errors->any() && ! session('error')) $toasts[] = ['type' => 'error', 'message' => 'Please check the form and try again.'];
@endphp

<div x-data="{
        toasts: [],
        nextId: 1,
        add(type, message) {
            const id = this.nextId++;
            this.toasts.push({ id, type, message });
            setTimeout(() => this.remove(id), 4000);
        },
        remove(id) { this.toasts = this.toasts.filter(t => t.id !== id); },
    }"
    x-init="@js($toasts).forEach(t => add(t.type, t.message))"
    x-on:toast.window="add($event.detail.type, $event.detail.message)"
    class="pointer-events-none fixed inset-x-4 top-4 z-[100] flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end">
    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 -translate-y-2"
            class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border bg-surface px-4 py-3 shadow-lift"
            :class="toast.type === 'success' ? 'border-emerald-200' : 'border-red-200'">
            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full text-white"
                :class="toast.type === 'success' ? 'bg-emerald-500' : 'bg-red-500'">
                <svg x-show="toast.type === 'success'" class="size-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
                <svg x-show="toast.type !== 'success'" class="size-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </span>
            <p class="flex-1 text-sm text-ink" x-text="toast.message"></p>
            <button type="button" x-on:click="remove(toast.id)" class="text-muted hover:text-ink" aria-label="Close">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </template>
</div>
