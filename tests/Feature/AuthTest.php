<?php

test('guest sees the English login page', function () {
    $this->get('/')->assertOk()->assertSee('Please sign in')->assertSee('Sign in');
});

test('organizer can sign in with correct credentials', function () {
    organizer('demo1', 'demopass1');

    $this->post('/login', ['email' => 'demo1@worldskills.org', 'password' => 'demopass1'])
        ->assertRedirect(route('events.index'));

    $this->assertAuthenticated();
});

test('wrong password is rejected', function () {
    organizer('demo1', 'demopass1');

    $this->post('/login', ['email' => 'demo1@worldskills.org', 'password' => 'wrong'])
        ->assertRedirect()->assertSessionHas('error', 'Email or password not correct');

    $this->assertGuest();
});

test('unknown email is rejected', function () {
    $this->post('/login', ['email' => 'nobody@worldskills.org', 'password' => 'x'])->assertRedirect();
    $this->assertGuest();
});

test('empty login form does not crash', function () {
    $this->post('/login', [])->assertRedirect();
    $this->assertGuest();
});

test('guest is redirected from protected pages to login', function () {
    $this->get('/events')->assertRedirect('/');
    $this->get('/events/create')->assertRedirect('/');
});

test('signed in organizer is redirected away from login page', function () {
    $this->actingAs(organizer())->get('/')->assertRedirect('/events');
});

test('organizer can sign out', function () {
    $this->actingAs(organizer())->post('/logout')->assertRedirect(route('login'));
    $this->assertGuest();
});
