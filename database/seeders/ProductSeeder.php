<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            'Notebook 15' => 449900,
            'Notebook 14 Ultrafino' => 589900,
            'Desktop Gamer' => 749900,
            'Monitor 24' => 89900,
            'Monitor 27 4K' => 219900,
            'Teclado Mecânico' => 34900,
            'Mouse Sem Fio' => 12900,
            'Headset USB' => 19900,
            'SSD 1 TB' => 49900,
            'Memória RAM 16 GB' => 39900,
            'Impressora Multifuncional' => 129900,
            'Roteador Wi-Fi 6' => 59900,
        ];

        foreach ($products as $name => $price) {
            Product::query()->updateOrCreate(['name' => $name], ['price' => $price]);
        }
    }
}
