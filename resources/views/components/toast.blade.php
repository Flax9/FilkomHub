{{--
    Toast setelah aksi (F.3). Membaca flash session "toast" = ['message' => ..., 'tone' => ok|bad|warn|info].
    Kirim dari controller: return back()->with('toast', ['message' => 'Booking diajukan', 'tone' => 'ok']);
--}}
@php($toast = session('toast'))
<div class="fixed bottom-24 left-1/2 z-[60] flex w-[min(92vw,420px)] -translate-x-1/2 flex-col gap-2 lg:bottom-6" aria-live="polite">
    @if ($toast)
        @php($tone = $toast['tone'] ?? 'ok')
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4200)" x-show="show" x-transition.opacity
            class="toast-in flex items-start gap-3 rounded-card bg-ink px-4 py-3 text-sm text-white shadow-pop" role="status">
            <x-ui-icon :name="['ok' => 'circle-check', 'bad' => 'circle-x', 'warn' => 'triangle-alert', 'info' => 'info'][$tone]"
                class="h-5 w-5 {{ ['ok' => 'text-green-300', 'bad' => 'text-red-300', 'warn' => 'text-amber-300', 'info' => 'text-blue-200'][$tone] }}" />
            <span class="flex-1">{{ $toast['message'] }}</span>
        </div>
    @endif
</div>
