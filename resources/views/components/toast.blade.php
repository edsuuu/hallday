<div
    x-data="{
        toasts: [],
        push(detail) {
            const toast = { id: ++this.lastId, text: detail.text, variant: detail.variant ?? 'info' };

            this.toasts = [...this.toasts.filter((item) => item.variant === 'danger'), toast];

            {{-- Recusa fica até a pessoa fechar: é ela que diz por que nada foi gravado. --}}
            if (toast.variant !== 'danger') {
                setTimeout(() => this.dismiss(toast.id), 6000);
            }
        },
        dismiss(id) {
            this.toasts = this.toasts.filter((item) => item.id !== id);
        },
        lastId: 0,
    }"
    x-on:toast.window="push($event.detail)"
    role="status"
    class="toasts pointer-events-none fixed inset-x-4 bottom-4 lg:right-24 lg:bottom-12 z-50 flex flex-col items-end gap-2 print:hidden"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition
            class="notice pointer-events-auto flex max-w-md items-center gap-3 py-1 pe-1 shadow-(--shadow)"
            :class="{
                'notice-success': toast.variant === 'success',
                'notice-danger': toast.variant === 'danger',
                'bg-surface text-ink': ! ['success', 'danger'].includes(toast.variant),
            }"
        >
            <span class="min-w-0 py-2" x-text="toast.text"></span>

            <button type="button" x-on:click="dismiss(toast.id)" aria-label="Fechar aviso" class="flex size-10 pointer-coarse:size-11 shrink-0 cursor-pointer items-center justify-center rounded-sm">
                <x-icon name="x-mark" class="size-4" />
            </button>
        </div>
    </template>
</div>
