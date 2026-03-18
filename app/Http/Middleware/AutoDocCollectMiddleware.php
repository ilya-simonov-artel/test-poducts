<?php

namespace App\Http\Middleware;

use Closure;
use RonasIT\AutoDoc\Http\Middleware\AutoDocMiddleware as VendorAutoDocMiddleware;
use RonasIT\AutoDoc\Services\SwaggerService;

class AutoDocCollectMiddleware
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        $shouldCollect = (
            app()->environment('testing')
            || app()->runningUnitTests()
            || defined('PHPUNIT_COMPOSER_INSTALL')
        );

        if ($shouldCollect && !VendorAutoDocMiddleware::$skipped && !empty($request->route())) {
            app(SwaggerService::class)->addData($request, $response);
        }

        VendorAutoDocMiddleware::$skipped = false;

        return $response;
    }
}

