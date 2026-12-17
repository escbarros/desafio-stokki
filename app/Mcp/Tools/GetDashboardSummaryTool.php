<?php

namespace App\Mcp\Tools;

use App\Actions\Dashboard\GetDashboardSummary;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('get-dashboard-summary')]
#[Description('Returns the store totals for all time: number of orders, revenue and average ticket, in cents.')]
class GetDashboardSummaryTool extends Tool
{
    public function handle(Request $request, GetDashboardSummary $getDashboardSummary): ResponseFactory
    {
        $summary = $getDashboardSummary->handle();

        return Response::structured([...$summary['data'], 'generated_at' => $summary['generated_at']]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
