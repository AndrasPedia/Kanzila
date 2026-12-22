<?php

use App\Enums\UserRole;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function chatSellerUser(): User
{
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->state(['status' => 'approved'])->create();

    return $user->fresh();
}

function chatSellerProduct(User $seller): Product
{
    return Product::factory()->create([
        'seller_profile_id' => $seller->sellerProfile->id,
        'approval_status' => 'approved',
        'is_active' => true,
        'stock' => 10,
    ]);
}

function chatBuyerMessage(User $buyer, SellerProfile $store, string $text = 'Apakah stok masih ada?'): Conversation
{
    $service = app(ChatService::class);
    $conversation = $service->conversationFor($buyer, $store);

    $service->send($conversation, $buyer, $text);

    return $conversation;
}

test('the ask the seller button opens the chat with the products seller', function () {
    $seller = chatSellerUser();
    $product = chatSellerProduct($seller);

    $this->actingAs(User::factory()->create());

    Livewire::withQueryParams(['produk' => $product->slug])
        ->test('pages::shop.chat')
        ->assertSet('store', $seller->sellerProfile->slug)
        ->assertSet('body', 'Halo, saya ingin bertanya tentang produk "'.$product->name.'". ');
});

test('a message to a store reaches that seller and not the admin', function () {
    $seller = chatSellerUser();
    $buyer = User::factory()->create();

    $this->actingAs($buyer);

    Livewire::withQueryParams(['toko' => $seller->sellerProfile->slug])
        ->test('pages::shop.chat')
        ->set('body', 'Apakah ada warna biru?')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('body', '');

    $conversation = Conversation::query()->where('user_id', $buyer->id)->firstOrFail();
    $service = app(ChatService::class);

    expect($conversation->seller_profile_id)->toBe($seller->sellerProfile->id)
        ->and($service->unreadForSeller($seller->sellerProfile))->toBe(1)
        ->and($service->unreadForAdmin())->toBe(0);
});

test('a buyer has one thread per store plus one with the admin', function () {
    $first = chatSellerUser();
    $second = chatSellerUser();
    $buyer = User::factory()->create();
    $service = app(ChatService::class);

    $a = $service->conversationFor($buyer, $first->sellerProfile);
    $b = $service->conversationFor($buyer, $second->sellerProfile);
    $admin = $service->conversationFor($buyer);

    expect($a->id)->not->toBe($b->id)
        ->and($admin->id)->not->toBe($a->id)
        ->and($service->conversationFor($buyer, $first->sellerProfile)->id)->toBe($a->id)
        ->and($service->conversationFor($buyer)->id)->toBe($admin->id)
        ->and($buyer->conversation->id)->toBe($admin->id)
        ->and(Conversation::query()->where('user_id', $buyer->id)->count())->toBe(3);
});

test('the admin never sees conversations with sellers', function () {
    $seller = chatSellerUser();
    $buyer = User::factory()->create(['name' => 'Pembeli Rahasia']);
    $conversation = chatBuyerMessage($buyer, $seller->sellerProfile);

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $this->get(route('admin.chat'))
        ->assertOk()
        ->assertDontSee('Pembeli Rahasia');

    $component = Livewire::test('pages::admin.chat')->set('conversationId', $conversation->id);

    expect($component->instance()->selected)->toBeNull()
        ->and(app(ChatService::class)->unreadForAdmin())->toBe(0);
});

test('a seller only sees the conversations of their own store', function () {
    $mine = chatSellerUser();
    $other = chatSellerUser();

    chatBuyerMessage(User::factory()->create(['name' => 'Budi Pembeli']), $mine->sellerProfile);
    chatBuyerMessage(User::factory()->create(['name' => 'Citra Pembeli']), $other->sellerProfile);

    $this->actingAs($mine);

    $this->get(route('seller.chat'))
        ->assertOk()
        ->assertSee('Budi Pembeli')
        ->assertDontSee('Citra Pembeli');
});

