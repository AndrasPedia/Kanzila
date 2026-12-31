<?php

use App\Models\ChatMessage;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->sellerUser = User::factory()->createOne();
    $this->store = SellerProfile::factory()->for($this->sellerUser)->state(['status' => 'approved'])->createOne();
    $this->product = Product::factory()->createOne([
        'seller_profile_id' => $this->store->id,
        'approval_status' => 'approved',
        'is_active' => true,
        'stock' => 10,
        'name' => 'Kipas Meja Lipat',
    ]);
    $this->buyer = User::factory()->createOne();
});

test('the ask the seller button attaches the product to the message box', function () {
    $component = Livewire::actingAs($this->buyer)
        ->withQueryParams(['produk' => $this->product->slug])
        ->test('pages::shop.chat');

    expect($component->instance()->attachedProduct?->id)->toBe($this->product->id);
});

test('the product is attached only to the first message', function () {
    Livewire::actingAs($this->buyer)
        ->withQueryParams(['produk' => $this->product->slug])
        ->test('pages::shop.chat')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('productId', null)
        ->assertSet('productSlug', '')
        ->set('body', 'Pesan kedua tanpa produk')
        ->call('send');

    $messages = ChatMessage::query()->orderBy('id')->get();

    expect($messages)->toHaveCount(2)
        ->and($messages[0]->product_id)->toBe($this->product->id)
        ->and($messages[1]->product_id)->toBeNull();
});

test('the buyer can remove the product before sending', function () {
    Livewire::actingAs($this->buyer)
        ->withQueryParams(['produk' => $this->product->slug])
        ->test('pages::shop.chat')
        ->call('removeProduct')
        ->call('send');

    expect(ChatMessage::query()->firstOrFail()->product_id)->toBeNull();
});

test('a normal message has no product', function () {
    Livewire::actingAs($this->buyer)
        ->withQueryParams(['toko' => $this->store->slug])
        ->test('pages::shop.chat')
        ->set('body', 'Halo, apakah buka?')
        ->call('send');

    expect(ChatMessage::query()->firstOrFail()->product_id)->toBeNull();
});

test('the chat service stores the product on the message', function () {
    $service = app(ChatService::class);
    $conversation = $service->conversationFor($this->buyer, $this->store);

    $message = $service->send($conversation, $this->buyer, 'Tanya produk', $this->product);

    expect($message->product_id)->toBe($this->product->id)
        ->and($message->product?->is($this->product))->toBeTrue();
});

test('the seller sees the product card in the conversation', function () {
    $service = app(ChatService::class);
    $conversation = $service->conversationFor($this->buyer, $this->store);
    $service->send($conversation, $this->buyer, 'Apakah stok ada?', $this->product);

    Livewire::actingAs($this->sellerUser->fresh())
        ->test('pages::seller.chat')
        ->call('open', $conversation->id)
        ->assertSeeHtml(route('shop.product', $this->product->slug));
});

test('the product card shows the name and links to the product', function () {
    $this->blade('<x-chat.product-card :product="$product" />', ['product' => $this->product])
        ->assertSee('Kipas Meja Lipat')
        ->assertSee(route('shop.product', $this->product->slug));
});

test('the product card does not link to an inactive product', function () {
    $this->product->update(['is_active' => false]);

    $this->blade('<x-chat.product-card :product="$product" />', ['product' => $this->product->fresh()])
        ->assertSee('Kipas Meja Lipat')
        ->assertDontSee(route('shop.product', $this->product->slug));
});
