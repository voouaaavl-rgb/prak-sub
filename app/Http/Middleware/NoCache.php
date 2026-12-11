<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Чтобы после выхода кнопка "Назад" не показывала админку
class NoCache
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        return $response;
    }
}
