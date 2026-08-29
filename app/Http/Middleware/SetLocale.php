<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        // لو المستخدم عامل دخول بنجاح، خد لغته من قاعدة البيانات
        if ($user = $request->user()) {
            App::setLocale($user->language ?? 'ar');
        } 
        // لو مش عامل دخول (زي تسجيل جديد)، خد اللغة من الطلب نفسه
        else {
            App::setLocale($request->input('language', 'ar'));
        }

        return $next($request);
    }
}