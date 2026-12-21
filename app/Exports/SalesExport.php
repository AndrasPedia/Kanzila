<?php

namespace App\Exports;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Menulis laporan penjualan (satu baris per pesanan) ke file .xlsx.
 */
final class SalesExport
{
    /** Jumlah kolom di antara label ringkasan dan kolom Total. */
    private const SUMMARY_PADDING = 6;

    /**
     * @param  Builder<Order>  $orders  Query pesanan tanpa urutan; urutan dibuat di sini.
     */
    public function __construct(private readonly Builder $orders) {}

    public function write(string $path): void
    {
        $writer = new Writer(new Options(DEFAULT_COLUMN_WIDTH: 22.0));
        $writer->openToFile($path);

        $headerStyle = (new Style)->withFontBold(true)->withFontColor('FFFFFF')->withBackgroundColor('1E40AF');
        $moneyStyle = (new Style)->withFormat('#,##0');
        $boldStyle = (new Style)->withFontBold(true);
        $boldMoneyStyle = (new Style)->withFontBold(true)->withFormat('#,##0');

        $writer->addRow(new Row(array_map(
            fn (string $title) => new StringCell($title, $headerStyle),
            ['No. Pesanan', 'Tanggal', 'Pembeli', 'Email', 'Penerima', 'Kota', 'Status', 'Total (Rp)'],
        )));

        $count = 0;
        $sales = 0;

        foreach ($this->orders->lazyById(500) as $order) {
            $count++;

            if ($order->status !== OrderStatus::Cancelled) {
                $sales += $order->total_amount;
            }

            $writer->addRow(new Row([
                new StringCell($order->order_number, null),
                new StringCell($order->created_at?->format('d/m/Y H:i') ?? '', null),
                new StringCell($order->user->name, null),
                new StringCell($order->user->email, null),
                new StringCell($order->recipient_name, null),
                new StringCell($order->city, null),
                new StringCell($order->status->label(), null),
                Cell::fromValue($order->total_amount, $moneyStyle),
            ]));
        }

        $writer->addRow(Row::fromValues(['']));

        $writer->addRow(new Row([
            new StringCell('Jumlah pesanan', $boldStyle),
            ...$this->blank(self::SUMMARY_PADDING),
            Cell::fromValue($count, $boldStyle),
        ]));

        $writer->addRow(new Row([
            new StringCell('Total penjualan (tanpa pesanan dibatalkan)', $boldStyle),
            ...$this->blank(self::SUMMARY_PADDING),
            Cell::fromValue($sales, $boldMoneyStyle),
        ]));

        $writer->close();
    }

    /**
     * @return array<int, StringCell>
     */
    private function blank(int $count): array
    {
        return array_map(fn () => new StringCell('', null), range(1, $count));
    }
}
