@extends('forms.layout', ['model' => $room, 'what' => 'room', 'action' => $room->exists ? route('events.rooms.update', [$event, $room]) : route('events.rooms.store', $event)])
@section('fields')
@include('forms.field', ['name' => 'name', 'label' => 'Name', 'value' => $room->name, 'hint' => 'e.g. Main room'])
@include('forms.field', ['name' => 'channel_id', 'label' => 'Channel', 'value' => $room->channel_id, 'options' => $event->channels->pluck('name', 'id')])
@include('forms.field', ['name' => 'capacity', 'label' => 'Capacity', 'type' => 'number', 'value' => $room->capacity])
@endsection
