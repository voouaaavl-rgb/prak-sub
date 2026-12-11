<?php
namespace App\Http\Controllers;

use App\Models\{Channel, Event, Room, Session, Ticket};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TicketController extends Controller
{
    public function create(Event $event) { return view('forms.ticket', ['event' => $event, 'ticket' => new Ticket]); }
    public function edit(Event $event, Ticket $ticket) { return view('forms.ticket', compact('event', 'ticket')); }

    public function store(Request $request, Event $event)
    {
        $event->tickets()->create($this->data($request));
        return redirect()->route('events.show', $event)->with('success', 'Ticket successfully created');
    }

    public function update(Request $request, Event $event, Ticket $ticket)
    {
        $ticket->update($this->data($request));
        return redirect()->route('events.show', $event)->with('success', 'Ticket successfully updated');
    }

    private function data(Request $request): array
    {
        $d = $request->validate([
            'name' => 'required|string|max:45',
            'cost' => 'required|numeric|min:0|max:9999999',
            'special_validity' => 'nullable|in:amount,date',
            'amount' => 'exclude_unless:special_validity,amount|required|integer|min:1',
            'valid_until' => 'exclude_unless:special_validity,date|required|date_format:Y-m-d H:i,Y-m-d',
        ], ['name.required' => __('Name is required.')]);

        $rule = match ($d['special_validity'] ?? null) {
            'amount' => ['type' => 'amount', 'amount' => (int) $d['amount']],
            'date' => ['type' => 'date', 'date' => $d['valid_until']],
            default => null,
        };
        return ['name' => $d['name'], 'cost' => $d['cost'], 'special_validity' => $rule ? json_encode($rule) : null];
    }
}
