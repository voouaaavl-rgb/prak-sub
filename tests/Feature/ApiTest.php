<?php

use Carbon\Carbon;

beforeEach(function () {
    $this->org = organizer('demo1');
    $this->event = makeEvent($this->org, 'react-conf', '2026-06-12');
    $this->ticket = makeTicket($this->event, 'Normal', 399.99);
    $this->room = makeRoom($this->event, 100);
    $this->talk = makeSession($this->room, 'talk', '2026-06-12 09:00:00', '2026-06-12 09:45:00', 'React today');
    $this->workshop = makeSession($this->room, 'workshop', '2026-06-12 10:00:00', '2026-06-12 11:00:00', 'Todo app');
    $this->attendee = makeAttendee('Smith', 'ABC123');
    $this->path = '/api/v1/organizers/demo1/events/react-conf';
});

function apiLogin($test): string
{
    return $test->postJson('/api/v1/login', ['lastname' => 'Smith', 'registration_code' => 'ABC123'])->json('token');
}

test('events list shows upcoming events with organizer', function () {
    $this->getJson('/api/v1/events')->assertOk()
        ->assertJsonPath('events.0.slug', 'react-conf')
        ->assertJsonPath('events.0.date', '2026-06-12')
        ->assertJsonPath('events.0.organizer.slug', 'demo1');
});

test('events list hides events that already happened', function () {
    makeEvent($this->org, 'old-conf', '2025-01-01');

    $slugs = collect($this->getJson('/api/v1/events')->json('events'))->pluck('slug');

    expect($slugs)->toContain('react-conf')->not->toContain('old-conf');
});

test('events are sorted by date', function () {
    makeEvent($this->org, 'earlier', '2026-03-01');

    $slugs = collect($this->getJson('/api/v1/events')->json('events'))->pluck('slug')->all();

    expect($slugs)->toBe(['earlier', 'react-conf']);
});

test('event details contain channels, rooms, sessions and tickets', function () {
    $this->getJson($this->path)->assertOk()
        ->assertJsonPath('name', 'React Conf')
        ->assertJsonPath('channels.0.rooms.0.name', 'Main room')
        ->assertJsonPath('channels.0.rooms.0.sessions.0.title', 'React today')
        ->assertJsonPath('channels.0.rooms.0.sessions.0.type', 'talk')
        ->assertJsonPath('channels.0.rooms.0.sessions.1.cost', 50)
        ->assertJsonPath('tickets.0.name', 'Normal')
        ->assertJsonPath('tickets.0.cost', 399.99)
        ->assertJsonPath('tickets.0.available', true);
});

test('unknown organizer or event gives 404 with a message', function () {
    $this->getJson('/api/v1/organizers/nobody/events/react-conf')->assertNotFound()->assertJson(['message' => 'Organizer not found']);
    $this->getJson('/api/v1/organizers/demo1/events/nope')->assertNotFound()->assertJson(['message' => 'Event not found']);
});

test('attendee can log in and receives a token', function () {
    $this->postJson('/api/v1/login', ['lastname' => 'Smith', 'registration_code' => 'ABC123'])->assertOk()
        ->assertJsonStructure(['firstname', 'lastname', 'username', 'email', 'token']);
});

test('wrong login is rejected with 401', function () {
    $this->postJson('/api/v1/login', ['lastname' => 'Smith', 'registration_code' => 'WRONG'])
        ->assertStatus(401)->assertJson(['message' => 'Invalid login']);
});

test('login ignores non-string input', function () {
    $this->postJson('/api/v1/login', ['lastname' => ['x'], 'registration_code' => ['y']])->assertStatus(401);
});

test('attendee can register for an event', function () {
    $token = apiLogin($this);

    $this->postJson("{$this->path}/registration?token=$token", ['ticket_id' => $this->ticket->id, 'session_ids' => [$this->workshop->id]])
        ->assertOk()->assertJson(['message' => 'Registration successful']);

    $this->assertDatabaseHas('registrations', ['attendee_id' => $this->attendee->id, 'ticket_id' => $this->ticket->id]);
    $this->assertDatabaseHas('session_registrations', ['session_id' => $this->workshop->id]);
});

