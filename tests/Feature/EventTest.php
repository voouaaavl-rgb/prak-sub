<?php

use App\Models\Event;

beforeEach(function () {
    $this->me = organizer('demo1');
    $this->actingAs($this->me);
});

test('events page shows only my events', function () {
    makeEvent($this->me, 'mine');
    $other = organizer('demo2');
    Event::create(['organizer_id' => $other->id, 'name' => 'Secret Conf', 'slug' => 'secret', 'date' => '2026-07-01']);

    $this->get('/events')->assertOk()->assertSee('React Conf')->assertDontSee('Secret Conf');
});

test('empty events page shows a message in English', function () {
    $this->get('/events')->assertOk()->assertSee('No events yet.');
});

test('event can be created with valid data', function () {
    $this->post('/events', ['name' => 'React Conf 2026', 'slug' => 'react-conf-2026', 'date' => '2026-06-12'])
        ->assertRedirect();

    $this->assertDatabaseHas('events', ['slug' => 'react-conf-2026', 'organizer_id' => $this->me->id]);
});

test('event name is required', function () {
    $this->post('/events', ['name' => '', 'slug' => 'abc', 'date' => '2026-06-12'])
        ->assertSessionHasErrors(['name' => 'Name is required.']);
});

test('slug accepts only a-z, 0-9 and dash', function (string $slug) {
    $this->post('/events', ['name' => 'X', 'slug' => $slug, 'date' => '2026-06-12'])
        ->assertSessionHasErrors('slug');
    expect(Event::count())->toBe(0);
})->with(['UPPER', 'with space', 'under_score', 'dot.dot', '']);

test('slug must be unique for the same organizer', function () {
    makeEvent($this->me, 'taken');

    $this->post('/events', ['name' => 'Another', 'slug' => 'taken', 'date' => '2026-06-12'])
        ->assertSessionHasErrors(['slug' => 'Slug is already used']);
});

test('different organizers may use the same slug', function () {
    $other = organizer('demo2');
    Event::create(['organizer_id' => $other->id, 'name' => 'X', 'slug' => 'same', 'date' => '2026-06-12']);

    $this->post('/events', ['name' => 'Mine', 'slug' => 'same', 'date' => '2026-06-12'])
        ->assertSessionDoesntHaveErrors();
});

test('date must be in yyyy-mm-dd format', function (string $date) {
    $this->post('/events', ['name' => 'X', 'slug' => 'x', 'date' => $date])->assertSessionHasErrors('date');
})->with(['12.06.2026', '2026/06/12', '12 June 2026', '2026-6-1', '', 'abc']);

test('event can be edited', function () {
    $event = makeEvent($this->me, 'old-slug');

    $this->put("/events/{$event->id}", ['name' => 'Renamed', 'slug' => 'new-slug', 'date' => '2026-08-01'])
        ->assertRedirect();

    $this->assertDatabaseHas('events', ['id' => $event->id, 'name' => 'Renamed', 'slug' => 'new-slug']);
});

test('event keeps its own slug when edited', function () {
    $event = makeEvent($this->me, 'keep');

    $this->put("/events/{$event->id}", ['name' => 'Same slug', 'slug' => 'keep', 'date' => '2026-08-01'])
        ->assertSessionDoesntHaveErrors();
});

test('event page shows tickets, sessions and channels', function () {
    $event = makeEvent($this->me);
    makeTicket($event, 'Normal', 399.99);
    makeSession(makeRoom($event), 'talk', title: 'React suspense');

    $this->get("/events/{$event->id}")->assertOk()
        ->assertSee('Normal')->assertSee('399.99')->assertSee('React suspense');
});

test('I cannot open or edit another organizer event', function () {
    $other = organizer('demo2');
    $foreign = makeEvent($other, 'foreign');

    $this->get("/events/{$foreign->id}")->assertNotFound();
    $this->get("/events/{$foreign->id}/edit")->assertNotFound();
    $this->put("/events/{$foreign->id}", ['name' => 'Hack', 'slug' => 'hack', 'date' => '2026-01-01'])->assertNotFound();

    $this->assertDatabaseMissing('events', ['name' => 'Hack']);
});

test('event create form uses a calendar date picker', function () {
    $this->get('/events/create')->assertOk()
        ->assertSee('type="date"', false)
        ->assertSee('e.g. react-conf-2026', false);
});
