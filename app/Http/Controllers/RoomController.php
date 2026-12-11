<?php
namespace App\Http\Controllers;

use App\Models\{Channel, Event, Room, Session, Ticket};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoomController extends Controller
{
    public function create(Event $event) { return view('forms.room', ['event' => $event, 'room' => new Room]); }
    public function edit(Event $event, Room $room) { return view('forms.room', compact('event', 'room')); }

    public function store(Request $request, Event $event)
    {
        Room::create($this->data($request, $event));
        return redirect()->route('events.show', $event)->with('success', 'Room successfully created');
    }

    public function update(Request $request, Event $event, Room $room)
    {
        $room->update($this->data($request, $event));
        return redirect()->route('events.show', $event)->with('success', 'Room successfully updated');
    }

    private function data(Request $request, Event $event): array
    {
        return $request->validate([
            'name' => 'required|string|max:45',
            'channel_id' => ['required', Rule::in($event->channels()->pluck('id'))],
            'capacity' => 'required|integer|min:1|max:1000000',
        ], ['name.required' => __('Name is required.')]);
    }
}
