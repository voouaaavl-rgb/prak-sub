<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Язык только для интерфейса организатора: ответы API остаются как в задании
class UiLocale
{
    public function handle(Request $request, Closure $next)
    {
        app()->setLocale(config('events.ui_locale'));
        return $next($request);
    }
}
