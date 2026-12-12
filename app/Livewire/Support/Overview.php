<?php

namespace App\Livewire\Support;

use App\Enums\ChatRole;
use App\Enums\MessageSender;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Faq;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Support\SensitiveDataRedactor;
use App\Services\Support\SupportChatService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Support')]
class Overview extends Component
{
    use WithPagination;

    public string $draft = '';

    public string $ticketFilter = 'open';

    public ?int $activeTicketId = null;

    public bool $composerOpen = false;

    public string $newCategory = 'other';

    public string $newPriority = 'normal';

    public string $newSubject = '';

    public string $newReference = '';

    public string $newBody = '';

    public string $replyBody = '';

    public function render(SupportChatService $chat): View
    {
        $user = $this->user();
        $assistantEnabled = setting_bool('support.assistant_enabled', true);
        $session = $assistantEnabled ? $chat->ensureSession($user) : null;
        $tickets = $this->ticketQuery($user)->paginate(6);

        if ($tickets->isEmpty() && $tickets->currentPage() > 1) {
            $this->setPage($tickets->lastPage());
            $tickets = $this->ticketQuery($user)->paginate(6);
        }

        $activeTicket = $this->activeTicketId === null
            ? null
            : SupportTicket::query()
                ->forUser($user)
                ->with(['messages.author', 'messages.staffAuthor'])
                ->find($this->activeTicketId);

        $phone = $this->supportPhone();

        return view('livewire.support.overview', [
            'assistantEnabled' => $assistantEnabled,
            'supportEnabled' => setting_bool('support.enabled', true),
            'session' => $session,
            'assistantWelcome' => $chat->welcomeMessage(),
            'messages' => $session?->messages ?? collect(),
            'tickets' => $tickets,
            'activeTicket' => $activeTicket,
            'popularFaqs' => Faq::query()
                ->published()
                ->where('is_featured', true)
                ->whereIn('locale', array_values(array_unique([app()->getLocale(), 'en'])))
                ->limit(4)
                ->get(),
            'supportEmail' => $this->supportEmail(),
            'supportPhone' => $phone['display'],
            'supportPhoneLink' => $phone['link'],
            'supportHours' => (string) setting_public('support.business_hours', ''),
            'chatRoleUser' => ChatRole::User,
        ]);
    }

    public function switchTicketFilter(string $filter): void
    {
        $this->ticketFilter = \in_array($filter, ['open', 'all', 'closed'], true) ? $filter : 'open';
        $this->resetPage();
    }

    public function ask(string $text): void
    {
        $this->draft = $text;
        $this->send();
    }

    public function send(?SupportChatService $chat = null): void
    {
        if (! setting_bool('support.assistant_enabled', true)) {
            throw ValidationException::withMessages([
                'draft' => __('The support assistant is currently unavailable. Please open a support ticket.'),
            ]);
        }

        $this->validate([
            'draft' => ['required', 'string', 'max:2000'],
        ]);

        $text = trim($this->draft);

        if ($text === '') {
            $this->addError('draft', __('Please enter a question.'));

            return;
        }

        $chat ??= app(SupportChatService::class);
        $user = $this->user();
        $session = $chat->ensureSession($user);

        $chat->ask($user, $session, $text);
        $this->draft = '';
        $this->dispatch('support-scroll');
    }

    public function restartChat(SupportChatService $chat): void
    {
        abort_unless(setting_bool('support.assistant_enabled', true), 404);

        $chat->restart($this->user());
        $this->activeTicketId = null;
        $this->composerOpen = false;
        $this->dispatch('support-scroll');
    }

    public function toggleComposer(): void
    {
        if (! setting_bool('support.enabled', true)) {
            throw ValidationException::withMessages([
                'newSubject' => __('New support tickets are currently unavailable.'),
            ]);
        }

        $this->composerOpen = ! $this->composerOpen;
        $this->activeTicketId = null;
    }

    public function openTicket(string $reference): void
    {
        $ticket = SupportTicket::query()
            ->forUser($this->user())
            ->where('reference', $reference)
            ->first();

        if ($ticket === null) {
            $this->dispatch('notify', type: 'error', message: __('That ticket is unavailable.'));

            return;
        }

        $this->activeTicketId = $ticket->getKey();
        $this->composerOpen = false;
    }

    public function openAssistant(): void
    {
        abort_unless(setting_bool('support.assistant_enabled', true), 404);

        $this->activeTicketId = null;
        $this->composerOpen = false;
    }

