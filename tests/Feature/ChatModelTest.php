<?php

use App\Enums\UserRole;
use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('a user has one conversation with many messages', function () {
    $user = User::factory()->create();
    $conversation = Conversation::factory()->for($user)->create();
    ChatMessage::factory()->count(3)->for($conversation)->create();

    expect($user->conversation->is($conversation))->toBeTrue();
    expect($conversation->messages)->toHaveCount(3);
});

test('a user cannot have two conversations', function () {
    $user = User::factory()->create();
    Conversation::factory()->for($user)->create();

    Conversation::factory()->for($user)->create();
})->throws(QueryException::class);

test('deleting a customer removes the conversation and its messages', function () {
    $user = User::factory()->create();
    $conversation = Conversation::factory()->for($user)->create();
    ChatMessage::factory()->count(2)->for($conversation)->create();

    $user->delete();

    expect(Conversation::count())->toBe(0);
    expect(ChatMessage::count())->toBe(0);
});

test('a reply from the shop survives when the admin account is deleted', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $conversation = Conversation::factory()->create();
    $reply = ChatMessage::factory()->for($conversation)->create([
        'sender_id' => $admin->id,
        'is_from_customer' => false,
    ]);

    $admin->delete();

    $reply->refresh();

    expect($reply->sender_id)->toBeNull();
    expect($reply->is_from_customer)->toBeFalse();
});
