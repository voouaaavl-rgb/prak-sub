<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Защита: тесты никогда не должны работать с рабочей базой
        if (config('database.default') !== 'sqlite') {
            $this->fail('Tests must run on the in-memory SQLite database, not on '.config('database.default'));
        }

        $this->createSchema();
    }

    protected function tearDown(): void
    {
        \Carbon\Carbon::setTestNow();
        parent::tearDown();
    }

    // Те же таблицы, что в database/db-dump.sql, но в синтаксисе SQLite
    private function createSchema(): void
    {
        foreach ([
            'CREATE TABLE organizers (id integer primary key autoincrement, name varchar(45) not null, slug varchar(45) not null, email varchar(255), password_hash varchar(255) not null)',
            'CREATE TABLE events (id integer primary key autoincrement, organizer_id integer not null, name varchar(45), slug varchar(45), date date)',
            'CREATE TABLE event_tickets (id integer primary key autoincrement, event_id integer not null, name varchar(45), cost decimal(9,2), special_validity varchar(255))',
            'CREATE TABLE channels (id integer primary key autoincrement, event_id integer not null, name varchar(45))',
            'CREATE TABLE rooms (id integer primary key autoincrement, channel_id integer not null, name varchar(45), capacity integer)',
            'CREATE TABLE "sessions" (id integer primary key autoincrement, room_id integer not null, title varchar(255) not null, description text, speaker varchar(45), "start" datetime not null, "end" datetime not null, type varchar(10) not null, cost decimal(9,2))',
            'CREATE TABLE attendees (id integer primary key autoincrement, firstname varchar(45) not null, lastname varchar(45) not null, username varchar(45) not null, email varchar(255) not null, registration_code varchar(6) not null, login_token varchar(255))',
            'CREATE TABLE registrations (id integer primary key autoincrement, attendee_id integer not null, ticket_id integer not null, registration_time datetime)',
            'CREATE TABLE session_registrations (id integer primary key autoincrement, registration_id integer not null, session_id integer not null)',
        ] as $sql) {
            DB::statement($sql);
        }
    }
}
