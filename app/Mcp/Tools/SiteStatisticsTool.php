<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\User;
use App\Support\SiteStats;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Visits and interest for the last N days, compared with the N days before: visitors, pages opened, searches, requests; per day; the most viewed batches, items, categories and articles; search words, also those that found nothing; where visitors came from, languages, devices.')]
class SiteStatisticsTool extends OwnerTool
{
    protected function run(Request $request, User $admin): Response
    {
        $data = $request->validate(['days' => ['nullable', 'integer', 'min:1', 'max:365']]);

        return Response::json(SiteStats::forDays((int) ($data['days'] ?? 30)));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['days' => $schema->integer()->min(1)->max(365)->description('How many days back, today included (default 30).')];
    }
}
