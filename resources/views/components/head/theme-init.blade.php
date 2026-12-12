@php($head = app(\App\Support\SiteHead::class))

<script @if ($nonce = $head->nonce()) nonce="{{ $nonce }}" @endif>
    (() => {
        const key = @js(\App\Support\SiteHead::THEME_STORAGE_KEY);
        const themeLocked = @js($head->themeLocked());
        const defaultTheme = @js($head->defaultTheme());

        const applyDefault = () => {
            if (defaultTheme === 'system') {
                localStorage.removeItem(key);
            } else {
                localStorage.setItem(key, defaultTheme);
            }
        };

        try {
            const savedTheme = localStorage.getItem(key);

            if (themeLocked || !['light', 'dark', 'system'].includes(savedTheme)) {
                applyDefault();
            }
        } catch (error) {
            // Flux also falls back to system appearance when localStorage is unavailable.
        }
    })();
</script>
