@extends('forms.layout', ['model' => $channel, 'what' => 'channel', 'action' => $channel->exists ? route('events.channels.update', [$event, $channel]) : route('events.channels.store', $event)])
@section('fields')
@include('forms.field', ['name' => 'name', 'label' => 'Name', 'value' => $channel->name, 'hint' => 'e.g. Main stage'])
@endsection
