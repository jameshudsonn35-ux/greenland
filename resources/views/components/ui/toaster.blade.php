@php
    $queued = collect((array) session('toast', []))
        ->filter(fn ($t) => is_array($t) && filled($t['message'] ?? null))
        ->map(fn ($t) => [
            'type' => in_array($t['type'] ?? '', ['success', 'error', 'warning', 'info'], true) ? $t['type'] : 'info',
            'message' => \Illuminate\Support\Str::limit((string) $t['message'], 300),
            'title' => filled($t['title'] ?? null) ? \Illuminate\Support\Str::limit((string) $t['title'], 80) : null,
            'sticky' => (bool) ($t['sticky'] ?? false),
        ])
        ->values()
        ->all();
@endphp

<div
    x-data="{
        items: [],
        seq: 0,
        max: 4,
        init() { @js($queued).forEach(t => this.add(t)); },
        add(t) {
            t = Array.isArray(t) ? t[0] : t;
            if (! t || ! t.message) return;
            const type = ['success', 'error', 'warning', 'info'].includes(t.type) ? t.type : 'info';
            const message = String(t.message).slice(0, 300);
            const same = this.items.find(i => i.message === message && i.type === type);
            if (same) { this.arm(same); return; }
            const item = {
                id: ++this.seq, type, message,
                title: t.title ? String(t.title).slice(0, 80) : null,
                sticky: !! t.sticky,
                ms: type === 'error' ? 9000 : 5000,
                timer: null,
            };
            this.items.push(item);
            if (this.items.length > this.max) this.remove(this.items[0].id);
            this.arm(item);
        },
        arm(i) { clearTimeout(i.timer); if (! i.sticky) i.timer = setTimeout(() => this.remove(i.id), i.ms); },
        hold(i) { clearTimeout(i.timer); },
        remove(id) {
            const i = this.items.find(x => x.id === id);
            if (i) clearTimeout(i.timer);
            this.items = this.items.filter(x => x.id !== id);
        },
    }"
    x-on:toast.window="add($event.detail)"
    role="region"
    aria-label="{{ __('Notifications') }}"
    aria-live="polite"
    class="pointer-events-none fixed inset-x-3 z-[100] flex flex-col gap-2 sm:inset-x-auto sm:right-4 sm:w-96"
    style="top: max(0.75rem, env(safe-area-inset-top))"
>
    <template x-for="t in items" :key="t.id">
        <div
            :role="t.type === 'error' ? 'alert' : 'status'"
            x-on:mouseenter="hold(t)"
            x-on:mouseleave="arm(t)"
            x-on:focusin="hold(t)"
            x-on:focusout="arm(t)"
            class="pointer-events-auto flex items-start gap-3 rounded-2xl border bg-surface p-3.5 shadow-soft"
            :class="{
                'border-emerald-500/40': t.type === 'success',
                'border-red-500/40': t.type === 'error',
                'border-amber-500/40': t.type === 'warning',
                'border-line': t.type === 'info',
            }"
        >
            <span
                class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-xl"
                :class="{
                    'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400': t.type === 'success',
                    'bg-red-500/10 text-red-600 dark:text-red-400': t.type === 'error',
                    'bg-amber-500/10 text-amber-600 dark:text-amber-400': t.type === 'warning',
                    'bg-primary-soft text-primary': t.type === 'info',
                }"
                aria-hidden="true"
            >
                <svg x-show="t.type === 'success'" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                <svg x-show="t.type === 'error'" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/></svg>
                <svg x-show="t.type === 'warning'" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5 2.5 20h19Z"/><path d="M12 10v4.5M12 17.5v.01"/></svg>
                <svg x-show="t.type === 'info'" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.5v.01"/></svg>
            </span>

            <div class="min-w-0 flex-1">
                <p x-show="t.title" x-text="t.title" class="text-sm font-extrabold text-txt"></p>
                <p x-text="t.message" class="break-words text-sm leading-snug text-muted" :class="t.title ? 'mt-0.5' : 'font-semibold !text-txt'"></p>
            </div>

            <button type="button" x-on:click="remove(t.id)" class="-m-1 rounded-lg p-1 text-muted transition hover:text-txt focus-visible:outline-2 focus-visible:outline-primary" aria-label="{{ __('Dismiss') }}">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </template>
</div>