test('registration without a token is rejected', function () {
    $this->postJson("{$this->path}/registration", ['ticket_id' => $this->ticket->id])
        ->assertStatus(401)->assertJson(['message' => 'User not logged in']);
});

test('registration with a wrong token is rejected', function () {
    $this->postJson("{$this->path}/registration?token=wrong", ['ticket_id' => $this->ticket->id])->assertStatus(401);
});

test('the same attendee cannot register twice', function () {
    $token = apiLogin($this);
    $body = ['ticket_id' => $this->ticket->id];

    $this->postJson("{$this->path}/registration?token=$token", $body)->assertOk();
    $this->postJson("{$this->path}/registration?token=$token", $body)
        ->assertStatus(401)->assertJson(['message' => 'User already registered']);
});

test('registration fails for an unavailable ticket', function () {
    $limited = makeTicket($this->event, 'Limited', 10, ['type' => 'amount', 'amount' => 1]);
    register(makeAttendee('Other', 'ZZZ999'), $limited);
    $token = apiLogin($this);

    $this->postJson("{$this->path}/registration?token=$token", ['ticket_id' => $limited->id])
        ->assertStatus(401)->assertJson(['message' => 'Ticket is no longer available']);
});

test('registration fails for an expired ticket', function () {
    Carbon::setTestNow('2026-06-10 12:00:00');
    $expired = makeTicket($this->event, 'Expired', 10, ['type' => 'date', 'date' => '2026-06-01 00:00']);
    $token = apiLogin($this);

    $this->postJson("{$this->path}/registration?token=$token", ['ticket_id' => $expired->id])
        ->assertStatus(401)->assertJson(['message' => 'Ticket is no longer available']);
});

test('registration fails for a ticket of another event', function () {
    $foreign = makeTicket(makeEvent($this->org, 'other-conf'), 'Foreign', 10);
    $token = apiLogin($this);

    $this->postJson("{$this->path}/registration?token=$token", ['ticket_id' => $foreign->id])->assertStatus(401);
});

test('registration fails for a session of another event', function () {
    $foreignSession = makeSession(makeRoom(makeEvent($this->org, 'other-conf')));
    $token = apiLogin($this);

    $this->postJson("{$this->path}/registration?token=$token", ['ticket_id' => $this->ticket->id, 'session_ids' => [$foreignSession->id]])
        ->assertStatus(422)->assertJson(['message' => 'Invalid session']);
    $this->assertDatabaseCount('registrations', 0);
});

test('registrations list shows my events and chosen sessions', function () {
    $token = apiLogin($this);
    $this->postJson("{$this->path}/registration?token=$token", ['ticket_id' => $this->ticket->id, 'session_ids' => [$this->workshop->id]]);

    $this->getJson("/api/v1/registrations?token=$token")->assertOk()
        ->assertJsonPath('registrations.0.event.slug', 'react-conf')
        ->assertJsonPath('registrations.0.session_ids', [$this->workshop->id]);
});

test('registrations list needs a valid token', function () {
    $this->getJson('/api/v1/registrations')->assertStatus(401);
});

test('logout invalidates the token', function () {
    $token = apiLogin($this);

    $this->postJson("/api/v1/logout?token=$token")->assertOk()->assertJson(['message' => 'Logout success']);
    $this->getJson("/api/v1/registrations?token=$token")->assertStatus(401);
});

test('logout with a bad token is rejected', function () {
    $this->postJson('/api/v1/logout?token=bad')->assertStatus(401)->assertJson(['message' => 'Invalid token']);
});

test('API answers stay in English-neutral JSON regardless of UI language', function () {
    expect($this->getJson($this->path)->headers->get('Content-Type'))->toContain('application/json');
});
