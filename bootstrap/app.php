<?php

use App\Http\Errors\JsonErrorResponse;
use App\Http\Errors\SafeExceptionReporter;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\SelectLocalEntry;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignCorrelationId::class);
        $middleware->trimStrings(except: ['new_password', 'new_password_confirmation']);
        $middleware->append(SelectLocalEntry::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(JsonErrorResponse::render(...));
        $exceptions->report(SafeExceptionReporter::report(...))->stop();
    })->create();

// Laravel merges its built-in database connections into the application config.
// Replace that section before any service providers are registered, keeping all
// other framework configuration defaults intact.
$app->afterBootstrapping(LoadConfiguration::class, static function (Application $app): void {
    $app['config']->set('database', require $app->configPath('database.php'));
});

return $app;
