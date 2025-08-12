<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Products;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        for ($i = 0; $i < 20; $i++) {
            Products::create([
                'category_id' => 1, 
                'name' => 'Produk ' . Str::random(5),
                'description' => 'Deskripsi produk ' . Str::random(20),
                'purchase_price' => rand(10000, 50000),
                'selling_price' => mt_rand(60, 100) * 1000,
                'stock' => rand(10, 100),
                'low_stock_threshold' => 5,
                'image' => null,
            ]);
        }
    }
}
