<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Format tiap produk: [nama, harga (Rp), stok, unggulan?]
        $catalog = [
            'Elektronik' => [
                ['Headphone Nirkabel', 450000, 25, true],
                ['Power Bank 10.000 mAh', 185000, 40, false],
                ['Smartwatch Sport', 750000, 3, true],
                ['Speaker Bluetooth Mini', 275000, 18, false],
            ],
            'Fashion' => [
                ['Kaos Polos Premium', 95000, 60, false],
                ['Kemeja Flanel', 185000, 30, true],
                ['Celana Chino Slim', 225000, 0, false],
            ],
            'Rumah Tangga' => [
                ['Set Panci Anti Lengket', 320000, 12, false],
                ['Lampu Meja LED', 120000, 22, false],
                ['Rak Dinding Minimalis', 150000, 15, true],
            ],
            'Olahraga' => [
                ['Matras Yoga', 135000, 35, false],
                ['Botol Minum 1 Liter', 65000, 80, true],
                ['Tali Skipping', 45000, 4, false],
            ],
        ];

        foreach ($catalog as $categoryName => $products) {
            $category = Category::updateOrCreate(
                ['slug' => Str::slug($categoryName)],
                ['name' => $categoryName],
            );

            foreach ($products as [$name, $price, $stock, $featured]) {
                Product::updateOrCreate(
                    ['slug' => Str::slug($name)],
                    [
                        'category_id' => $category->id,
                        'name' => $name,
                        'description' => "Deskripsi singkat untuk {$name}.",
                        'price' => $price,
                        'stock' => $stock,
                        'is_featured' => $featured,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
