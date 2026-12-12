<?php

use App\Enums\ChatRole;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Livewire\Support\Overview;
use App\Models\Faq;
use App\Models\Setting;
use App\Models\SupportChatMessage;
use App\Models\SupportChatSession;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Support\SupportChatService;
use Database\Seeders\FaqSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('requires authentication to open app support', function (): void {
    $this->get(route('support.index'))
        ->assertRedirect(route('login'));
});

it('renders the authenticated support route instead of the placeholder', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    $this->withoutVite();
    Setting::query()->where('key', 'site.name')->update(['value' => 'Northstar']);
    Setting::flush();
    $user = User::factory()->create(['email_verified_at' => now()]);
    $this->actingAs($user);

    $this->get(route('support.index'))
        ->assertOk()
        ->assertSee('Northstar support assistant')
        ->assertDontSee('Greenland support assistant')
        ->assertSee('Your tickets')
        ->assertSee('Contact support directly')
        ->assertSee('Direct email and phone details are not configured yet.')
        ->assertSee('Talk to a person')
        ->assertDontSee('New ticket')
        ->assertDontSee('This app route is registered and ready for its page implementation.');
});

it('shows direct support links from the public support settings', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    Setting::query()->where('key', 'site.support_email')->update(['value' => 'help@example.test']);
    Setting::query()->where('key', 'site.support_phone')->update(['value' => '+1 (202) 555-0144']);
    Setting::flush();
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(Overview::class)
        ->assertSee('mailto:help@example.test', false)
        ->assertSee('help@example.test')
        ->assertSee('tel:+12025550144', false)
        ->assertSee('+1 (202) 555-0144')
        ->assertDontSee('Direct email and phone details are not configured yet.');
});

it('uses product-aligned support categories and accepts them for new requests', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(Overview::class)
        ->call('toggleComposer')
        ->assertSet('composerOpen', true)
        ->assertSeeText('Social media marketing & engagement')
        ->assertSeeText('Temporary numbers & SMS')
        ->assertSeeText('Mobile data & eSIM')
        ->assertSeeText('P2P marketplace')
        ->assertDontSeeText('Investment')
        ->assertDontSeeText('Trading')
        ->set('newCategory', 'mobile_data_esim')
        ->set('newPriority', 'normal')
        ->set('newSubject', 'My eSIM has not activated')
        ->set('newBody', 'Please help me troubleshoot my eSIM.')
        ->call('createTicket')
        ->assertHasNoErrors();

    expect(SupportTicket::query()->where('user_id', $user->getKey())->sole()->category)
        ->toBe(TicketCategory::MobileDataEsim);
});

it('renders an existing chat welcome message with the current application name', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    $user = User::factory()->create();
    $this->actingAs($user);

    app(SupportChatService::class)->ensureSession($user);

    Setting::query()->where('key', 'site.name')->update(['value' => 'Northstar']);
    Setting::flush();

    Livewire::test(Overview::class)
        ->assertSeeText('Hi, I’m the Northstar support assistant.')
        ->assertDontSeeText('Hi, I’m the Greenland support assistant.');
});

it('rejects legacy finance categories for new support requests', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(Overview::class)
        ->set('newCategory', 'investment')
        ->set('newPriority', 'normal')
        ->set('newSubject', 'Request')
        ->set('newBody', 'Please help.')
        ->call('createTicket')
        ->assertHasErrors(['newCategory']);

    $this->assertDatabaseCount('support_tickets', 0);
});

it('answers a published FAQ and stores the assistant conversation', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    Setting::query()->where('key', 'site.name')->update(['value' => 'Northstar']);
    Setting::flush();
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(Overview::class)
        ->set('draft', 'Does the platform hold payments in escrow?')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSeeText('Do not assume that a payment or displayed balance is escrow.')
        ->assertSeeText('Answers are based on approved help content');

    $session = SupportChatSession::query()->where('user_id', $user->getKey())->firstOrFail();
    $messages = $session->messages;

    expect($messages)->toHaveCount(3)
        ->and($messages->where('role', ChatRole::Assistant)->first()->body)
        ->toContain('Hi, I’m the Northstar support assistant.')
        ->and($messages->where('role', ChatRole::User)->last()->body)
        ->toBe('Does the platform hold payments in escrow?')
        ->and($messages->where('role', ChatRole::Assistant)->last()->source)
        ->toBe('faq');
});

