<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Customer;
use App\Models\Product;
use App\Support\DataVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderSeeder extends Seeder
{
    private const ROWS_PER_INSERT = 5_000;

    private const PERIOD_IN_SECONDS = 730 * 86_400;

    private const MAX_QUANTITY = 5;

    private const CARRIERS = [
        ['name' => 'Expresso Paulista Logística', 'cnpj' => '11222333000181', 'zip_code' => '01310100', 'state' => 'SP', 'city' => 'São Paulo', 'neighborhood' => 'Bela Vista', 'street' => 'Avenida Paulista', 'number' => '1000'],
        ['name' => 'Rio Carga Transportes', 'cnpj' => '44555666000181', 'zip_code' => '20040002', 'state' => 'RJ', 'city' => 'Rio de Janeiro', 'neighborhood' => 'Centro', 'street' => 'Rua da Assembleia', 'number' => '10'],
        ['name' => 'Minas Entregas', 'cnpj' => '77888999000181', 'zip_code' => '30130010', 'state' => 'MG', 'city' => 'Belo Horizonte', 'neighborhood' => 'Centro', 'street' => 'Praça Sete de Setembro', 'number' => '50'],
        ['name' => 'Sul Cargas', 'cnpj' => '12345678000195', 'zip_code' => '90010150', 'state' => 'RS', 'city' => 'Porto Alegre', 'neighborhood' => 'Centro Histórico', 'street' => 'Rua dos Andradas', 'number' => '1234'],
        ['name' => 'Nordeste Express', 'cnpj' => '98765432000198', 'zip_code' => '40015970', 'state' => 'BA', 'city' => 'Salvador', 'neighborhood' => 'Comércio', 'street' => 'Avenida da França', 'number' => '300'],
    ];

    public function __construct(private int $quantity = 1_000_000) {}

    public function run(DataVersion $dataVersion): void
    {
        $startedAt = hrtime(true);

        $this->createCarriersWhenMissing();

        $customerIds = Customer::query()->pluck('id')->all();
        $carrierIds = Carrier::query()->pluck('id')->all();
        $products = Product::query()->get(['id', 'name', 'price'])
            ->map(fn (Product $product): array => ['id' => $product->id, 'name' => $product->name, 'price' => $product->price])
            ->all();

        DB::transaction(function () use ($customerIds, $carrierIds, $products): void {
            for ($inserted = 0; $inserted < $this->quantity; $inserted += self::ROWS_PER_INSERT) {
                $rows = min(self::ROWS_PER_INSERT, $this->quantity - $inserted);

                $this->insertOrders($rows, $customerIds, $carrierIds, $products);
            }
        });

        $dataVersion->increment();

        $seconds = (hrtime(true) - $startedAt) / 1e9;

        $this->command?->info(sprintf('Inserted %s orders in %.1f s.', number_format($this->quantity), $seconds));
    }

    private function createCarriersWhenMissing(): void
    {
        if (Carrier::query()->exists()) {
            return;
        }

        foreach (self::CARRIERS as $carrier) {
            Carrier::query()->create($carrier);
        }
    }

    /**
     * @param  list<int>  $customerIds
     * @param  list<int>  $carrierIds
     * @param  list<array{id: int, name: string, price: int}>  $products
     */
    private function insertOrders(int $rows, array $customerIds, array $carrierIds, array $products): void
    {
        $now = time();
        $lastCustomer = count($customerIds) - 1;
        $lastCarrier = count($carrierIds) - 1;
        $lastProduct = count($products) - 1;
        $bindings = [];

        for ($row = 0; $row < $rows; $row++) {
            $product = $products[mt_rand(0, $lastProduct)];
            $quantity = mt_rand(1, self::MAX_QUANTITY);
            $createdAt = gmdate('Y-m-d H:i:s', $now - mt_rand(0, self::PERIOD_IN_SECONDS));

            array_push(
                $bindings,
                "{$quantity} x {$product['name']}",
                $customerIds[mt_rand(0, $lastCustomer)],
                $product['id'],
                $carrierIds[mt_rand(0, $lastCarrier)],
                $quantity,
                $product['price'] * $quantity,
                $createdAt,
                $createdAt,
            );
        }

        $values = implode(',', array_fill(0, $rows, '(?, ?, ?, ?, ?, ?, ?, ?)'));

        DB::insert("insert into orders (description, customer_id, product_id, carrier_id, quantity, total, created_at, updated_at) values {$values}", $bindings);
    }
}