test('a seller cannot open the conversation of another store', function () {
    $mine = chatSellerUser();
    $other = chatSellerUser();
    $conversation = chatBuyerMessage(User::factory()->create(), $other->sellerProfile);

    $this->actingAs($mine);

    $component = Livewire::test('pages::seller.chat')->set('conversationId', $conversation->id);

    expect($component->instance()->selected)->toBeNull();

    $component->set('body', 'Coba menyusup')->call('reply');

    expect($conversation->messages()->count())->toBe(1);
});

test('opening a conversation marks the buyers messages as read', function () {
    $seller = chatSellerUser();
    $conversation = chatBuyerMessage(User::factory()->create(), $seller->sellerProfile);
    $service = app(ChatService::class);

    expect($service->unreadForSeller($seller->sellerProfile))->toBe(1);

    $this->actingAs($seller);

    Livewire::test('pages::seller.chat')->call('open', $conversation->id);

    expect($service->unreadForSeller($seller->sellerProfile))->toBe(0);
});

test('a seller can reply and the buyer receives it', function () {
    $seller = chatSellerUser();
    $buyer = User::factory()->create();
    $conversation = chatBuyerMessage($buyer, $seller->sellerProfile);

    $this->actingAs($seller);

    Livewire::test('pages::seller.chat')
        ->call('open', $conversation->id)
        ->set('body', 'Ada, silakan dipesan.')
        ->call('reply')
        ->assertHasNoErrors()
        ->assertSet('body', '');

    $reply = $conversation->messages()->latest('id')->firstOrFail();

    expect($reply->body)->toBe('Ada, silakan dipesan.')
        ->and($reply->is_from_customer)->toBeFalse()
        ->and($reply->sender_id)->toBe($seller->id)
        ->and(app(ChatService::class)->unreadForCustomer($buyer))->toBe(1);
});

test('the seller never sees the buyers email in the chat', function () {
    $seller = chatSellerUser();
    $buyer = User::factory()->create(['email' => 'rahasia.pembeli@example.com']);
    $conversation = chatBuyerMessage($buyer, $seller->sellerProfile);

    $this->actingAs($seller);

    Livewire::test('pages::seller.chat')
        ->call('open', $conversation->id)
        ->assertSee($buyer->name)
        ->assertDontSee('rahasia.pembeli@example.com');
});

test('a buyer cannot chat with their own store or an inactive store', function () {
    $own = chatSellerUser();

    $suspendedOwner = User::factory()->create();
    $suspended = SellerProfile::factory()->for($suspendedOwner)->state(['status' => 'suspended'])->create();

    $this->actingAs($own);

    $component = Livewire::withQueryParams(['toko' => $own->sellerProfile->slug])->test('pages::shop.chat');
    expect($component->instance()->profile)->toBeNull();

    $this->actingAs(User::factory()->create());

    $component = Livewire::withQueryParams(['toko' => $suspended->slug])->test('pages::shop.chat');
    expect($component->instance()->profile)->toBeNull();
});

test('the buyer sees replies from every thread in the unread badge', function () {
    $seller = chatSellerUser();
    $buyer = User::factory()->create();
    $conversation = chatBuyerMessage($buyer, $seller->sellerProfile);

    app(ChatService::class)->send($conversation, $seller, 'Ada kak.');

    $this->actingAs($buyer);

    expect(Livewire::test('pages::chat.unread-badge')->instance()->unread)->toBe(1);

    Livewire::withQueryParams(['toko' => $seller->sellerProfile->slug])
        ->test('pages::shop.chat')
        ->assertSee('Ada kak.')
        ->assertDispatched('chat-read');

    expect(app(ChatService::class)->unreadForCustomer($buyer))->toBe(0);
});

test('the seller badge counts unread buyer messages', function () {
    $seller = chatSellerUser();

    chatBuyerMessage(User::factory()->create(), $seller->sellerProfile);
    chatBuyerMessage(User::factory()->create(), $seller->sellerProfile);

    $this->actingAs($seller);

    expect(Livewire::test('pages::chat.seller-badge')->instance()->unread)->toBe(2);
});

test('only sellers can open the seller chat page', function () {
    $this->get(route('seller.chat'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());
    $this->get(route('seller.chat'))->assertForbidden();

    $this->actingAs(chatSellerUser());
    $this->get(route('seller.chat'))->assertOk();
});
