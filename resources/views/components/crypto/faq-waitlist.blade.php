@props(['section'])

<section
    id="crypto-faq"
    data-source="{{ $section['source'] }}"
    aria-labelledby="crypto-faq-title"
    {{ $attributes->merge(['class' => 'scroll-mt-24 rounded-3xl bg-surface-2 px-5 py-10 sm:px-10 sm:py-14 lg:px-14']) }}
>
    <div class="grid gap-10 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,.9fr)] lg:gap-14">
        <div class="crypto-reveal">
            <h2 id="crypto-faq-title" class="text-3xl font-extrabold leading-[1.06] tracking-tight text-txt sm:text-4xl lg:text-5xl">{{ $section['title'] }}</h2>
            <div class="mt-6" x-data="{ openFaq: 0 }">
                @foreach ($section['faqs'] as $index => $faq)
                    <div class="crypto-faq-row border-b border-line">
                        <h3>
                            <button
                                type="button"
                                x-on:click="openFaq = openFaq === {{ $index }} ? null : {{ $index }}"
                                x-bind:aria-expanded="openFaq === {{ $index }}"
                                aria-controls="crypto-faq-answer-{{ $index }}"
                                class="flex min-h-14 w-full items-center justify-between gap-4 py-3 text-left text-sm font-bold text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 sm:text-base"
                            >
                                <span>{{ $faq['question'] }}</span>
                                <span class="crypto-faq-plus grid size-7 shrink-0 place-items-center rounded-full bg-surface text-muted" x-bind:class="{ 'is-open': openFaq === {{ $index }} }" aria-hidden="true">
                                    <x-lucide-plus class="size-3.5" />
                                </span>
                            </button>
                        </h3>
                        <div id="crypto-faq-answer-{{ $index }}" x-show="openFaq === {{ $index }}" x-cloak>
                            <p class="max-w-2xl pb-4 text-sm leading-relaxed text-muted">{{ $faq['answer'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div
            class="crypto-reveal self-start rounded-3xl border border-line bg-surface p-5 sm:p-6"
            style="--crypto-reveal-delay: 160ms"
            x-data="{
                intent: @js($section['waitlist']['intents'][0] ?? 'Buy'),
                email: '',
                invalid: false,
                submitted: false,

                submit() {
                    this.invalid = !this.$refs.email.checkValidity();
                    this.submitted = !this.invalid;
                },
            }"
        >
            <h3 class="text-xl font-extrabold tracking-tight text-txt">{{ $section['waitlist']['title'] }}</h3>
            <p class="mt-1 text-sm leading-relaxed text-muted">{{ $section['waitlist']['description'] }}</p>

            <form class="mt-5" novalidate x-on:submit.prevent="submit()">
                <fieldset>
                    <legend class="sr-only">{{ $section['waitlist']['intent_label'] }}</legend>
                    <div class="inline-flex rounded-xl border border-line bg-surface-2 p-1" role="group" aria-label="{{ $section['waitlist']['intent_label'] }}">
                        @foreach ($section['waitlist']['intents'] as $intent)
                            <button
                                type="button"
                                x-on:click="intent = @js($intent)"
                                x-bind:aria-pressed="intent === @js($intent)"
                                class="min-h-9 rounded-lg px-3 text-xs font-bold text-muted transition aria-pressed:bg-primary aria-pressed:text-primary-foreground"
                            >{{ $intent }}</button>
                        @endforeach
                    </div>
                </fieldset>

                <label for="crypto-waitlist-email" class="mt-4 block text-xs font-semibold text-muted">{{ $section['waitlist']['email_label'] }}</label>
                <input
                    id="crypto-waitlist-email"
                    x-ref="email"
                    x-model.trim="email"
                    x-on:input="invalid = false; submitted = false"
                    type="email"
                    autocomplete="email"
                    required
                    placeholder="{{ $section['waitlist']['email_placeholder'] }}"
                    x-bind:aria-invalid="invalid"
                    aria-describedby="crypto-waitlist-error crypto-waitlist-demo"
                    class="mt-1 min-h-12 w-full rounded-xl border border-line bg-surface-2 px-3.5 py-2 text-sm font-semibold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20 aria-[invalid=true]:border-danger"
                >
                <p id="crypto-waitlist-error" x-show="invalid" x-cloak class="mt-1 text-xs font-semibold text-danger">{{ $section['waitlist']['invalid_email'] }}</p>
                <button type="submit" class="mt-4 inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-primary px-4 py-3 text-sm font-bold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    {{ $section['waitlist']['submit_label'] }}
                </button>
                <p x-show="submitted" x-cloak role="status" class="mt-3 text-sm font-bold text-primary">{{ $section['waitlist']['success_message'] }}</p>
                <p id="crypto-waitlist-demo" class="mt-3 text-xs leading-relaxed text-muted">{{ __('Preview only. This form does not save or send your email.') }}</p>
            </form>
        </div>
    </div>
</section>
