<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\ReferralException;
use App\Exceptions\VoucherException;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Services\ReferralService;
use App\Services\VoucherService;
use App\Support\StoreSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PlaceOrder
{
    /**
     * Buat pesanan dari isi keranjang dan kurangi stok, dalam satu transaksi.
     * Barang dari toko yang berbeda dipecah menjadi satu pesanan per toko; semuanya
     * diikat satu checkout_ref. Yang dikembalikan adalah pesanan pertama dari checkout ini.
     *
     * Tanpa $buyNow dan $cartItemIds, seluruh isi keranjang dipesan. Dengan $cartItemIds, hanya item keranjang
     * yang dipilih yang dipesan dan dihapus. Dengan $buyNow, hanya satu produk itu yang dipesan dan keranjang tidak disentuh.
     *
     * @param  array{recipient_name: string, phone: string, shipping_address: string, city: string, province: string, postal_code: string, notes: ?string}  $shipping
     * @param  array{product_id: int, quantity: int}|null  $buyNow
     * @param  list<int>|null  $cartItemIds
     *
     * @throws VoucherException jika kode voucher tidak bisa dipakai
     * @throws ReferralException jika kode referral tidak bisa dipakai
     * @throws InvalidArgumentException jika keranjang kosong, produk tidak tersedia, atau stok kurang
     */
    public function handle(User $user, array $shipping, ?string $voucherCode = null, ?string $referralCode = null, ?array $buyNow = null, ?array $cartItemIds = null): Order
    {
        return DB::transaction(function () use ($user, $shipping, $voucherCode, $referralCode, $buyNow, $cartItemIds): Order {
            $cart = null;

            if ($buyNow !== null) {
                // Beli langsung: hanya satu produk ini, keranjang tidak dipakai maupun dikosongkan.
                $buyNowProduct = Product::withTrashed()->find($buyNow['product_id']);

                if ($buyNowProduct === null) {
                    throw new InvalidArgumentException('Produk ini sudah tidak tersedia.');
                }

                $line = new CartItem(['product_id' => $buyNowProduct->id, 'quantity' => $buyNow['quantity']]);
                $line->setRelation('product', $buyNowProduct);

                if ($line->quantity < 1) {
                    throw new InvalidArgumentException('Jumlah minimal 1.');
                }

                $cartItems = collect([$line]);
            } else {
                $cart = $user->cart()->first();
                $cartItems = $cart?->items()
                    ->when($cartItemIds !== null, fn ($query) => $query->whereKey($cartItemIds))
                    ->with('product')
                    ->orderBy('product_id')
                    ->get();

                if ($cart === null || $cartItems === null || $cartItems->isEmpty()) {
                    throw new InvalidArgumentException('Keranjang Anda kosong.');
                }
            }

            // Kunci baris produk (urut berdasarkan id) agar checkout bersamaan tidak membuat stok minus.
            $products = Product::query()
                ->whereIn('id', $cartItems->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var list<array{0: Product, 1: int}> $lines */
            $lines = [];

            foreach ($cartItems as $item) {
                $product = $products->get($item->product_id);
                $name = $item->product->name;

                if (! $product || ! $product->isAvailable()) {
                    throw new InvalidArgumentException("{$name} sudah tidak tersedia. Hapus dari keranjang.");
                }

                if ($product->isOwnedBy($user)) {
                    throw new InvalidArgumentException("{$name} adalah produk tokomu sendiri. Hapus dari keranjang.");
                }

                if ($product->stock < $item->quantity) {
                    throw new InvalidArgumentException(
                        "Stok {$product->name} hanya tersisa {$product->stock}. Sesuaikan jumlah di keranjang."
                    );
                }

                $lines[] = [$product, $item->quantity];
            }

            // Kelompokkan per toko: kunci 0 = toko (admin), selain itu id profil penjual.
            $grouped = collect($lines)
                ->groupBy(fn (array $line) => $line[0]->seller_profile_id ?? 0)
                ->sortKeys();

            /** @var array<int, int> $groupSubtotals */
            $groupSubtotals = $grouped
                ->map(fn (Collection $group) => (int) $group->sum(fn (array $line) => $line[0]->effectivePrice() * $line[1]))
                ->all();

            $subtotal = array_sum($groupSubtotals);

            $voucher = null;
            $allocated = array_fill_keys(array_keys($groupSubtotals), 0);

            if (filled($voucherCode)) {
                // Kunci baris voucher agar kuota dan batas per pelanggan tidak bisa diterobos bersamaan.
                $voucher = Voucher::query()
                    ->where('code', Voucher::normalize($voucherCode))
                    ->lockForUpdate()
                    ->first();

                if ($voucher === null) {
                    throw new VoucherException('Kode voucher tidak ditemukan.');
                }

                app(VoucherService::class)->validate($voucher, $user, $subtotal);

                $allocated = self::allocateDiscount($groupSubtotals, $voucher->discountFor($subtotal));

                // Kuota terpakai satu kali per checkout, berapa pun jumlah pesanannya.
                if (array_sum($allocated) > 0) {
                    $voucher->increment('used_count');
                }
            }

            // Kode referral: diskon dihitung dari nilai tiap pesanan setelah voucher.
            $affiliate = filled($referralCode)
                ? app(ReferralService::class)->resolve((string) $referralCode, $user)
                : null;

            $referralDiscounts = $affiliate === null
                ? array_fill_keys(array_keys($groupSubtotals), 0)
                : self::referralDiscounts($groupSubtotals, $allocated, StoreSettings::referralDiscountRate());

            $checkoutRef = (string) Str::uuid();

            /** @var list<Order> $orders */
            $orders = [];

            foreach ($grouped as $sellerKey => $groupLines) {
                $discount = $allocated[$sellerKey] ?? 0;
                $referralDiscount = $referralDiscounts[$sellerKey] ?? 0;
                $usesVoucher = $voucher !== null && $discount > 0;

                $order = $user->orders()->create([
                    ...$shipping,
                    'order_number' => $this->generateOrderNumber(),
                    'checkout_ref' => $checkoutRef,
                    'seller_profile_id' => $sellerKey === 0 ? null : $sellerKey,
                    'affiliate_profile_id' => $affiliate?->id,
                    'status' => OrderStatus::Pending,
                    'voucher_id' => $usesVoucher ? $voucher->id : null,
                    'voucher_code' => $usesVoucher ? $voucher->code : null,
                    'referral_code' => $affiliate?->code,
                    'discount_amount' => $discount,
                    'referral_discount' => $referralDiscount,
                    'total_amount' => $groupSubtotals[$sellerKey] - $discount - $referralDiscount,
                ]);

                $order->statusHistories()->create([
                    'status' => OrderStatus::Pending,
                    'note' => OrderStatus::Pending->historyNote(),
                ]);

                foreach ($groupLines as [$product, $quantity]) {
                    $order->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'price' => $product->effectivePrice(),
                        'quantity' => $quantity,
                    ]);

                    $product->decrement('stock', $quantity);
                }

                $orders[] = $order;
            }

            // Hanya item yang dipesan yang dihapus; pada beli langsung $cart bernilai null.
            $cart?->items()->whereKey($cartItems->pluck('id')->all())->delete();

            return $orders[0];
        });
    }

    /**
     * Bagi potongan voucher ke tiap pesanan sebanding dengan nilainya. Sisa pembulatan
     * dibagikan satu rupiah demi satu, dan tiap pesanan tetap membayar minimal Rp 1.
     *
     * @param  array<int, int>  $subtotals  nilai barang per pesanan
     * @return array<int, int>
     */
    public static function allocateDiscount(array $subtotals, int $discount): array
    {
        $total = array_sum($subtotals);
        $allocated = [];

        foreach ($subtotals as $key => $subtotal) {
            $allocated[$key] = $total > 0 ? intdiv($discount * $subtotal, $total) : 0;
        }

        $left = $discount - array_sum($allocated);

        foreach ($allocated as $key => $value) {
            if ($left <= 0) {
                break;
            }

            if ($value < $subtotals[$key] - 1) {
                $allocated[$key] = $value + 1;
                $left--;
            }
        }

        return $allocated;
    }

    /**
     * Diskon referral per pesanan: persen dari nilai pesanan setelah voucher, dibulatkan ke bawah,
     * dan pesanan tetap membayar minimal Rp 1. Dipakai juga oleh halaman checkout agar angkanya sama.
     *
     * @param  array<int, int>  $subtotals  nilai barang per pesanan
     * @param  array<int, int>  $voucherDiscounts  potongan voucher per pesanan
     * @return array<int, int>
     */
    public static function referralDiscounts(array $subtotals, array $voucherDiscounts, float $rate): array
    {
        $basisPoints = (int) round($rate * 100);
        $discounts = [];

        foreach ($subtotals as $key => $subtotal) {
            $base = $subtotal - ($voucherDiscounts[$key] ?? 0);

            $discounts[$key] = max(0, min(intdiv($base * $basisPoints, 10000), $base - 1));
        }

        return $discounts;
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
