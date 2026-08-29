<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\TechnicianMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
       // $middleware->prepend(\App\Http\Middleware\SetLocale::class);
        // 1. إعدادات الـ API middleware (موجودة سابقاً)
        $middleware->api(prepend: [
            EnsureFrontendRequestsAreStateful::class,
        ]);

        // 2. ✅ تسجيل الـ Alias الخاص بالميدلوير المخصص للفنيين
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'technician' => TechnicianMiddleware::class,
            'locale' => \App\Http\Middleware\SetLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();