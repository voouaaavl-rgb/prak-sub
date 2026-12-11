<?php
namespace App\Http\Controllers;

use App\Models\{Channel, Event, Room, Session, Ticket};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

use App\Models\{Attendee, Organizer, Registration};

class ApiController extends Controller
{
    private function organizer($o): array { return ['id' => $o->id, 'name' => $o->name, 'slug' => $o->slug]; }

    private function summary(Event $e): array
    {
        return ['id' => $e->id, 'name' => $e->name, 'slug' => $e->slug, 'date' => $e->date->format('Y-m-d'),
            'organizer' => $this->organizer($e->organizer)];
    }

    private function fail(string $message, int $code = 401)
    {
        abort(response()->json(['message' => $message], $code));
    }

    private function find(string $organizer, string $event): Event
    {
        $o = Organizer::where('slug', $organizer)->first() ?? $this->fail('Organizer not found', 404);
        return $o->events()->where('slug', $event)->first() ?? $this->fail('Event not found', 404);
    }

    private function attendee(Request $request, string $message = 'User not logged in'): Attendee
    {
        $token = $request->query('token');
        $a = is_string($token) && $token !== '' ? Attendee::where('login_token', $token)->first() : null;
        return $a ?? $this->fail($message);
    }

    public function events()
    {
        $from = config('events.upcoming_from') ?: today()->toDateString();
        $events = Event::with('organizer')->whereDate('date', '>=', $from)->orderBy('date')->get();
        return ['events' => $events->map(fn ($e) => $this->summary($e))];
    }

    public function event(string $organizer, string $slug)
    {
        $event = $this->find($organizer, $slug)->load('channels.rooms', 'tickets');
        $sessions = $event->sessions()->orderBy('start')->get()->groupBy('room_id');
        $cost = fn ($v) => $v === null ? null : (float) $v;

        return [
            'id' => $event->id, 'name' => $event->name, 'slug' => $event->slug, 'date' => $event->date->format('Y-m-d'),
            'channels' => $event->channels->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->name,
                'rooms' => $c->rooms->map(fn ($r) => [
                    'id' => $r->id, 'name' => $r->name,
                    'sessions' => $sessions->get($r->id, collect())->map(fn ($s) => [
                        'id' => $s->id, 'title' => $s->title, 'description' => $s->description, 'speaker' => $s->speaker,
                        'start' => $s->start->format('Y-m-d H:i:s'), 'end' => $s->end->format('Y-m-d H:i:s'),
                        'type' => $s->type, 'cost' => $cost($s->cost),
                    ])->values(),
                ]),
            ]),
            'tickets' => $event->tickets->map(fn ($t) => [
                'id' => $t->id, 'name' => $t->name, 'description' => $t->description(),
                'cost' => $cost($t->cost), 'available' => $t->available(),
            ]),
        ];
    }

    public function login(Request $request)
    {
        $lastname = $request->input('lastname');
        $code = $request->input('registration_code');
        $a = is_string($lastname) && is_string($code)
            ? Attendee::where('lastname', $lastname)->where('registration_code', $code)->first() : null;
        $a ?? $this->fail('Invalid login');
        $a->update(['login_token' => md5($a->username)]);
        return ['firstname' => $a->firstname, 'lastname' => $a->lastname, 'username' => $a->username,
            'email' => $a->email, 'token' => $a->login_token];
    }

    public function logout(Request $request)
    {
        $this->attendee($request, 'Invalid token')->update(['login_token' => null]);
        return ['message' => 'Logout success'];
    }

    public function register(Request $request, string $organizer, string $slug)
    {
        $attendee = $this->attendee($request);
        $event = $this->find($organizer, $slug);

        \DB::transaction(function () use ($request, $attendee, $event) {
            Attendee::whereKey($attendee->id)->lockForUpdate()->first();
            if ($event->registrations()->where('attendee_id', $attendee->id)->exists()) $this->fail('User already registered');

            // блокировка билета не даёт продать больше лимита при одновременных запросах
            $ticket = $event->tickets()->whereKey((int) $request->input('ticket_id'))->lockForUpdate()->first();
            if (! $ticket || ! $ticket->available()) $this->fail('Ticket is no longer available');

            $ids = array_unique((array) $request->input('session_ids', []), SORT_REGULAR);
            if ($ids && $event->sessions()->whereIn('id', $ids)->count() !== count($ids)) $this->fail('Invalid session', 422);

            Registration::create(['attendee_id' => $attendee->id, 'ticket_id' => $ticket->id, 'registration_time' => now()])
                ->sessions()->attach($ids);
        });

        return ['message' => 'Registration successful'];
    }

    public function registrations(Request $request)
    {
        $list = $this->attendee($request)->registrations()->with('ticket', 'sessions')->orderBy('id')->get();
        $events = Event::with('organizer')->findMany($list->pluck('ticket.event_id'))->keyBy('id');
        return ['registrations' => $list->map(fn ($r) => [
            'event' => $this->summary($events[$r->ticket->event_id]),
            'session_ids' => $r->sessions->pluck('id')->sort()->values(),
        ])];
    }
}
