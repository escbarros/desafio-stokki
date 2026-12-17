<?php

use App\Mcp\Servers\StokkiServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', StokkiServer::class)->middleware('throttle:api')->name('mcp');
