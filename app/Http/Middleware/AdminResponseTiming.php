<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AdminResponseTiming
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET')) {
            return $next($request);
        }

        $startedAt = hrtime(true);
        $connection = DB::connection();
        $queryTime = $connection->totalQueryDuration();
        $response = $next($request);

        if ($response->isSuccessful() && str_starts_with($response->headers->get('Content-Type', ''), 'text/html')) {
            // Numeric timings only: no SQL, parameters, or guest data.
            $response->headers->set('Server-Timing', sprintf(
                'admin;dur=%.2F, db;dur=%.2F',
                (hrtime(true) - $startedAt) / 1e6,
                max(0, $connection->totalQueryDuration() - $queryTime),
            ), false);
            if ($request->attributes->has('room_block_refresh_ms')) {
                $response->headers->set('Server-Timing', sprintf(
                    'room-block-refresh;dur=%.2F',
                    $request->attributes->get('room_block_refresh_ms'),
                ), false);
            }
        }

        return $response;
    }
}
