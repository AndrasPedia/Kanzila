<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exports\SalesExport;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $attributes
 */
function exportOrder(array $attributes = []): Order
{
    return Order::forceCreate(array_merge([
        'user_id' => User::factory()->create()->id,
        'order_number' => 'INV-'.Str::upper(Str::random(10)),
        'status' => OrderStatus::Pending->value,
        'total_amount' => 10000,
        'recipient_name' => 'Penerima Tes',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Contoh No. 1',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
    ], $attributes));
}

/**
 * @return array<int, array<int, mixed>>
 */
function writeAndReadSalesExport(): array
{
    $path = tempnam(sys_get_temp_dir(), 'sales_test_');

    (new SalesExport(Order::query()->with('user')))->write($path);

    $rows = [];
    $reader = new Reader;
    $reader->open($path);

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }

        break;
    }

    $reader->close();
    unlink($path);

    return $rows;
}

test('the export has a header, one row per order and the totals', function () {
    exportOrder([
        'order_number' => 'INV-AAA',
        'status' => OrderStatus::Completed->value,
        'total_amount' => 100000,
        'recipient_name' => 'Budi',
        'city' => 'Jakarta',
    ]);
    exportOrder(['order_number' => 'INV-BBB', 'status' => OrderStatus::Pending->value, 'total_amount' => 50000]);
    exportOrder(['order_number' => 'INV-CCC', 'status' => OrderStatus::Cancelled->value, 'total_amount' => 900000]);

    $rows = writeAndReadSalesExport();

    expect($rows[0])->toBe(['No. Pesanan', 'Tanggal', 'Pembeli', 'Email', 'Penerima', 'Kota', 'Status', 'Total (Rp)'])
        ->and($rows[1][0])->toBe('INV-AAA')
        ->and($rows[1][4])->toBe('Budi')
        ->and($rows[1][5])->toBe('Jakarta')
        ->and($rows[1][6])->toBe(OrderStatus::Completed->label())
        ->and((int) $rows[1][7])->toBe(100000)
        ->and($rows[2][0])->toBe('INV-BBB')
        ->and($rows[3][0])->toBe('INV-CCC');

    $summary = collect($rows)->keyBy(fn (array $row) => $row[0]);

    expect((int) $summary['Jumlah pesanan'][7])->toBe(3)
        ->and((int) $summary['Total penjualan (tanpa pesanan dibatalkan)'][7])->toBe(150000);
});

test('text that looks like a formula is exported as plain text', function () {
    exportOrder(['recipient_name' => '=1+1']);

    $rows = writeAndReadSalesExport();

    expect($rows[1][4])->toBe('=1+1');
});

test('an admin can download the filtered export', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $this->travelTo('2026-12-09 10:00:00');

    exportOrder(['created_at' => '2026-12-08 09:00:00']);

    Livewire::test('pages::admin.orders.index')
        ->call('export')
        ->assertFileDownloaded('penjualan-20261209-100000.xlsx');
});

test('exporting with no matching orders downloads nothing', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    exportOrder(['created_at' => '2026-12-08 09:00:00']);

    Livewire::test('pages::admin.orders.index')
        ->set('dateFrom', '2026-12-20')
        ->call('export')
        ->assertNoFileDownloaded();
});

test('the date filter limits the orders list', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    exportOrder(['created_at' => '2026-12-07 23:59:00']);
    exportOrder(['created_at' => '2026-12-08 00:00:00']);
    exportOrder(['created_at' => '2026-12-08 23:59:00']);
    exportOrder(['created_at' => '2026-12-09 00:00:00']);

    $component = Livewire::test('pages::admin.orders.index')
        ->set('dateFrom', '2026-12-08')
        ->set('dateTo', '2026-12-08');

    expect($component->instance()->orders->total())->toBe(2);
});

test('an invalid date is ignored instead of breaking the page', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    exportOrder();
    exportOrder();

    $component = Livewire::test('pages::admin.orders.index')
        ->set('dateFrom', 'bukan-tanggal')
        ->set('dateTo', '2026-02-31');

    expect($component->instance()->orders->total())->toBe(2);
});

test('reset filters clears every filter', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.orders.index')
        ->set('search', 'abc')
        ->set('status', OrderStatus::Pending->value)
        ->set('dateFrom', '2026-12-01')
        ->set('dateTo', '2026-12-31')
        ->call('resetFilters')
        ->assertSet('search', '')
        ->assertSet('status', '')
        ->assertSet('dateFrom', '')
        ->assertSet('dateTo', '');
});
