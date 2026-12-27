<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\AuthenticateApiBasic;
use App\Http\Middleware\EnsureAdminApi;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'api.basic' => AuthenticateApiBasic::class,
            'admin.api' => EnsureAdminApi::class,
        ]);

        $middleware->redirectGuestsTo('/admin/login');
        $middleware->redirectUsersTo(function (Request $request): string {
            return $request->user()?->role === 'admin'
                ? '/admin/pemesanan'
                : '/skinku';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() === 403) {
                return response()->view('errors.403', [], 403);
            }
        });
    })->create();
