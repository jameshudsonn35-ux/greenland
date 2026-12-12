<?php

namespace App\Services\Support;

use App\Enums\ChatRole;
use App\Models\SupportChatMessage;
use App\Models\SupportChatSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SupportChatService
{
    public function __construct(
        private readonly SupportAssistant $assistant,
        private readonly SensitiveDataRedactor $redactor,
    ) {}

    public function welcomeMessage(): string
    {
        $siteName = trim((string) setting('site.name', config('app.name')));
        $siteName = $siteName !== '' ? $siteName : (string) config('app.name');

        return __('Hi, I’m the :app support assistant. I answer from approved help content and will direct you to our support team when I’m unsure.', [
            'app' => $siteName,
        ]);
    }

    public function ensureSession(User $user): SupportChatSession
    {
        $welcomeMessage = $this->welcomeMessage();

        return DB::transaction(function () use ($user, $welcomeMessage): SupportChatSession {
            $session = SupportChatSession::query()
                ->forUser($user)
                ->where('status', 'active')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($session !== null) {
                return $session;
            }

            $session = SupportChatSession::query()->create([
                'user_id' => $user->getKey(),
                'status' => 'active',
                'last_activity_at' => now(),
            ]);

            $session->messages()->create([
                'role' => ChatRole::Assistant,
                'body' => $welcomeMessage,
                'source' => 'system',
            ]);

            return $session;
        });
    }

    public function currentSession(User $user): ?SupportChatSession
    {
        return SupportChatSession::query()
            ->forUser($user)
            ->where('status', 'active')
            ->latest('id')
            ->first();
    }

    public function ask(User $user, SupportChatSession $session, string $text): void
    {
        abort_unless($session->isOwnedBy($user), 404);

        $redacted = $this->redactor->redact(trim($text));
        $session->messages()->create([
            'role' => ChatRole::User,
            'body' => $redacted['text'],
            'source' => 'user',
        ]);

        $answer = $this->assistant->answer($redacted['text']);

        if ($redacted['wasRedacted']) {
            $answer['body'] .= "\n\n".__('For your safety, sensitive values were removed before your message was saved. Never share passwords, one-time codes, recovery phrases, or full payment credentials.');
        }

        $session->messages()->create([
            'role' => ChatRole::Assistant,
            'body' => $answer['body'],
            'source' => $answer['source'],
            'meta' => $answer['meta'],
        ]);

        $session->forceFill([
            'last_activity_at' => now(),
            'miss_count' => $answer['source'] === 'fallback' ? $session->miss_count + 1 : 0,
        ])->save();
    }

    public function restart(User $user): SupportChatSession
    {
        $session = $this->currentSession($user);

        if ($session !== null) {
            $session->forceFill([
                'status' => 'ended',
                'ended_at' => now(),
                'last_activity_at' => now(),
            ])->save();
        }

        return $this->ensureSession($user);
    }

    public function transcript(SupportChatSession $session): string
    {
        return $session->messages()
            ->orderBy('id')
            ->get()
            ->map(fn (SupportChatMessage $message): string => strtoupper($message->role->value).': '.$message->body)
            ->implode("\n\n");
    }
}
