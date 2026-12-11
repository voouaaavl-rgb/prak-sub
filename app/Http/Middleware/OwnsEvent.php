<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Изоляция тенантов: событие принадлежит организатору, а вложенный объект - событию
class OwnsEvent
{
    public function handle(Request $request, Closure $next)
    {
        $p = $request->route()->parameters();
        if ($event = $p['event'] ?? null) {
            abort_unless($event->organizer_id == $request->user()->id, 404);
            foreach ([
                'ticket' => fn ($x) => $x->event_id,
                'channel' => fn ($x) => $x->event_id,
                'room' => fn ($x) => $x->channel->event_id,
                'session' => fn ($x) => $x->room->channel->event_id,
            ] as $name => $eventId) {
                if (isset($p[$name])) abort_unless($eventId($p[$name]) == $event->id, 404);
            }
        }
        return $next($request);
    }
}
