<?php
namespace App\Http\Controllers;

use App\Models\{Channel, Event, Room, Session, Ticket};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function index()
    {
        $events = auth()->user()->events()->withCount('registrations')->orderBy('date')->get();
        return view('events.index', compact('events'));
    }

    public function create() { return view('forms.event', ['event' => new Event]); }

    public function store(Request $request)
    {
        $event = auth()->user()->events()->create($this->data($request));
        return redirect()->route('events.show', $event)->with('success', 'Event successfully created');
    }

    public function show(Event $event)
    {
        $event->load('tickets', 'rooms', 'channels.rooms', 'channels.sessions');
        $sessions = $event->sessions()->with('room.channel')->orderBy('start')->get();
        return view('events.show', compact('event', 'sessions'));
    }

    public function edit(Event $event) { return view('forms.event', compact('event')); }

    public function update(Request $request, Event $event)
    {
        $event->update($this->data($request, $event));
        return redirect()->route('events.show', $event)->with('success', 'Event successfully updated');
    }

    private function data(Request $request, ?Event $event = null): array
    {
        $slug = "Slug must not be empty and only contain a-z, 0-9 and '-'";
        return $request->validate([
            'name' => 'required|string|max:45',
            'slug' => ['required', 'max:45', 'regex:/\A[a-z0-9-]+\z/',
                Rule::unique('events')->where('organizer_id', auth()->id())->ignore($event?->id)],
            'date' => 'required|date_format:Y-m-d',
        ], ['name.required' => __('Name is required.'), 'slug.required' => __($slug), 'slug.regex' => __($slug),
            'slug.unique' => __('Slug is already used')]);
    }
}