it('offers human support when configured answers and FAQs do not match', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    Faq::query()->create([
        'category' => 'Private',
        'question' => 'Can you change the legal ownership of my account today?',
        'answer' => 'This unpublished answer must not be used.',
        'locale' => 'en',
        'is_published' => false,
        'is_featured' => false,
    ]);
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(Overview::class)
        ->set('draft', 'Can you change the legal ownership of my account today?')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSeeText('I could not find a reliable answer to that.')
        ->assertSeeText('Talk to a person')
        ->assertDontSeeText('This unpublished answer must not be used.');

    $session = SupportChatSession::query()->where('user_id', $user->getKey())->firstOrFail();
    $assistantMessage = SupportChatMessage::query()
        ->where('support_chat_session_id', $session->getKey())
        ->where('role', ChatRole::Assistant)
        ->orderByDesc('id')
        ->firstOrFail();

    expect($assistantMessage->source)->toBe('fallback')
        ->and($assistantMessage->meta['needs_human'])->toBeTrue();
});

it('redacts sensitive values before storing support questions', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(Overview::class)
        ->set('draft', 'My card is 4111111111111111 and my password is example-password')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSeeText('For your safety');

    $message = SupportChatMessage::query()
        ->where('role', ChatRole::User)
        ->latest('id')
        ->firstOrFail();

    expect($message->body)
        ->toContain('[card number removed]')
        ->toContain('password [removed]');

    expect(\str_contains($message->body, '4111111111111111'))->toBeFalse();
    expect(\str_contains($message->body, 'example-password'))->toBeFalse();
});

it('escapes user-supplied markup in the support conversation', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(Overview::class)
        ->set('draft', '<script>alert(1)</script>')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee('<script>', false);
});

it('creates and replies to an owned support ticket with a chat transcript', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Livewire::test(Overview::class)
        ->set('newCategory', 'security')
        ->set('newPriority', 'normal')
        ->set('newSubject', 'Someone accessed my account')
        ->set('newReference', 'ORD-123')
        ->set('newBody', 'I noticed an unfamiliar sign-in.')
        ->call('createTicket')
        ->assertHasNoErrors()
        ->assertSeeText('Someone accessed my account');

    $ticket = SupportTicket::query()->where('user_id', $user->getKey())->firstOrFail();

    expect($ticket->priority)->toBe(TicketPriority::High)
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->meta['related_reference'])->toBe('ORD-123');

    $this->assertDatabaseHas('support_ticket_messages', [
        'support_ticket_id' => $ticket->getKey(),
        'sender_type' => 'user',
        'body' => 'I noticed an unfamiliar sign-in.',
    ]);

    $this->assertDatabaseHas('support_ticket_messages', [
        'support_ticket_id' => $ticket->getKey(),
        'sender_type' => 'system',
    ]);

    $component->set('replyBody', 'I can provide the approximate sign-in time.')
        ->call('reply')
        ->assertHasNoErrors()
        ->assertSeeText('I can provide the approximate sign-in time.');

    expect($ticket->fresh()->status)->toBe(TicketStatus::AwaitingSupport);
    $this->assertDatabaseHas('support_ticket_messages', [
        'support_ticket_id' => $ticket->getKey(),
        'sender_type' => 'user',
        'body' => 'I can provide the approximate sign-in time.',
    ]);
});

it('enforces the configured limit on open support tickets', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    Setting::query()->where('key', 'support.max_open_tickets')->update(['value' => '1']);
    Setting::flush();
    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Livewire::test(Overview::class)
        ->set('newCategory', 'other')
        ->set('newPriority', 'normal')
        ->set('newSubject', 'First support request')
        ->set('newBody', 'Please help with my account.')
        ->call('createTicket')
        ->assertHasNoErrors()
        ->set('newSubject', 'Second support request')
        ->set('newBody', 'I have another issue.')
        ->call('toggleComposer')
        ->assertSet('composerOpen', true)
        ->assertSeeText('Contact the support team')
        ->assertDontSeeText('New ticket')
        ->call('createTicket')
        ->assertHasErrors(['newSubject']);

    expect(SupportTicket::query()->where('user_id', $user->getKey())->count())->toBe(1);
    $component->assertSeeText('You already have 1 open ticket.');
});

it('does not let a user open another user support ticket', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    $owner = User::factory()->create();
    $this->actingAs($owner);

    Livewire::test(Overview::class)
        ->set('newCategory', 'other')
        ->set('newPriority', 'normal')
        ->set('newSubject', 'Private support request')
        ->set('newBody', 'Private details.')
        ->call('createTicket')
        ->assertHasNoErrors();

    $ticket = SupportTicket::query()->where('user_id', $owner->getKey())->firstOrFail();
    $otherUser = User::factory()->create();
    $this->actingAs($otherUser);

    Livewire::test(Overview::class)
        ->call('openTicket', $ticket->reference)
        ->assertSet('activeTicketId', null)
        ->assertDontSeeText('Private support request');

    $this->assertDatabaseCount('support_tickets', 1);
    $this->assertDatabaseCount('support_ticket_messages', 2);
});
