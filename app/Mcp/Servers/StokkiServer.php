<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\CreateOrderTool;
use App\Mcp\Tools\GetDashboardSummaryTool;
use App\Mcp\Tools\GetOrderTool;
use App\Mcp\Tools\GetTopCustomersTool;
use App\Mcp\Tools\GetTopProductsTool;
use App\Mcp\Tools\SearchOrdersTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Stokki')]
#[Version('1.0.0')]
#[Instructions('Order management for a computer store. Use search-orders to find orders by customer name, customer or carrier, get-order for one order by id, the dashboard tools for totals and rankings, and create-order to register a new order. Money values are integers in cents (BRL) and dates are UTC.')]
class StokkiServer extends Server
{
    protected array $tools = [
        SearchOrdersTool::class,
        GetOrderTool::class,
        CreateOrderTool::class,
        GetDashboardSummaryTool::class,
        GetTopProductsTool::class,
        GetTopCustomersTool::class,
    ];
}
