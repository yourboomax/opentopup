<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Support\StoreSettings;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware(['web', 'auth:web', 'admin'])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->append(SecurityHeaders::class);

        $middleware->alias(['admin' => EnsureUserIsAdmin::class]);

        // Webhooks are signed by the gateway instead, they cannot carry a
        // CSRF token.
        $middleware->validateCsrfTokens(except: ['webhooks/*']);

        // Admins and buyers have their own sign in page.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*') ? route('admin.login') : route('customer.login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin', 'admin/*') ? route('admin.dashboard') : route('customer.account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Friendly error pages, while keeping the detailed debug page for
        // server errors during development.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();
            $debugging = config('app.debug') && $status >= 500;

            if ($status === 419) {
                return back()->with('error', __('The page expired. Please try again.'));
            }

            if ($request->expectsJson() || $debugging || ! in_array($status, [403, 404, 429, 500, 503], true)) {
                return $response;
            }

            return Inertia::render('Error', [
                'status' => $status,
                'store' => app(StoreSettings::class)->forFrontend(),
            ])->toResponse($request)->setStatusCode($status);
        });
    })->create();
