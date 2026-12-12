@props(['section'])

<section
    id="trader"
    data-source="{{ $section['source'] }}"
    aria-labelledby="crypto-ad-title"
    {{ $attributes->merge(['class' => 'scroll-mt-24 rounded-3xl border border-line bg-surface px-5 py-10 sm:px-10 sm:py-14 lg:px-14']) }}
    x-data="{
        referenceRate: {{ $section['reference_rate'] }},
        methods: @js($section['methods']),
        selectedMethods: @js($section['default_methods']),
        margin: {{ $section['default_margin_basis_points'] }},
        minimum: '{{ $section['default_minimum'] }}',
        maximum: '{{ $section['default_maximum'] }}',
        minimumBasisPoints: {{ $section['minimum_basis_points'] }},
        maximumBasisPoints: {{ $section['maximum_basis_points'] }},
        stepBasisPoints: {{ $section['step_basis_points'] }},

        get price() {
            return Math.round(this.referenceRate * (10000 + Number(this.margin)) / 10000);
        },

        get marginLabel() {
            const value = Number(this.margin) / 100;
            return (value >= 0 ? '+' : '−') + Math.abs(value).toFixed(2) + '%';
        },

        get minimumValue() {
            return Number(String(this.minimum).replace(/,/g, '')) || 0;
        },

        get maximumValue() {
            return Number(String(this.maximum).replace(/,/g, '')) || 0;
        },

        get limitsValid() {
            return this.minimumValue > 0 && this.maximumValue >= this.minimumValue;
        },

        formatNumber(value) {
            return Number(value).toLocaleString('en-US');
        },

        toggleMethod(method) {
            this.selectedMethods = this.selectedMethods.includes(method)
                ? this.selectedMethods.filter((selected) => selected !== method)
                : [...this.selectedMethods, method];
        },
    }"
>
    <div class="crypto-reveal">
        <h2 id="crypto-ad-title" class="text-3xl font-extrabold leading-[1.06] tracking-tight text-txt sm:text-4xl lg:text-5xl">{{ $section['title'] }}</h2>
        <p class="mt-4 max-w-lg text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
    </div>

    <div class="mt-9 grid items-start gap-8 lg:grid-cols-2 lg:gap-12">
        <div class="crypto-reveal" style="--crypto-reveal-delay: 80ms">
            <div class="flex items-end justify-between gap-4">
                <label for="crypto-margin" class="text-sm font-extrabold text-txt">{{ $section['margin_label'] }}</label>
                <output for="crypto-margin" class="text-2xl font-extrabold text-txt" x-text="marginLabel"></output>
            </div>
            <input id="crypto-margin" class="crypto-range mt-2 w-full" type="range" x-model.number="margin" x-bind:min="minimumBasisPoints" x-bind:max="maximumBasisPoints" x-bind:step="stepBasisPoints">

            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <label class="block">
                    <span class="text-xs font-semibold text-muted">{{ $section['minimum_label'] }}</span>
                    <input type="number" min="0" inputmode="numeric" x-model="minimum" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 py-2 text-sm font-bold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                </label>
                <label class="block">
                    <span class="text-xs font-semibold text-muted">{{ $section['maximum_label'] }}</span>
                    <input type="number" min="0" inputmode="numeric" x-model="maximum" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 py-2 text-sm font-bold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                </label>
            </div>

            <fieldset class="mt-4">
                <legend class="text-xs font-semibold text-muted">{{ $section['methods_label'] }}</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($section['methods'] as $method)
                        <button
                            type="button"
                            x-on:click="toggleMethod(@js($method))"
                            x-bind:aria-pressed="selectedMethods.includes(@js($method))"
                            class="rounded-full border border-line bg-surface px-3 py-2 text-xs font-bold text-muted transition aria-pressed:border-primary aria-pressed:bg-primary-soft aria-pressed:text-primary"
                        >{{ $method }}</button>
                    @endforeach
                </div>
            </fieldset>

            <div class="mt-7">
                <h3 class="text-sm font-extrabold text-txt">{{ $section['requirements_title'] }}</h3>
                <ul class="mt-2 space-y-1">
                    @foreach ($section['requirements'] as $requirement)
                        <li class="flex items-center gap-2 py-1 text-sm font-semibold text-txt">
                            <span class="grid size-5 shrink-0 place-items-center rounded-full bg-primary-soft text-primary">
                                <x-lucide-check class="size-3" aria-hidden="true" />
                            </span>
                            {{ $requirement }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="crypto-reveal" style="--crypto-reveal-delay: 160ms">
            <p class="mb-2 text-xs font-semibold text-muted">{{ $section['preview_label'] }}</p>
            <article class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3 rounded-2xl border border-line bg-surface p-4">
                <span class="grid size-11 place-items-center rounded-full bg-primary text-xs font-extrabold text-white">YO</span>
                <div class="min-w-0">
                    <h3 class="text-sm font-extrabold text-txt">
                        {{ __('You') }}
                        <span class="ml-1 inline-grid size-4 place-items-center rounded-full bg-primary text-white" aria-label="{{ __('Verified trader') }}">
                            <x-lucide-check class="size-2.5" aria-hidden="true" />
                        </span>
                    </h3>
                    <p class="mt-0.5 text-xs font-semibold text-muted">{{ $section['new_trader_label'] }}</p>
                    <p class="mt-1 text-xs font-semibold" x-bind:class="limitsValid ? 'text-muted' : 'text-danger'">
                        <span x-show="limitsValid" x-cloak>NGN <span x-text="formatNumber(minimumValue)"></span> – NGN <span x-text="formatNumber(maximumValue)"></span></span>
                        <span x-show="!limitsValid" x-cloak>{{ $section['invalid_limits'] }}</span>
                    </p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <template x-for="method in selectedMethods" :key="method">
                            <span class="rounded-full border border-line bg-surface-2 px-2.5 py-1 text-[11px] font-bold text-muted" x-text="method"></span>
                        </template>
                        <span x-show="selectedMethods.length === 0" x-cloak class="text-xs font-semibold text-danger">{{ $section['choose_method'] }}</span>
                    </div>
                </div>
                <div class="text-right">
                    <p class="crypto-price-value text-lg font-extrabold text-txt">NGN <span x-text="formatNumber(price)"></span></p>
                    <p class="text-xs font-semibold text-muted">{{ __('per USDT') }}</p>
                </div>
            </article>
            <p class="mt-3 text-xs leading-relaxed text-muted">
                {{ str_replace(':rate', number_format($section['reference_rate']), $section['reference_note']) }}
            </p>
        </div>
    </div>
</section>
