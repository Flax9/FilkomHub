{{--
    Toast setelah aksi. Dari Livewire: $this->dispatch('toast', message: '...').
    Dari controller: ->with('toast', '...').
--}}
<div x-data="{ toasts: [], push(message) { const id = Date.now() + Math.random(); this.toasts.push({ id, message }); setTimeout(() => this.toasts = this.toasts.filter(t => t.id !== id), 4200); } }"
     x-init="@if (session('toast')) push(@js(session('toast'))) @endif"
     @toast.window="push($event.detail.message)"
     class="fixed bottom-24 left-1/2 z-[60] flex w-[min(92vw,420px)] -translate-x-1/2 flex-col gap-2 lg:bottom-6"
     aria-live="polite">
    <template x-for="toast in toasts" :key="toast.id">
        <div class="toast-in flex items-start gap-3 rounded-card bg-brand-900 px-4 py-3 text-sm font-medium text-white shadow-pop">
            <x-icon name="circle-check" class="mt-0.5 h-5 w-5 text-ok-line" />
            <span x-text="toast.message"></span>
        </div>
    </template>
</div>
