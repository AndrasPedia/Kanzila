<?php

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function shopReplyTo(User $customer, string $text = 'Balasan toko'): void
{
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $service = app(ChatService::class);

    $service->send($service->conversationFor($customer), $admin, $text);
}

function customerMessage(User $customer, string $text = 'Pertanyaan'): void
{
    $service = app(ChatService::class);

    $service->send($service->conversationFor($customer), $customer, $text);
}

test('the badge counts unread shop replies for a customer', function () {
    $customer = User::factory()->create();
    shopReplyTo($customer);
    shopReplyTo($customer);

    $this->actingAs($customer);

    expect(Livewire::test('pages::chat.unread-badge')->instance()->unread)->toBe(2);
});

test('the badge counts unread customer messages for an admin', function () {
    customerMessage(User::factory()->create());
    customerMessage(User::factory()->create());

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    expect(Livewire::test('pages::chat.unread-badge')->instance()->unread)->toBe(2);
});

test('the badge is empty when nothing is unread', function () {
    $this->actingAs(User::factory()->create());

    expect(Livewire::test('pages::chat.unread-badge')->instance()->unread)->toBe(0);
});

test('reading the chat tells the badge to refresh only when something was read', function () {
    $customer = User::factory()->create();
    shopReplyTo($customer);

    $this->actingAs($customer);

    Livewire::test('pages::shop.chat')->assertDispatched('chat-read');
    Livewire::test('pages::shop.chat')->assertNotDispatched('chat-read');
});

test('the ask the seller button prefills the message with the product name', function () {
    $product = Product::factory()->create();

    $this->actingAs(User::factory()->create());

    Livewire::withQueryParams(['produk' => $product->slug])
        ->test('pages::shop.chat')
        ->assertSet('body', 'Halo, saya ingin bertanya tentang produk "'.$product->name.'". ');
});

test('inactive or unknown products do not prefill the message', function () {
    $inactive = Product::factory()->inactive()->create();

    $this->actingAs(User::factory()->create());

    Livewire::withQueryParams(['produk' => $inactive->slug])
        ->test('pages::shop.chat')
        ->assertSet('body', '');

    Livewire::withQueryParams(['produk' => 'produk-yang-tidak-ada'])
        ->test('pages::shop.chat')
        ->assertSet('body', '');
});

test('the ask the seller button is shown to guests and customers but not admins', function () {
    $product = Product::factory()->create();

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertSee('Tanya Penjual');

    $this->actingAs(User::factory()->create());

    $this->get(route('shop.product', $product->slug))
        ->assertSee('Tanya Penjual');

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertDontSee('Tanya Penjual');
});

test('the admin sees the number of unread messages in the layout badge', function () {
    customerMessage(User::factory()->create());

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    expect(app(ChatService::class)->unreadForAdmin())->toBe(1);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSeeLivewire('pages::chat.unread-badge');

    Livewire::test('pages::chat.unread-badge')->assertSee('1');
});
