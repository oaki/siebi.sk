<?php

use App\Http\Controllers\ContactController;
use App\Http\Middleware\CanonicalHost;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(CanonicalHost::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A browser that sends no Sec-Fetch-Site and has an old token must get the text back, not "419 Page Expired".
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || ! $request->routeIs('contact.store')) {
                return null;
            }

            $locale = ContactController::locale($request);

            return redirect(ContactController::formUrl($locale))
                ->withInput($request->except('_token'))
                ->withErrors(['form' => __('ui.form.expired', locale: $locale)]);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
