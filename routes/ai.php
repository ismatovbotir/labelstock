<?php

use App\Mcp\Servers\LabelStockServer;
use Laravel\Mcp\Facades\Mcp;

// Statistics and articles for the owner's Claude Desktop (2026-12-30). LOCAL only: Claude Desktop starts it over SSH with
// `php artisan mcp:start labelstock`. No Mcp::web() route on purpose: nothing is open to the internet, the server login is the key.
Mcp::local('labelstock', LabelStockServer::class);
