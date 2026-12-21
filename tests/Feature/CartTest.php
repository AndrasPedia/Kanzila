<?php

use App\Enums\UserRole;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('a customer can send a message to the shop', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::shop.chat')
        ->set('body', '  Apakah Headphone Nirkabel ready?  ')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('body', '');

    $message = ChatMessage::first();

    expect($message->body)->toBe('Apakah Headphone Nirkabel ready?');
    expect($message->is_from_customer)->toBeTrue();
    expect($message->sender_id)->toBe($user->id);
    expect($user->conversation->last_message_at)->not->toBeNull();
});

test('an empty or too long message is rejected', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::shop.chat')
        ->set('body', '   ')
        ->call('send')
        ->assertHasErrors('body');

    Livewire::test('pages::shop.chat')
        ->set('body', str_repeat('a', 1001))
        ->call('send')
        ->assertHasErrors('body');

    expect(ChatMessage::count())->toBe(0);
});

test('message text is escaped so scripts cannot run', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $conversation = app(ChatService::class)->conversationFor($user);
    app(ChatService::class)->send($conversation, $user, '<script>alert(1)</script>');

    $this->get(route('chat'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});

test('a customer only sees their own conversation', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $otherConversation = app(ChatService::class)->conversationFor($other);
    app(ChatService::class)->send($otherConversation, $other, 'Pesan rahasia orang lain');

    $this->actingAs($user);

    $this->get(route('chat'))
        ->assertOk()
        ->assertDontSee('Pesan rahasia orang lain');
});

test('opening the chat marks shop replies as read', function () {
    $user = User::factory()->create();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $service = app(ChatService::class);

    $conversation = $service->conversationFor($user);
    $reply = $service->send($conversation, $admin, 'Halo, stok masih ada.');

    expect($reply->is_from_customer)->toBeFalse();
    expect($service->unreadForCustomer($user))->toBe(1);

    $this->actingAs($user);
    Livewire::test('pages::shop.chat');

    expect($service->unreadForCustomer($user))->toBe(0);
    expect($reply->fresh()->read_at)->not->toBeNull();
});

test('the customers own messages are not marked read by opening the chat', function () {
    $user = User::factory()->create();
    $service = app(ChatService::class);

    $mine = $service->send($service->conversationFor($user), $user, 'Halo');

    $this->actingAs($user);
    Livewire::test('pages::shop.chat');

    expect($mine->fresh()->read_at)->toBeNull();
    expect($service->unreadForAdmin())->toBe(1);
});

test('sending too many messages in a minute is blocked', function () {
    $this->actingAs(User::factory()->create());

    $component = Livewire::test('pages::shop.chat');

    foreach (range(1, 10) as $i) {
        $component->set('body', "Pesan {$i}")->call('send')->assertHasNoErrors();
    }

    $component->set('body', 'Pesan ke-11')->call('send')->assertHasErrors('body');

    expect(ChatMessage::count())->toBe(10);
});

test('the shop side counts unread across all conversations', function () {
    $service = app(ChatService::class);

    $a = User::factory()->create();
    $b = User::factory()->create();

    $service->send($service->conversationFor($a), $a, 'Dari A');
    $service->send($service->conversationFor($b), $b, 'Dari B');

    expect($service->unreadForAdmin())->toBe(2);

    $service->markRead($a->conversation, asAdmin: true);

    expect($service->unreadForAdmin())->toBe(1);
});

test('admins cannot open the customer chat', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $this->get(route('chat'))->assertForbidden();
});
