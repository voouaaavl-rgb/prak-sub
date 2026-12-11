@extends('layouts.app')
@section('content')
@php($head = fn ($title, $type) => '<div class="d-flex justify-content-between align-items-center mb-3 pt-3"><h2 class="h4">'.__($title).'</h2><a class="btn btn-sm btn-outline-secondary" href="'.route("events.{$type}s.create", $event).'">'.__('Create new '.$type).'</a></div>')

{!! $head('Tickets', 'ticket') !!}
<div class="row">
@foreach($event->tickets as $t)
    <div class="col-md-4"><div class="card mb-4 shadow-sm"><div class="card-body">
        <h5 class="card-title"><a href="{{ route('events.tickets.edit', [$event, $t]) }}">{{ $t->name }}</a></h5>
        <p class="card-text">{{ (float) $t->cost }}.-</p>
        <p class="card-text">{{ $t->description() ?? "\u{00A0}" }}</p>
    </div></div></div>
@endforeach
</div>

{!! $head('Sessions', 'session') !!}
<div class="table-responsive"><table class="table table-striped">
    <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Type') }}</th><th class="w-100">{{ __('Title') }}</th><th>{{ __('Speaker') }}</th><th>{{ __('Channel') }}</th></tr></thead>
    <tbody>
    @foreach($sessions as $s)
        <tr>
            <td class="text-nowrap">{{ $s->start->format('H:i') }} - {{ $s->end->format('H:i') }}</td>
            <td>{{ __(ucfirst($s->type)) }}</td>
            <td><a href="{{ route('events.sessions.edit', [$event, $s]) }}">{{ $s->title }}</a></td>
            <td class="text-nowrap">{{ $s->speaker }}</td>
            <td class="text-nowrap">{{ $s->room->channel->name }} / {{ $s->room->name }}</td>
        </tr>
    @endforeach
    </tbody>
</table></div>

{!! $head('Channels', 'channel') !!}
<div class="row">
@foreach($event->channels as $c)
    <div class="col-md-4"><div class="card mb-4 shadow-sm"><div class="card-body">
        <h5 class="card-title"><a href="{{ route('events.channels.edit', [$event, $c]) }}">{{ $c->name }}</a></h5>
        <p class="card-text">{{ __('Sessions: :s, rooms: :r', ['s' => $c->sessions->count(), 'r' => $c->rooms->count()]) }}</p>
    </div></div></div>
@endforeach
</div>

{!! $head('Rooms', 'room') !!}
<table class="table table-striped">
    <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Capacity') }}</th></tr></thead>
    <tbody>
    @foreach($event->rooms as $r)
        <tr><td><a href="{{ route('events.rooms.edit', [$event, $r]) }}">{{ $r->name }}</a></td><td>{{ number_format($r->capacity) }}</td></tr>
    @endforeach
    </tbody>
</table>
@endsection
