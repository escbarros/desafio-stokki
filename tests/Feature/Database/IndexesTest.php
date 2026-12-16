<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IndexesTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string, string, list<string>, bool}>
     */
    public static function expectedIndexes(): array
    {
        return [
            'orders by customer and id' => ['orders', 'idx_orders_customer_id_id', ['customer_id', 'id'], false],
            'orders by carrier' => ['orders', 'idx_orders_carrier_id', ['carrier_id'], false],
            'orders by creation date' => ['orders', 'idx_orders_created_at', ['created_at'], false],
            'unique carrier cnpj' => ['carriers', 'carriers_cnpj_unique', ['cnpj'], true],
            'exports by filters and version' => ['exports', 'idx_exports_filters_version', ['created_from', 'created_to', 'customer_id', 'product_id', 'carrier_id', 'data_version'], false],
        ];
    }

    /**
     * @param  list<string>  $columns
     */
    #[DataProvider('expectedIndexes')]
    public function test_it_49_migrations_create_index(string $table, string $name, array $columns, bool $unique): void
    {
        $index = collect(Schema::getIndexes($table))->firstWhere('name', $name);

        $this->assertNotNull($index, "Index {$name} not found on {$table}.");
        $this->assertSame($columns, $index['columns']);
        $this->assertSame($unique, $index['unique']);
    }
}
