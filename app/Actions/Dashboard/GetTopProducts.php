<?php

namespace App\Actions\Dashboard;

class GetTopProducts extends GetDashboardRanking
{
    protected function cacheName(): string
    {
        return 'top-products';
    }

    protected function foreignKey(): string
    {
        return 'product_id';
    }

    protected function relatedTable(): string
    {
        return 'products';
    }
}
