<?php
namespace App\Http\Controllers;

use App\Models\{Channel, Event, Room, Session, Ticket};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function __invoke(Event $event)
    {
        $total = $event->registrations()->count();
        $workshops = \DB::table('session_registrations')->selectRaw('session_id, count(*) c')->groupBy('session_id')->pluck('c', 'session_id');
        // talk доступен всем зарегистрированным на событие, workshop - только записавшимся
        $rows = $event->sessions()->with('room')->orderBy('start')->get()->map(fn ($s) => [
            'title' => $s->title,
            'capacity' => (int) $s->room->capacity,
            'attendees' => (int) ($s->type === 'talk' ? $total : ($workshops[$s->id] ?? 0)),
        ]);
        return view('reports', compact('event', 'rows'));
    }
}
