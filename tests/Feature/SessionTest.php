<?php

use App\Models\Session;

beforeEach(function () {
    $this->me = organizer();
    $this->event = makeEvent($this->me);
    $this->room = makeRoom($this->event);
    $this->actingAs($this->me);
    $this->url = "/events/{$this->event->id}/sessions";
    $this->valid = fn (array $over = []) => array_merge([
        'type' => 'talk', 'title' => 'React today and tomorrow', 'speaker' => 'Dan Abramov',
        'room_id' => $this->room->id, 'cost' => 0,
        'start' => '2026-06-12 09:00', 'end' => '2026-06-12 09:45', 'description' => 'An overview.',
    ], $over);
});

test('session can be created', function () {
    $this->post($this->url, ($this->valid)())->assertRedirect()->assertSessionDoesntHaveErrors();

    $this->assertDatabaseHas('sessions', ['title' => 'React today and tomorrow', 'room_id' => $this->room->id]);
});

test('session accepts values from the browser date-time picker', function () {
    $this->post($this->url, ($this->valid)(['start' => '2026-06-12T09:00', 'end' => '2026-06-12T09:45']))
        ->assertSessionDoesntHaveErrors();

    expect(Session::first()->start->format('Y-m-d H:i'))->toBe('2026-06-12 09:00')
        ->and(Session::first()->end->format('Y-m-d H:i'))->toBe('2026-06-12 09:45');
});

test('required fields are checked', function (string $field) {
    $this->post($this->url, ($this->valid)([$field => '']))->assertSessionHasErrors($field);
})->with(['title', 'speaker', 'room_id', 'start', 'end', 'description']);

test('title error message is in English', function () {
    $this->post($this->url, ($this->valid)(['title' => '']))->assertSessionHasErrors(['title' => 'Title is required.']);
});

test('type must be talk or workshop', function () {
    $this->post($this->url, ($this->valid)(['type' => 'party']))->assertSessionHasErrors('type');
});

test('end must be after start', function () {
    $this->post($this->url, ($this->valid)(['start' => '2026-06-12 10:00', 'end' => '2026-06-12 09:00']))
        ->assertSessionHasErrors('end');
    expect(Session::count())->toBe(0);
});

test('end equal to start is rejected', function () {
    $this->post($this->url, ($this->valid)(['start' => '2026-06-12 10:00', 'end' => '2026-06-12 10:00']))
        ->assertSessionHasErrors('end');
});

test('wrong date format is rejected', function () {
    $this->post($this->url, ($this->valid)(['start' => '12.06.2026 09:00']))->assertSessionHasErrors('start');
});

test('the same room cannot be booked twice at the same time', function () {
    makeSession($this->room, 'talk', '2026-06-12 09:00:00', '2026-06-12 09:45:00');

    $this->post($this->url, ($this->valid)(['start' => '2026-06-12 09:30', 'end' => '2026-06-12 10:15']))
        ->assertSessionHasErrors(['room_id' => 'Room already booked during this time']);
    expect(Session::count())->toBe(1);
});

test('back-to-back sessions in one room are allowed', function () {
    makeSession($this->room, 'talk', '2026-06-12 09:00:00', '2026-06-12 09:45:00');

    $this->post($this->url, ($this->valid)(['start' => '2026-06-12 09:45', 'end' => '2026-06-12 10:30']))
        ->assertSessionDoesntHaveErrors();
    expect(Session::count())->toBe(2);
});

test('the same time in a different room is allowed', function () {
    makeSession($this->room, 'talk', '2026-06-12 09:00:00', '2026-06-12 09:45:00');
    $second = makeRoom($this->event, 30, 'Side room');

    $this->post($this->url, ($this->valid)(['room_id' => $second->id]))->assertSessionDoesntHaveErrors();
    expect(Session::count())->toBe(2);
});

test('a session can be saved again without clashing with itself', function () {
    $s = makeSession($this->room);

    $this->put("{$this->url}/{$s->id}", ($this->valid)(['title' => 'Renamed']))->assertSessionDoesntHaveErrors();

    expect($s->fresh()->title)->toBe('Renamed');
});

test('a talk never has its own price', function () {
    $this->post($this->url, ($this->valid)(['type' => 'talk', 'cost' => 99]))->assertSessionDoesntHaveErrors();

    expect(Session::first()->cost)->toBeNull();
});

test('a workshop keeps its price', function () {
    $this->post($this->url, ($this->valid)(['type' => 'workshop', 'cost' => 50]))->assertSessionDoesntHaveErrors();

    expect((float) Session::first()->cost)->toBe(50.0);
});

test('a room from another event cannot be used', function () {
    $foreignRoom = makeRoom(makeEvent(organizer('demo2'), 'other'));

    $this->post($this->url, ($this->valid)(['room_id' => $foreignRoom->id]))->assertSessionHasErrors('room_id');
});

test('session form uses date-time pickers', function () {
    $this->get("{$this->url}/create")->assertOk()
        ->assertSee('type="datetime-local"', false)
        ->assertSee('Talk')->assertSee('Workshop');
});

test('session edit form shows saved time in the picker', function () {
    $s = makeSession($this->room, 'talk', '2026-06-12 09:00:00', '2026-06-12 09:45:00');

    $this->get("{$this->url}/{$s->id}/edit")->assertOk()
        ->assertSee('value="2026-06-12T09:00"', false)
        ->assertSee('value="2026-06-12T09:45"', false);
});
