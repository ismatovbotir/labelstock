<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\User;
use App\Support\SiteStats;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('The marketplace now: listings visible to buyers and by status, sellers (verified, waiting), buyers\' requests by status, public articles. Counts only.')]
class MarketplaceOverviewTool extends OwnerTool
{
    protected function run(Request $request, User $admin): Response
    {
        return Response::json(SiteStats::marketplace());
    }
}