    public function createTicket(SupportChatService $chat, SensitiveDataRedactor $redactor): void
    {
        if (! setting_bool('support.enabled', true)) {
            throw ValidationException::withMessages([
                'newSubject' => __('New support tickets are currently unavailable.'),
            ]);
        }

        $this->validate([
            'newCategory' => ['required', Rule::in(TicketCategory::selectableValues())],
            'newPriority' => ['required', Rule::in(TicketPriority::values())],
            'newSubject' => ['required', 'string', 'max:150'],
            'newReference' => ['nullable', 'string', 'max:64'],
            'newBody' => ['required', 'string', 'max:5000'],
        ]);

        $user = $this->user();
        $maximum = max(0, (int) setting('support.max_open_tickets', 5));

        $category = TicketCategory::from($this->newCategory);
        $priority = TicketPriority::from($this->newPriority);

        if ($category === TicketCategory::Security
            && \in_array($priority, [TicketPriority::Low, TicketPriority::Normal], true)) {
            $priority = TicketPriority::High;
        }

        $ticket = DB::transaction(function () use ($user, $category, $priority, $chat, $redactor, $maximum): SupportTicket {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $openCount = SupportTicket::query()
                ->forUser($user)
                ->whereNotIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])
                ->count();

            if ($openCount >= $maximum) {
                throw ValidationException::withMessages([
                    'newSubject' => trans_choice(
                        'You already have :count open ticket. Please wait for a reply before opening more.|You already have :count open tickets. Please wait for a reply before opening more.',
                        $openCount,
                        ['count' => $openCount],
                    ),
                ]);
            }

            $subject = $redactor->redact(trim($this->newSubject))['text'];
            $reference = $redactor->redact(trim($this->newReference))['text'];
            $body = $redactor->redact(trim($this->newBody))['text'];
            $ticket = SupportTicket::query()->create([
                'user_id' => $user->getKey(),
                'subject' => $subject,
                'category' => $category,
                'priority' => $priority,
                'status' => TicketStatus::Open,
                'last_reply_at' => now(),
                'last_reply_by' => MessageSender::User->value,
                'meta' => [
                    'source' => 'support_page',
                    'related_reference' => $reference !== '' ? $reference : null,
                ],
            ]);

            $ticket->messages()->create([
                'sender_type' => MessageSender::User,
                'user_id' => $user->getKey(),
                'body' => $body,
            ]);

            $session = setting_bool('support.assistant_enabled', true) ? $chat->currentSession($user) : null;

            if ($session !== null) {
                $ticket->messages()->create([
                    'sender_type' => MessageSender::System,
                    'body' => __('Chat transcript attached:')."\n".$chat->transcript($session),
                ]);
            }

            return $ticket;
        });

        $this->dispatch('notify', type: 'success', message: __('Support ticket :reference created.', ['reference' => $ticket->reference]));
        $this->activeTicketId = $ticket->getKey();
        $this->composerOpen = false;
        $this->reset(['newSubject', 'newReference', 'newBody']);
        $this->newCategory = TicketCategory::Other->value;
        $this->newPriority = TicketPriority::Normal->value;
        $this->resetPage();
        $this->dispatch('support-scroll');
    }

    public function reply(SensitiveDataRedactor $redactor): void
    {
        $this->validate([
            'replyBody' => ['required', 'string', 'max:5000'],
        ]);

        $ticket = $this->ownedTicket();

        if (! $ticket->status->isOpen()) {
            throw ValidationException::withMessages([
                'replyBody' => __('This ticket is closed.'),
            ]);
        }

        $ticket->messages()->create([
            'sender_type' => MessageSender::User,
            'user_id' => $this->user()->getKey(),
            'body' => $redactor->redact(trim($this->replyBody))['text'],
        ]);

        $ticket->recordReply(MessageSender::User);
        $this->replyBody = '';
        $this->dispatch('support-scroll');
    }

    public function closeTicket(): void
    {
        $ticket = $this->ownedTicket();

        if (! $ticket->status->isOpen()) {
            throw ValidationException::withMessages([
                'replyBody' => __('This ticket is already closed.'),
            ]);
        }

        $ticket->close();
    }

    private function ticketQuery(User $user): Builder
    {
        $query = SupportTicket::query()
            ->forUser($user)
            ->latest('last_reply_at')
            ->latest('id');

        if ($this->ticketFilter === 'open') {
            $query->whereNotIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value]);
        } elseif ($this->ticketFilter === 'closed') {
            $query->whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value]);
        }

        return $query;
    }

    private function ownedTicket(): SupportTicket
    {
        return SupportTicket::query()
            ->forUser($this->user())
            ->with('messages')
            ->findOrFail($this->activeTicketId);
    }

    private function supportEmail(): string
    {
        $email = setting_public('site.support_email', '');

        return \is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? trim($email) : '';
    }

    /**
     * @return array{display: string, link: string}
     */
    private function supportPhone(): array
    {
        $phone = setting_public('site.support_phone', '');

        if (! \is_string($phone) || preg_match('/\A\+?[0-9().\-\s]+\z/', $phone) !== 1) {
            return ['display' => '', 'link' => ''];
        }

        $link = preg_replace('/[^0-9+]/', '', $phone);

        if (! \is_string($link) || preg_match('/\d/', $link) !== 1) {
            return ['display' => '', 'link' => ''];
        }

        return ['display' => trim($phone), 'link' => $link];
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
