<?php
namespace App\Http\Controllers;

use App\Models\{Channel, Event, Room, Session, Ticket};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function create(Event $event) { return $this->form($event, new Session); }
    public function edit(Event $event, Session $session) { return $this->form($event, $session); }

    private function form(Event $event, Session $session)
    {
        $rooms = $event->rooms()->with('channel')->get();
        return view('forms.session', compact('event', 'session', 'rooms'));
    }

    public function store(Request $request, Event $event)
    {
        $this->save($request, $event, new Session);
        return redirect()->route('events.show', $event)->with('success', 'Session successfully created');
    }

    public function update(Request $request, Event $event, Session $session)
    {
        $this->save($request, $event, $session);
        return redirect()->route('events.show', $event)->with('success', 'Session successfully updated');
    }

    private function save(Request $request, Event $event, Session $session): void
    {
        $d = $request->validate([
            'type' => 'required|in:talk,workshop',
            'title' => 'required|string|max:255',
            'speaker' => 'required|string|max:45',
            'room_id' => ['required', Rule::in($event->rooms()->pluck('rooms.id'))],
            'cost' => 'nullable|numeric|min:0|max:9999999',
            'start' => 'required|date_format:Y-m-d H:i',
            'end' => 'required|date_format:Y-m-d H:i|after:start',
            'description' => 'required|string',
        ], ['title.required' => __('Title is required.')]);

        // talk входит в основной билет, отдельной цены у него нет
        if ($d['type'] === 'talk' || ! ($d['cost'] ?? 0)) $d['cost'] = null;

        \DB::transaction(function () use ($d, $session) {
            Room::whereKey($d['room_id'])->lockForUpdate()->first();
            $busy = Session::where('room_id', $d['room_id'])
                ->where('start', '<', $d['end'].':00')->where('end', '>', $d['start'].':00')
                ->when($session->id, fn ($q) => $q->whereKeyNot($session->id))->exists();
            if ($busy) throw ValidationException::withMessages(['room_id' => __('Room already booked during this time')]);
            $session->fill($d)->save();
        });
    }
}
