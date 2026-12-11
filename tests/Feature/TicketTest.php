<?php

use App\Models\Ticket;
use Carbon\Carbon;

beforeEach(function () {
    $this->me = organizer();
    $this->event = makeEvent($this->me);
    $this->actingAs($this->me);
    $this->url = "/events/{$this->event->id}/tickets";
});

test('plain ticket can be created', function () {
    $this->post($this->url, ['name' => 'Normal', 'cost' => '399.99', 'special_validity' => ''])->assertRedirect();

    $t = Ticket::first();
    expect($t->name)->toBe('Normal')->and((float) $t->cost)->toBe(399.99)->and($t->special_validity)->toBeNull();
});

test('limited amount ticket stores the amount', function () {
    $this->post($this->url, ['name' => 'Scholarship', 'cost' => 100, 'special_validity' => 'amount', 'amount' => 30])
        ->assertRedirect();

    expect(Ticket::first()->rule())->toBe(['type' => 'amount', 'amount' => 30]);
});

test('date ticket accepts a value from the browser date-time picker', function () {
    // datetime-local отправляет букву T между датой и временем
    $this->post($this->url, ['name' => 'Early Bird', 'cost' => 250, 'special_validity' => 'date',
        'valid_until' => '2026-12-31T18:00'])->assertSessionDoesntHaveErrors();

    expect(Ticket::first()->rule())->toBe(['type' => 'date', 'date' => '2026-12-31 18:00']);
});

test('date ticket also accepts a plain date', function () {
    $this->post($this->url, ['name' => 'Early Bird', 'cost' => 250, 'special_validity' => 'date',
        'valid_until' => '2026-12-31'])->assertSessionDoesntHaveErrors();
});

test('ticket name is required', function () {
    $this->post($this->url, ['name' => '', 'cost' => 10])->assertSessionHasErrors(['name' => 'Name is required.']);
});

test('ticket cost must be a non-negative number', function (mixed $cost) {
    $this->post($this->url, ['name' => 'X', 'cost' => $cost])->assertSessionHasErrors('cost');
})->with(['-5', 'abc', '', '99999999']);

test('amount is required for a limited ticket', function () {
    $this->post($this->url, ['name' => 'X', 'cost' => 1, 'special_validity' => 'amount', 'amount' => ''])
        ->assertSessionHasErrors('amount');
});

test('amount must be at least 1', function () {
    $this->post($this->url, ['name' => 'X', 'cost' => 1, 'special_validity' => 'amount', 'amount' => 0])
        ->assertSessionHasErrors('amount');
});

test('date is required for a date ticket', function () {
    $this->post($this->url, ['name' => 'X', 'cost' => 1, 'special_validity' => 'date', 'valid_until' => ''])
        ->assertSessionHasErrors('valid_until');
});

test('unknown special validity is rejected', function () {
    $this->post($this->url, ['name' => 'X', 'cost' => 1, 'special_validity' => 'forever'])
        ->assertSessionHasErrors('special_validity');
});

test('ticket can be edited', function () {
    $t = makeTicket($this->event, 'Old', 10);

    $this->put("{$this->url}/{$t->id}", ['name' => 'New', 'cost' => 20])->assertRedirect();

    $this->assertDatabaseHas('event_tickets', ['id' => $t->id, 'name' => 'New']);
});

test('edit form shows the saved date in the date-time picker', function () {
    $t = makeTicket($this->event, 'Early', 10, ['type' => 'date', 'date' => '2026-12-31 18:00']);

    $this->get("{$this->url}/{$t->id}/edit")->assertOk()
        ->assertSee('type="datetime-local"', false)
        ->assertSee('value="2026-12-31T18:00"', false);
});

test('a ticket of another event cannot be edited through my event', function () {
    $otherEvent = makeEvent(organizer('demo2'), 'other');
    $t = makeTicket($otherEvent);

    $this->get("{$this->url}/{$t->id}/edit")->assertNotFound();
});

// ---- Доступность билета ----

test('ticket without rules is always available', function () {
    expect(makeTicket($this->event)->available())->toBeTrue();
});

test('date ticket is available before the deadline and not after', function () {
    Carbon::setTestNow('2026-06-10 12:00:00');

    $future = makeTicket($this->event, 'F', 1, ['type' => 'date', 'date' => '2026-06-10 18:00']);
    $past = makeTicket($this->event, 'P', 1, ['type' => 'date', 'date' => '2026-06-10 11:00']);

    expect($future->available())->toBeTrue()->and($past->available())->toBeFalse();
});

test('date ticket without time is valid until the end of that day', function () {
    $t = makeTicket($this->event, 'D', 1, ['type' => 'date', 'date' => '2026-06-10']);

    Carbon::setTestNow('2026-06-10 23:30:00');
    expect($t->available())->toBeTrue();

    Carbon::setTestNow('2026-06-11 00:01:00');
    expect($t->available())->toBeFalse();
});

test('amount ticket becomes unavailable when the limit is reached', function () {
    $t = makeTicket($this->event, 'L', 1, ['type' => 'amount', 'amount' => 2]);

    register(makeAttendee('One', 'AAA111'), $t);
    expect($t->available())->toBeTrue();

    register(makeAttendee('Two', 'BBB222'), $t);
    expect($t->available())->toBeFalse();
});

test('ticket description is human readable in English', function () {
    $amount = makeTicket($this->event, 'A', 1, ['type' => 'amount', 'amount' => 30]);
    $date = makeTicket($this->event, 'D', 1, ['type' => 'date', 'date' => '2026-12-31 18:00']);

    expect($amount->description())->toBe('30 tickets available')
        ->and($date->description())->toBe('Available until December 31, 2026')
        ->and(makeTicket($this->event)->description())->toBeNull();
});
