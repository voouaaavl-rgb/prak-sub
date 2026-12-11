<?php
namespace App\Http\Controllers;

use App\Models\{Channel, Event, Room, Session, Ticket};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChannelController extends Controller
{
    public function create(Event $event) { return view('forms.channel', ['event' => $event, 'channel' => new Channel]); }
    public function edit(Event $event, Channel $channel) { return view('forms.channel', compact('event', 'channel')); }

    public function store(Request $request, Event $event)
    {
        $event->channels()->create($this->data($request));
        return redirect()->route('events.show', $event)->with('success', 'Channel successfully created');
    }

    public function update(Request $request, Event $event, Channel $channel)
    {
        $channel->update($this->data($request));
        return redirect()->route('events.show', $event)->with('success', 'Channel successfully updated');
    }

    private function data(Request $request): array
    {
        return $request->validate(['name' => 'required|string|max:45'], ['name.required' => __('Name is required.')]);
    }
}
