<?php

use App\Http\Middleware\NormalizeDates;
use Illuminate\Http\Request;

function hasCyrillic(string $html): bool
{
    return (bool) preg_match('/[А-Яа-яЁё]/u', $html);
}

test('the interface language is English', function () {
    expect(app()->getLocale())->toBe('en');
    $this->get('/');
    expect(app()->getLocale())->toBe('en');
});

test('no Russian text on any organizer page', function () {
    $me = organizer();
    $event = makeEvent($me);
    $room = makeRoom($event);
    $session = makeSession($room);
    $ticket = makeTicket($event);
    $this->actingAs($me);

    foreach ([
        '/events', '/events/create', "/events/{$event->id}", "/events/{$event->id}/edit",
        "/events/{$event->id}/reports",
        "/events/{$event->id}/tickets/create", "/events/{$event->id}/tickets/{$ticket->id}/edit",
        "/events/{$event->id}/sessions/create", "/events/{$event->id}/sessions/{$session->id}/edit",
        "/events/{$event->id}/channels/create", "/events/{$event->id}/rooms/create",
    ] as $url) {
        $html = $this->get($url)->assertOk()->getContent();
        expect(hasCyrillic($html))->toBeFalse("Russian text found on $url");
    }
});

test('no Russian text on the login page', function () {
    expect(hasCyrillic($this->get('/')->getContent()))->toBeFalse();
});

test('validation errors are in English', function () {
    $this->actingAs(organizer());

    $this->from('/events/create')->post('/events', ['name' => 'X', 'slug' => 'x', 'date' => 'bad']);

    $html = $this->get('/events/create')->getContent();
    expect(hasCyrillic($html))->toBeFalse();
});

test('dates are shown with English month names', function () {
    $me = organizer();
    makeEvent($me, 'june', '2026-06-12');

    $this->actingAs($me)->get('/events')->assertSee('June 12, 2026');
});

test('every form field has an example placeholder', function () {
    $me = organizer();
    $event = makeEvent($me);
    $this->actingAs($me);

    $this->get('/events/create')->assertSee('placeholder="e.g. React Conf 2026"', false);
    $this->get("/events/{$event->id}/sessions/create")->assertSee('placeholder="e.g. Dan Abramov"', false);
    $this->get("/events/{$event->id}/tickets/create")->assertSee('placeholder="e.g. Normal"', false);
    $this->get("/events/{$event->id}/rooms/create")->assertSee('placeholder="e.g. Main room"', false);
    $this->get("/events/{$event->id}/channels/create")->assertSee('placeholder="e.g. Main stage"', false);
});

test('slug is filled in automatically from the name', function () {
    $this->actingAs(organizer())->get('/events/create')->assertSee("slug.value = name.value.toLowerCase()", false);
});

// ---- Middleware, который превращает значение календаря в формат базы ----

test('date-time picker values are converted for validation', function (string $in, string $out) {
    $request = Request::create('/', 'POST', ['start' => $in]);

    (new NormalizeDates)->handle($request, fn ($r) => response('ok'));

    expect($request->input('start'))->toBe($out);
})->with([
    'with T' => ['2026-06-12T09:00', '2026-06-12 09:00'],
    'with seconds' => ['2026-06-12T09:00:30', '2026-06-12 09:00'],
    'already ok' => ['2026-06-12 09:00', '2026-06-12 09:00'],
    'plain date' => ['2026-06-12', '2026-06-12'],
    'garbage' => ['hello', 'hello'],
]);

test('middleware ignores arrays and missing fields', function () {
    $request = Request::create('/', 'POST', ['start' => ['x']]);

    (new NormalizeDates)->handle($request, fn ($r) => response('ok'));

    expect($request->input('start'))->toBe(['x'])->and($request->has('end'))->toBeFalse();
});
