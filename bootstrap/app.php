<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\LogRateLimitedRequests;
use App\Http\Middleware\PreventAuthenticatedPageCaching;
use App\Http\Middleware\RequireAdminPermission;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->call(fn () => app(\App\Services\WorkQueueAlerts::class)->sync())
            ->name('room-work:notify')->everyMinute()->withoutOverlapping(5);
        $schedule->call(fn () => app(\App\Services\CleaningStockLoans::class)->sync())
            ->name('inventory:sync-cleaning-loans')->everyMinute()->withoutOverlapping(5);
        $schedule->command('bookings:expire-holds')->everyMinute()->withoutOverlapping(10);
        $schedule->command('bookings:send-hold-reminders')->everyMinute()->withoutOverlapping(10);
        $schedule->command('bookings:send-check-in-reminders')->everyMinute()->withoutOverlapping(10);
        $schedule->call(function (): void {
            $now = now();
            // Work orders record their transition to complete in updated_at.
            DB::transaction(function () use ($now) {
                $ids = DB::table('room_work_orders')->where('status', 'complete')
                    ->whereNull('archived_at')->where('updated_at', '<=', $now->copy()->subWeek())
                    ->orderBy('id')->lockForUpdate()->pluck('id');
                if ($ids->isEmpty()) return;
                DB::table('room_work_orders')->whereIn('id', $ids)->update(['archived_at' => $now]);
                DB::table('activity_logs')->insert($ids->map(fn ($id) => [
                    'event' => 'work_order_archived', 'subject_id' => $id,
                    'description' => 'Automatically archived work order #'.$id,
                    'created_at' => $now, 'updated_at' => $now,
                ])->all());
            });
        })->name('room-work:archive-completed')->everyMinute()->withoutOverlapping(10);
        $schedule->command('carol:generate-promo-drafts')->dailyAt('02:00')->timezone('Asia/Manila')->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        // Render terminates HTTPS before requests reach Laravel. Trust its forwarded
        // protocol headers so redirects and secure session cookies stay on HTTPS.
        $middleware->trustProxies(at: '*');
        $middleware->append(LogRateLimitedRequests::class);
        $middleware->validateCsrfTokens(except: ['webhooks/paymongo']);

        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'admin.permission' => RequireAdminPermission::class,
        ]);

        $middleware->appendToGroup('web', [
            PreventAuthenticatedPageCaching::class,
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Render streams stderr to its application-log view. Keep the public
        // error page generic, but retain the exception details for operators.
        $exceptions->report(function (Throwable $exception): void {
            Log::error('Unhandled application exception.', [
                'exception' => $exception,
            ]);
        });
    })
    ->create();
