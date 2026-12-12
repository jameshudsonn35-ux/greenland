@php
    $siteName = trim((string) setting('site.name', config('app.name')));
    $siteName = $siteName !== '' ? $siteName : (string) config('app.name');
@endphp

<div
    class="space-y-6 lg:space-y-7"
    x-data="{ side: false }"
    x-on:support-scroll.window="$nextTick(() => { const messages = $refs.messages; if (messages) messages.scrollTop = messages.scrollHeight; })"
>
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">{{ __('Support') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Get a quick answer or follow up with our team about a support ticket.') }}</p>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                x-on:click="side = !side"
                class="inline-flex h-10 items-center gap-2 rounded-xl border border-line bg-surface px-3 text-sm font-bold text-txt lg:hidden"
                aria-label="{{ __('Toggle your support tickets') }}"
            >
                <x-lucide-list class="size-4" />
                {{ __('Tickets') }}
            </button>
            @if ($supportEnabled)
                <button
                    type="button"
                    wire:click="toggleComposer"
                    class="inline-flex h-10 items-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-white transition hover:bg-primary-hover"
                >
                    <x-lucide-headphones class="size-4" />
                    {{ $composerOpen ? __('Close') : __('Talk to a person') }}
                </button>
            @endif
        </div>
    </header>

    @unless ($supportEnabled)
        <div role="status" class="flex gap-3 rounded-2xl border border-warning/30 bg-warning-soft p-4 text-sm text-warning-ink">
            <x-lucide-circle-alert class="mt-0.5 size-5 shrink-0" />
            <p>{{ __('New support requests are temporarily paused. You can still review existing tickets and contact us using the details below.') }}</p>
        </div>
    @endunless

    <section
        aria-label="{{ __('Support assistant') }}"
        class="relative isolate overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-primary-deep via-primary-deep to-[#08130e] text-white shadow-soft"
    >
        <div class="pointer-events-none absolute -right-24 -top-28 size-80 rounded-full bg-primary/15"></div>
        <div class="pointer-events-none absolute -bottom-28 left-1/3 size-64 rounded-full bg-white/5"></div>
        <div class="relative grid gap-5 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_15rem] lg:items-center">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-bold text-white/85">
                    <x-lucide-sparkles class="size-3.5" />
                    {{ __(':app support assistant', ['app' => $siteName]) }}
                </span>
                <h2 class="mt-3 text-balance text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl">
                    {{ __('A clear answer, or a direct path to our team.') }}
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-white/75">
                    {{ __('Answers come from published help content. If it cannot find a reliable match, it will suggest contacting support instead of guessing.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-white/15 bg-white/[0.07] p-4">
                <div class="flex items-center gap-2 text-xs font-bold text-white/90">
                    <x-lucide-shield-check class="size-4 text-primary-soft" />
                    {{ __('Your safety comes first') }}
                </div>
                <p class="mt-2 text-xs leading-relaxed text-white/65">
                    {{ __('Never share passwords, one-time codes, recovery phrases, or full payment credentials.') }}
                </p>
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-4 rounded-2xl border border-line bg-surface p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5" aria-labelledby="support-contact-title">
        <div class="flex items-start gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
                <x-lucide-headphones class="size-5" />
            </span>
            <div class="min-w-0">
                <h2 id="support-contact-title" class="text-sm font-extrabold text-txt">{{ __('Contact support directly') }}</h2>
                @if ($supportEmail || $supportPhone)
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Choose the contact method that works best for you.') }}</p>
                @else
                    <p class="mt-1 text-xs leading-relaxed text-muted">
                        {{ __('Direct email and phone details are not configured yet.') }}
                        @if ($supportEnabled)
                            {{ __('Talk to a person here and our team will follow up in your account.') }}
                        @endif
                    </p>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 sm:justify-end">
            @if ($supportEmail)
                <a href="mailto:{{ $supportEmail }}" class="inline-flex min-h-10 max-w-full items-center gap-2 break-all rounded-xl border border-line bg-surface-2 px-3 text-xs font-bold text-txt transition hover:border-primary hover:text-primary">
                    <x-lucide-mail class="size-4 text-primary" />
                    {{ $supportEmail }}
                </a>
            @endif
            @if ($supportPhone && $supportPhoneLink)
                <a href="tel:{{ $supportPhoneLink }}" class="inline-flex min-h-10 max-w-full items-center gap-2 break-all rounded-xl border border-line bg-surface-2 px-3 text-xs font-bold text-txt transition hover:border-primary hover:text-primary">
                    <x-lucide-phone class="size-4 text-primary" />
                    {{ $supportPhone }}
                </a>
            @endif
            @if ($supportHours)
                <span class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-surface-2 px-3 text-xs font-semibold text-muted">
                    <x-lucide-clock class="size-4 shrink-0 text-primary" />
                    {{ $supportHours }}
                </span>
            @endif
            @if (! $supportEmail && ! $supportPhone && $supportEnabled)
                <button type="button" wire:click="toggleComposer" class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-white transition hover:bg-primary-hover">
                    <x-lucide-message-circle class="size-4" />
                    {{ __('Talk to a person') }}
                </button>
            @endif
        </div>
    </section>

    <div class="grid gap-5 lg:grid-cols-[19rem_minmax(0,1fr)]">
        <aside :class="side ? 'block' : 'hidden lg:block'" class="min-w-0">
            <div class="flex max-h-[calc(100dvh-11rem)] min-h-[22rem] flex-col overflow-hidden rounded-2xl border border-line bg-surface p-3 lg:sticky lg:top-24">
                @if ($assistantEnabled)
                    <button
                        type="button"
                        wire:click="openAssistant"
                        x-on:click="side = false"
                        @class([
                            'flex w-full items-center gap-3 rounded-xl p-3 text-left transition',
                            'bg-primary/10' => $activeTicket === null && ! $composerOpen,
                            'hover:bg-surface-2' => $activeTicket !== null || $composerOpen,
                        ])
                    >
                        <span class="relative grid size-10 shrink-0 place-items-center rounded-full bg-primary text-white">
                            <x-lucide-sparkles class="size-5" />
                            <span class="absolute bottom-0 right-0 size-2.5 rounded-full border-2 border-surface bg-success"></span>
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-extrabold text-txt">{{ __('Support assistant') }}</span>
                            <span class="block truncate text-xs text-muted">{{ __('Approved help content') }}</span>
                        </span>
                    </button>
                @endif

                <div class="mt-3 flex min-h-0 flex-1 flex-col border-t border-line pt-3">
                    <div class="mb-2 flex shrink-0 items-center justify-between gap-2 px-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Your tickets') }}</span>
                        <div class="flex gap-0.5 rounded-lg border border-line bg-surface-2 p-0.5" role="group" aria-label="{{ __('Filter tickets') }}">
                            @foreach (['open' => __('Open'), 'all' => __('All'), 'closed' => __('Done')] as $value => $label)
                                <button
                                    type="button"
                                    wire:key="ticket-filter-{{ $value }}"
                                    wire:click="switchTicketFilter('{{ $value }}')"
                                    aria-pressed="{{ $ticketFilter === $value ? 'true' : 'false' }}"
                                    @class([
                                        'rounded-md px-2 py-1 text-[10px] font-bold transition',
                                        'bg-surface text-primary shadow-sm' => $ticketFilter === $value,
                                        'text-muted hover:text-txt' => $ticketFilter !== $value,
                                    ])
                                >{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="min-h-0 flex-1 space-y-1 overflow-y-auto overscroll-contain pr-1">
                        @forelse ($tickets as $ticket)
                            <button
                                type="button"
                                wire:key="ticket-{{ $ticket->id }}"
                                wire:click="openTicket('{{ $ticket->reference }}')"
                                x-on:click="side = false"
                                @class([
                                    'w-full rounded-xl border p-3 text-left transition',
                                    'border-primary/30 bg-primary/10' => $activeTicket?->id === $ticket->id,
                                    'border-transparent hover:bg-surface-2' => $activeTicket?->id !== $ticket->id,
                                ])
                            >
                                <span class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-[10px] text-muted">{{ $ticket->reference }}</span>
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                        'bg-success/10 text-success' => $ticket->status->isOpen(),
                                        'bg-surface-2 text-muted' => ! $ticket->status->isOpen(),
                                    ])>{{ $ticket->status->label() }}</span>
                                </span>
                                <span class="mt-1 block truncate text-[13px] font-bold text-txt">{{ $ticket->subject }}</span>
                                <span class="mt-0.5 block text-[11px] text-muted">{{ $ticket->last_reply_at?->diffForHumans() ?? $ticket->created_at->diffForHumans() }}</span>
                            </button>
                        @empty
                            <p class="px-2 py-5 text-xs leading-relaxed text-muted">
                                {{ __('No tickets in this view. Talk to a person if the assistant cannot resolve your question.') }}
                            </p>
                        @endforelse
                    </div>

                    <x-marketplace.pagination :paginator="$tickets" />
                </div>
            </div>
        </aside>

        <main class="min-w-0">
            @if ($composerOpen)
                <section class="rounded-2xl border border-line bg-surface p-5 sm:p-7" aria-labelledby="ticket-form-title">
                    <div class="mb-5 flex items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
                            <x-lucide-ticket class="size-5" />
                        </span>
                        <div>
                            <h2 id="ticket-form-title" class="text-lg font-extrabold tracking-tight text-txt">{{ __('Contact the support team') }}</h2>
                            <p class="mt-1 text-xs text-muted">{{ __('Our support team will follow up here. Never include passwords or verification codes.') }}</p>
                        </div>
                    </div>

                    <form wire:submit="createTicket" class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="new-category" class="mb-2 block text-xs font-extrabold text-txt">{{ __('Category') }}</label>
                                <select id="new-category" wire:model="newCategory" class="h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
                                    @foreach (\App\Enums\TicketCategory::selectableCases() as $category)
                                        <option value="{{ $category->value }}">{{ __($category->label()) }}</option>
                                    @endforeach
                                </select>
                                @error('newCategory')<p class="mt-1.5 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="new-priority" class="mb-2 block text-xs font-extrabold text-txt">{{ __('Priority') }}</label>
                                <select id="new-priority" wire:model="newPriority" class="h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
                                    @foreach (\App\Enums\TicketPriority::cases() as $priority)
                                        <option value="{{ $priority->value }}">{{ __($priority->label()) }}</option>
                                    @endforeach
                                </select>
                                @error('newPriority')<p class="mt-1.5 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div>
                            <label for="new-subject" class="mb-2 block text-xs font-extrabold text-txt">{{ __('Subject') }}</label>
                            <input id="new-subject" type="text" wire:model="newSubject" maxlength="150" class="h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/15" placeholder="{{ __('A short summary of the issue') }}">
                            @error('newSubject')<p class="mt-1.5 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="new-reference" class="mb-2 block text-xs font-extrabold text-txt">
                                {{ __('Payment or account reference') }}
                                <span class="font-normal text-muted">({{ __('optional') }})</span>
                            </label>
                            <input id="new-reference" type="text" wire:model="newReference" maxlength="64" class="h-11 w-full rounded-xl border border-line bg-surface-2 px-3 font-mono text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/15" placeholder="{{ __('Order or transaction reference') }}">
                            @error('newReference')<p class="mt-1.5 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="new-body" class="mb-2 block text-xs font-extrabold text-txt">{{ __('Describe the issue') }}</label>
                            <textarea id="new-body" wire:model="newBody" rows="6" maxlength="5000" class="w-full resize-y rounded-xl border border-line bg-surface-2 px-3 py-3 text-sm leading-relaxed text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/15" placeholder="{{ __('What happened, when, and what you have already tried.') }}"></textarea>
                            @error('newBody')<p class="mt-1.5 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                        </div>

                        <div class="flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                            <button type="button" wire:click="toggleComposer" class="h-10 rounded-xl border border-line px-4 text-sm font-bold text-txt">{{ __('Cancel') }}</button>
                            <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-white transition hover:bg-primary-hover" wire:loading.attr="disabled" wire:target="createTicket">
                                <x-lucide-send class="size-4" />
                                <span wire:loading.remove wire:target="createTicket">{{ __('Send to support') }}</span>
                                <span wire:loading wire:target="createTicket">{{ __('Submitting…') }}</span>
                            </button>
                        </div>
                    </form>
                </section>
            @elseif ($activeTicket)
                <section class="flex min-h-[34rem] flex-col overflow-hidden rounded-2xl border border-line bg-surface" aria-labelledby="active-ticket-title">
                    <header class="flex flex-wrap items-start gap-3 border-b border-line px-4 py-4 sm:px-5">
                        <div class="min-w-0 flex-1">
                            <div class="mb-1 flex flex-wrap items-center gap-2">
                                <span class="font-mono text-[11px] text-muted">{{ $activeTicket->reference }}</span>
                                <span class="rounded-full bg-surface-2 px-2 py-0.5 text-[10px] font-bold text-muted">{{ $activeTicket->status->label() }}</span>
                                <span class="rounded-full bg-warning-soft px-2 py-0.5 text-[10px] font-bold text-warning-ink">{{ $activeTicket->priority->label() }}</span>
                            </div>
                            <h2 id="active-ticket-title" class="truncate text-base font-extrabold tracking-tight text-txt">{{ $activeTicket->subject }}</h2>
                            <p class="mt-0.5 text-xs text-muted">{{ $activeTicket->category->label() }} · {{ __('Opened :time', ['time' => $activeTicket->created_at->diffForHumans()]) }}</p>
                            @if (! empty($activeTicket->meta['related_reference']))
                                <p class="mt-1 font-mono text-[10px] text-primary">{{ $activeTicket->meta['related_reference'] }}</p>
                            @endif
                        </div>
                        @if ($activeTicket->status->isOpen())
                            <button type="button" wire:click="closeTicket" wire:confirm="{{ __('Close this ticket?') }}" class="inline-flex h-9 items-center gap-2 rounded-xl border border-line px-3 text-xs font-bold text-txt">
                                <x-lucide-circle-check class="size-4" />
                                {{ __('Close ticket') }}
                            </button>
                        @endif
                    </header>

                    <div x-ref="messages" class="max-h-[34rem] flex-1 space-y-4 overflow-y-auto px-4 py-5 sm:px-6">
                        @foreach ($activeTicket->messages->where('is_internal_note', false) as $message)
                            @if ($message->sender_type === \App\Enums\MessageSender::System)
                                <details wire:key="ticket-message-{{ $message->id }}" class="rounded-xl border border-dashed border-line bg-surface-2 p-3 text-xs text-muted">
                                    <summary class="cursor-pointer font-bold">{{ __('Chat transcript attached') }}</summary>
                                    <pre class="mt-2 whitespace-pre-wrap font-sans leading-relaxed">{{ $message->body }}</pre>
                                </details>
                            @else
                                @php($mine = $message->sender_type === \App\Enums\MessageSender::User)
                                <div wire:key="ticket-message-{{ $message->id }}" @class(['flex justify-end' => $mine, 'flex' => ! $mine])>
                                    <div class="max-w-[88%] sm:max-w-[76%]">
                                        <p @class(['mb-1 text-[11px] font-bold text-muted', 'text-right' => $mine])>{{ $mine ? __('You') : __('Support team') }}</p>
                                        <p @class([
                                            'whitespace-pre-wrap rounded-2xl px-4 py-3 text-sm leading-relaxed',
                                            'rounded-br-md bg-primary text-white' => $mine,
                                            'rounded-bl-md border border-line bg-surface-2 text-txt' => ! $mine,
                                        ])>{{ $message->body }}</p>
                                        <p @class(['mt-1 text-[10px] text-muted', 'text-right' => $mine])>{{ $message->created_at->format('M j, H:i') }}</p>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    @if ($activeTicket->status->isOpen())
                        <form wire:submit="reply" class="border-t border-line p-4 sm:p-5">
                            <label for="reply-body" class="sr-only">{{ __('Reply to support') }}</label>
                            <textarea id="reply-body" wire:model="replyBody" rows="3" maxlength="5000" class="w-full resize-y rounded-xl border border-line bg-surface-2 px-3 py-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/15" placeholder="{{ __('Write a reply…') }}"></textarea>
                            @error('replyBody')<p class="mt-1.5 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                            <div class="mt-3 flex justify-end">
                                <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-white transition hover:bg-primary-hover" wire:loading.attr="disabled" wire:target="reply">
                                    <x-lucide-send class="size-4" />
                                    {{ __('Send reply') }}
                                </button>
                            </div>
                        </form>
                    @else
                        <p class="border-t border-line bg-surface-2 px-4 py-3 text-xs leading-relaxed text-muted">{{ __('This ticket is closed. Talk to a person if you still need help.') }}</p>
                    @endif
                </section>
            @elseif ($assistantEnabled)
                <section class="flex min-h-[34rem] flex-col overflow-hidden rounded-2xl border border-line bg-surface" aria-labelledby="assistant-chat-title">
                    <header class="flex items-center justify-between gap-3 border-b border-line px-4 py-4 sm:px-5">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="relative grid size-10 shrink-0 place-items-center rounded-full bg-primary text-white">
                                <x-lucide-sparkles class="size-5" />
                                <span class="absolute bottom-0 right-0 size-2.5 rounded-full border-2 border-surface bg-success"></span>
                            </span>
                            <div class="min-w-0">
                                <h2 id="assistant-chat-title" class="truncate text-sm font-extrabold text-txt">{{ __(':app support assistant', ['app' => $siteName]) }}</h2>
                                <p class="mt-0.5 truncate text-xs text-muted">{{ __('Answers from approved help content') }}</p>
                            </div>
                        </div>
                        <button type="button" wire:click="restartChat" wire:confirm="{{ __('Start a new chat? Your existing support tickets will not be affected.') }}" class="inline-flex h-9 shrink-0 items-center gap-2 rounded-xl border border-line px-3 text-xs font-bold text-txt">
                            <x-lucide-rotate-ccw class="size-3.5" />
                            <span class="hidden sm:inline">{{ __('New chat') }}</span>
                        </button>
                    </header>

                    <div x-ref="messages" class="max-h-[32rem] min-h-0 flex-1 space-y-4 overflow-y-auto px-4 py-5 sm:px-6">
                        @foreach ($messages as $message)
                            @php($mine = $message->role === $chatRoleUser)
                            <div wire:key="chat-message-{{ $message->id }}" @class(['flex justify-end' => $mine, 'flex' => ! $mine])>
                                <div class="max-w-[90%] sm:max-w-[78%]">
                                    <p @class(['mb-1 text-[11px] font-bold text-muted', 'text-right' => $mine])>{{ $mine ? __('You') : __('Support assistant') }}</p>
                                    <div @class([
                                        'whitespace-pre-wrap rounded-2xl px-4 py-3 text-sm leading-relaxed',
                                        'rounded-br-md bg-primary text-white' => $mine,
                                        'rounded-bl-md border border-line bg-surface-2 text-txt' => ! $mine,
                                    ])>{{ (! $mine && $message->source === 'system') ? $assistantWelcome : $message->body }}</div>
                                    @if (! $mine && ($message->meta['needs_human'] ?? false) && $supportEnabled)
                                        <button type="button" wire:click="toggleComposer" class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-primary/10 px-3 py-2 text-xs font-extrabold text-primary hover:bg-primary/15">
                                            <x-lucide-ticket class="size-3.5" />
                                            {{ __('Talk to a person') }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($messages->count() <= 1 && $popularFaqs->isNotEmpty())
                        <div class="border-t border-line px-4 py-3 sm:px-5">
                            <p class="mb-2 text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Popular questions') }}</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($popularFaqs as $faq)
                                    <button
                                        type="button"
                                        wire:key="quick-faq-{{ $faq->id }}"
                                        x-on:click="$wire.ask($el.dataset.question)"
                                        data-question="{{ $faq->question }}"
                                        class="rounded-full border border-line bg-surface px-3 py-1.5 text-left text-xs font-bold text-txt transition hover:border-primary hover:text-primary"
                                    >{{ $faq->question }}</button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <form wire:submit="send" class="border-t border-line p-4 sm:p-5">
                        <label for="support-question" class="sr-only">{{ __('Your question') }}</label>
                        <div class="flex items-end gap-2">
                            <textarea id="support-question" wire:model="draft" rows="2" maxlength="2000" class="max-h-36 min-h-11 flex-1 resize-y rounded-xl border border-line bg-surface-2 px-3 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/15" placeholder="{{ __('Ask a question…') }}"></textarea>
                            <button type="submit" aria-label="{{ __('Send question') }}" class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary text-white transition hover:bg-primary-hover disabled:opacity-50" wire:loading.attr="disabled" wire:target="send,ask">
                                <x-lucide-send class="size-4" />
                            </button>
                        </div>
                        @error('draft')<p class="mt-1.5 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                        <p class="mt-2 text-[10px] leading-relaxed text-muted">{{ __('Please do not include passwords, one-time codes, recovery phrases, or full payment credentials.') }}</p>
                    </form>
                </section>
            @else
                <section class="rounded-2xl border border-line bg-surface p-6 sm:p-8">
                    <span class="grid size-11 place-items-center rounded-xl bg-primary/10 text-primary"><x-lucide-headphones class="size-5" /></span>
                    <h2 class="mt-4 text-lg font-extrabold text-txt">{{ __('The support assistant is unavailable right now.') }}</h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-muted">{{ __('You can still create a support ticket or browse the Help Center for approved answers.') }}</p>
                    <div class="mt-5 flex flex-wrap gap-2">
                        @if ($supportEnabled)
                            <button type="button" wire:click="toggleComposer" class="inline-flex h-10 items-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-white">
                                <x-lucide-message-circle class="size-4" /> {{ __('Talk to a person') }}
                            </button>
                        @endif
                        <a href="{{ route('help.index') }}" class="inline-flex h-10 items-center gap-2 rounded-xl border border-line px-4 text-sm font-bold text-txt">
                            <x-lucide-circle-help class="size-4" /> {{ __('Help Center') }}
                        </a>
                    </div>
                </section>
            @endif
        </main>
    </div>
</div>
