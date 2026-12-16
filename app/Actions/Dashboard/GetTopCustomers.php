<?php

namespace App\Actions\Dashboard;

class GetTopCustomers extends GetDashboardRanking
{
    protected function cacheName(): string
    {
        return 'top-customers';
    }

    protected function foreignKey(): string
    {
        return 'customer_id';
    }

    protected function relatedTable(): string
    {
        return 'customers';
    }
}
