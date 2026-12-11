<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Календарь браузера присылает "2026-12-11T10:00", а проверка ждёт "2026-12-11 10:00"
class NormalizeDates
{
    public function handle(Request $request, Closure $next)
    {
        foreach (['start', 'end', 'valid_until'] as $key) {
            $v = $request->input($key);
            if (is_string($v) && preg_match('/^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2})/', $v, $m)) {
                $request->merge([$key => $m[1].' '.$m[2]]);
            }
        }
        return $next($request);
    }
}
