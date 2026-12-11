<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

use App\Models\{Attendee, Channel, Event, Organizer, Registration, Room, Session, Ticket};

// ---- Помощники для создания тестовых данных ----

function organizer(string $slug = 'demo1', string $password = 'demopass1'): Organizer
{
    return Organizer::forceCreate([
        'name' => ucfirst($slug), 'slug' => $slug, 'email' => "$slug@worldskills.org",
        'password_hash' => Hash::make($password),
    ]);
}

function makeEvent(Organizer $o, string $slug = 'react-conf', string $date = '2026-06-12'): Event
{
    return Event::create(['organizer_id' => $o->id, 'name' => 'React Conf', 'slug' => $slug, 'date' => $date]);
}

function makeTicket(Event $e, string $name = 'Normal', float $cost = 100, ?array $rule = null): Ticket
{
    return Ticket::create(['event_id' => $e->id, 'name' => $name, 'cost' => $cost,
        'special_validity' => $rule ? json_encode($rule) : null]);
}

function makeRoom(Event $e, int $capacity = 50, string $name = 'Main room'): Room
{
    $channel = Channel::create(['event_id' => $e->id, 'name' => "Channel $name"]);
    return Room::create(['channel_id' => $channel->id, 'name' => $name, 'capacity' => $capacity]);
}

function makeSession(Room $r, string $type = 'talk', string $start = '2026-06-12 09:00:00', string $end = '2026-06-12 09:45:00', string $title = 'React today'): Session
{
    return Session::create(['room_id' => $r->id, 'title' => $title, 'description' => 'Description', 'speaker' => 'Dan Abramov',
        'start' => $start, 'end' => $end, 'type' => $type, 'cost' => $type === 'workshop' ? 50 : null]);
}

function makeAttendee(string $lastname = 'Smith', string $code = 'ABC123'): Attendee
{
    return Attendee::create(['firstname' => 'John', 'lastname' => $lastname, 'username' => strtolower($lastname),
        'email' => strtolower($lastname).'@example.com', 'registration_code' => $code]);
}

function register(Attendee $a, Ticket $t, array $sessions = []): Registration
{
    $r = Registration::create(['attendee_id' => $a->id, 'ticket_id' => $t->id, 'registration_time' => now()]);
    $r->sessions()->attach($sessions);
    return $r;
}
