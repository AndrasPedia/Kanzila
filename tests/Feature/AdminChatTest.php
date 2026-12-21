<?php

use App\Enums\UserRole;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function adminUser(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function customerWithMessage(string $name, string $text = 'Halo, mau tanya.'): User
{
    $customer = User::factory()->create(['name' => $name]);
    $service = app(ChatService::class);

    $service->send($service->conversationFor($customer), $customer, $text);

    return $customer;
}

test('the inbox lists conversations that have messages', function () {
    customerWithMessage('Budi Santoso');
    // Pelanggan yang hanya membuka halaman chat (tanpa pesan) tidak ditampilkan.
    app(ChatService::class)->conversationFor(User::factory()->create(['name' => 'Citra Kosong']));

    $this->actingAs(adminUser());

    $this->get(route('admin.chat'))
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertDontSee('Citra Kosong');
});

test('opening a conversation marks only its customer messages as read', function () {
    $budi = customerWithMessage('Budi Santoso');
    $citra = customerWithMessage('Citra Lestari');

    $service = app(ChatService::class);
    expect($service->unreadForAdmin())->toBe(2);

    $this->actingAs(adminUser());

    Livewire::test('pages::admin.chat')
        ->call('open', $budi->conversation->id)
        ->assertSee('Halo, mau tanya.');

    expect($budi->conversation->messages()->whereNull('read_at')->count())->toBe(0);
    expect($citra->conversation->messages()->whereNull('read_at')->count())->toBe(1);
    expect($service->unreadForAdmin())->toBe(1);
});

test('a conversation opened from the url is marked read on load', function () {
    $budi = customerWithMessage('Budi Santoso');

    $this->actingAs(adminUser());

    Livewire::withQueryParams(['c' => $budi->conversation->id])
        ->test('pages::admin.chat')
        ->assertSee('Budi Santoso');

    expect(app(ChatService::class)->unreadForAdmin())->toBe(0);
});

test('an admin can reply and the customer receives it', function () {
    $budi = customerWithMessage('Budi Santoso');
    $admin = adminUser();

    $this->actingAs($admin);

    Livewire::test('pages::admin.chat')
        ->call('open', $budi->conversation->id)
        ->set('body', 'Stok masih ada, silakan dipesan.')
        ->call('reply')
        ->assertHasNoErrors()
        ->assertSet('body', '');

    $reply = ChatMessage::latest('id')->first();

    expect($reply->body)->toBe('Stok masih ada, silakan dipesan.');
    expect($reply->is_from_customer)->toBeFalse();
    expect($reply->sender_id)->toBe($admin->id);
    expect(app(ChatService::class)->unreadForCustomer($budi))->toBe(1);
});

test('an empty reply is rejected', function () {
    $budi = customerWithMessage('Budi Santoso');

    $this->actingAs(adminUser());

    Livewire::test('pages::admin.chat')
        ->call('open', $budi->conversation->id)
        ->set('body', '   ')
        ->call('reply')
        ->assertHasErrors('body');

    expect(ChatMessage::count())->toBe(1);
});

test('the inbox can be searched by customer name', function () {
    customerWithMessage('Budi Santoso');
    customerWithMessage('Citra Lestari');

    $this->actingAs(adminUser());

    Livewire::test('pages::admin.chat')
        ->set('search', 'Budi')
        ->assertSee('Budi Santoso')
        ->assertDontSee('Citra Lestari');
});

test('an unknown conversation id shows no conversation and does not fail', function () {
    $this->actingAs(adminUser());

    $component = Livewire::test('pages::admin.chat')
        ->set('conversationId', 999999)
        ->assertOk();

    expect($component->instance()->selected)->toBeNull();
});

test('the first reply from the shop opens the thread for the customer', function () {
    $budi = customerWithMessage('Budi Santoso');
    $admin = adminUser();

    app(ChatService::class)->send($budi->conversation, $admin, 'Balasan dari toko');

    $this->actingAs($budi);

    $this->get(route('chat'))
        ->assertOk()
        ->assertSee('Balasan dari toko');
});
