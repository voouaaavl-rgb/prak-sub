<?php

use App\Models\{Channel, Room};

beforeEach(function () {
    $this->me = organizer();
    $this->event = makeEvent($this->me);
    $this->actingAs($this->me);
});

test('channel can be created', function () {
    $this->post("/events/{$this->event->id}/channels", ['name' => "What's new"])->assertRedirect();

    $this->assertDatabaseHas('channels', ['event_id' => $this->event->id, 'name' => "What's new"]);
});

test('channel name is required and limited to 45 characters', function () {
    $this->post("/events/{$this->event->id}/channels", ['name' => ''])
        ->assertSessionHasErrors(['name' => 'Name is required.']);
    $this->post("/events/{$this->event->id}/channels", ['name' => str_repeat('a', 46)])->assertSessionHasErrors('name');
    expect(Channel::count())->toBe(0);
});

test('channel can be renamed', function () {
    $c = Channel::create(['event_id' => $this->event->id, 'name' => 'Old']);

    $this->put("/events/{$this->event->id}/channels/{$c->id}", ['name' => 'New'])->assertRedirect();

    expect($c->fresh()->name)->toBe('New');
});

test('room can be created in my channel', function () {
    $c = Channel::create(['event_id' => $this->event->id, 'name' => 'General']);

    $this->post("/events/{$this->event->id}/rooms", ['name' => 'Main room', 'channel_id' => $c->id, 'capacity' => 200])
        ->assertRedirect();

    $this->assertDatabaseHas('rooms', ['name' => 'Main room', 'capacity' => 200, 'channel_id' => $c->id]);
});

test('room capacity must be a whole number of at least 1', function (mixed $capacity) {
    $c = Channel::create(['event_id' => $this->event->id, 'name' => 'General']);

    $this->post("/events/{$this->event->id}/rooms", ['name' => 'R', 'channel_id' => $c->id, 'capacity' => $capacity])
        ->assertSessionHasErrors('capacity');
    expect(Room::count())->toBe(0);
})->with(['0', '-3', 'abc', '', '2.5']);

test('room cannot be placed in a channel of another event', function () {
    $foreign = Channel::create(['event_id' => makeEvent(organizer('demo2'), 'other')->id, 'name' => 'Foreign']);

    $this->post("/events/{$this->event->id}/rooms", ['name' => 'R', 'channel_id' => $foreign->id, 'capacity' => 10])
        ->assertSessionHasErrors('channel_id');
});

test('room form lists my channels', function () {
    Channel::create(['event_id' => $this->event->id, 'name' => 'General React']);

    $this->get("/events/{$this->event->id}/rooms/create")->assertOk()->assertSee('General React');
});

test('channel of another organizer cannot be edited', function () {
    $foreignEvent = makeEvent(organizer('demo2'), 'other');
    $c = Channel::create(['event_id' => $foreignEvent->id, 'name' => 'Foreign']);

    $this->get("/events/{$foreignEvent->id}/channels/{$c->id}/edit")->assertNotFound();
});
