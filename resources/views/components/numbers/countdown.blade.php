@props(['expiresAt', 'serverNow', 'total' => 600])

<div {{ $attributes }}
     x-data="{
        end: {{ (int) $expiresAt }} * 1000,
        skew: ({{ (int) $serverNow }} * 1000) - Date.now(),
        total: {{ max(1, (int) $total) }},
        left: 0,
        timer: null,
        fired: false,
        tick() {
            this.left = Math.max(0, Math.round((this.end - (Date.now() + this.skew)) / 1000));
            if (this.left === 0 && ! this.fired) {
                this.fired = true;
                setTimeout(() => $wire.refreshCurrent(), 1500);
            }
        },
        fmt() {
            return String(Math.floor(this.left / 60)).padStart(2, '0') + ':' + String(this.left % 60).padStart(2, '0');
        },
        pct() {
            return Math.max(0, Math.min(100, Math.round(this.left / this.total * 100)));
        },
        destroy() { clearInterval(this.timer); }
     }"
     x-init="tick(); timer = setInterval(() => tick(), 1000)">
    <div class="mt-3 text-4xl font-extrabold leading-none tracking-tight tabular-nums text-txt sm:text-5xl" role="timer" :class="left < 60 ? 'text-warning' : ''" x-text="fmt()">--:--</div>
    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-line" aria-hidden="true">
        <div class="h-full rounded-full bg-primary transition-[width] duration-1000 ease-linear" :style="'width:' + pct() + '%'"></div>
    </div>
</div>