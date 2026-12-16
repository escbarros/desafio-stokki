<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $names = [
            'Ana Souza',
            'Bruno Oliveira',
            'Carla Mendes',
            'Diego Ferreira',
            'Eduarda Lima',
            'Felipe Costa',
            'Gabriela Rocha',
            'Henrique Almeida',
            'Isabela Martins',
            'João Pereira',
        ];

        foreach ($names as $name) {
            Customer::query()->firstOrCreate(['name' => $name]);
        }
    }
}
