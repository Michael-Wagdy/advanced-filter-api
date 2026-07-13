<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class PerformanceTelemetryMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('app.debug')) {
            return $next($request);
        }

        $startTime = hrtime(true);
        $startMemory = memory_get_usage();

        DB::enableQueryLog();

        $response = $next($request);

        $endTime = hrtime(true);
        $endMemory = memory_get_usage();
        $peakMemory = memory_get_peak_usage();

        $queryLog = DB::getQueryLog();
        $totalQueryTime = collect($queryLog)->sum('time');

        $requestTime = round(($endTime - $startTime) / 1e6, 2);
        $memoryUsed = round(($endMemory - $startMemory) / 1024, 2);
        $memoryPeak = round($peakMemory / 1024, 2);

        $response->headers->set('X-Request-Time', "{$requestTime}ms");
        $response->headers->set('X-Db-Query-Count', (string) count($queryLog));
        $response->headers->set('X-Db-Query-Time', "{$totalQueryTime}ms");
        $response->headers->set('X-Memory-Used', "{$memoryUsed}KB");
        $response->headers->set('X-Memory-Peak', "{$memoryPeak}KB");

        DB::disableQueryLog();

        return $response;
    }
}
