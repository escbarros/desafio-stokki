<?php

namespace App\Mcp\Tools;

use App\Actions\Dashboard\GetDashboardRanking;
use App\Actions\Dashboard\GetTopCustomers;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('get-top-customers')]
#[Description('Ranks customers by revenue, quantity or number of orders in a date range. Revenue is in cents.')]
class GetTopCustomersTool extends RankingTool
{
    protected function action(): GetDashboardRanking
    {
        return app(GetTopCustomers::class);
    }
}
