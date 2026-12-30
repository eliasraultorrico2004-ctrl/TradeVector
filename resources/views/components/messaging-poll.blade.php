{{-- Intervalo visible configurable: se destruye al desmontar, evita peticiones solapadas y no consulta pestañas ocultas. --}}
@props(['lastMessageId' => null])
<div {{ $attributes }} data-last-message-id="{{ $lastMessageId }}" x-data="{
    timer: null, busy: false,
    tick() {
        const rect = this.$el.getBoundingClientRect();
        if (document.hidden || this.busy || rect.bottom <= 0 || rect.top >= window.innerHeight) return;
        this.busy = true;
        this.$wire.refreshMessages(Number(this.$el.dataset.lastMessageId) || null).catch(() => {}).finally(() => { this.busy = false; });
    },
    init() { this.$nextTick(() => this.tick()); this.timer = setInterval(() => this.tick(), {{ (int) config('tradevector.messaging.poll_seconds') * 1000 }}); },
    destroy() { clearInterval(this.timer); }
}">{{ $slot }}</div>
