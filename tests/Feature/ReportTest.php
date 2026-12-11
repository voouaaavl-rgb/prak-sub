<?php

beforeEach(function () {
    $this->me = organizer();
    $this->event = makeEvent($this->me);
    $this->actingAs($this->me);
});

test('report page opens and shows the chart', function () {
    $this->get("/events/{$this->event->id}/reports")->assertOk()->assertSee('<canvas id="chart"', false);
});

test('report counts all registered attendees for a talk', function () {
    $ticket = makeTicket($this->event);
    $room = makeRoom($this->event, 100);
    makeSession($room, 'talk', title: 'Keynote');
    register(makeAttendee('One', 'A00001'), $ticket);
    register(makeAttendee('Two', 'A00002'), $ticket);

    $this->get("/events/{$this->event->id}/reports")->assertOk()
        ->assertSee('Keynote')->assertSee('"attendees":2', false)->assertSee('"capacity":100', false);
});

test('report counts only enrolled attendees for a workshop', function () {
    $ticket = makeTicket($this->event);
    $room = makeRoom($this->event, 20);
    $workshop = makeSession($room, 'workshop', title: 'Hands-on');
    register(makeAttendee('One', 'A00001'), $ticket, [$workshop->id]);
    register(makeAttendee('Two', 'A00002'), $ticket);

    $this->get("/events/{$this->event->id}/reports")->assertOk()->assertSee('"attendees":1', false);
});

test('report of another organizer event is not available', function () {
    $foreign = makeEvent(organizer('demo2'), 'other');

    $this->get("/events/{$foreign->id}/reports")->assertNotFound();
});

test('report page needs a login', function () {
    auth()->logout();

    $this->get("/events/{$this->event->id}/reports")->assertRedirect('/');
});
