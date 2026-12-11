@extends('forms.layout', ['model' => $event, 'what' => 'event', 'action' => $event->exists ? route('events.update', $event) : route('events.store', [])])
@section('fields')
@include('forms.field', ['name' => 'name', 'label' => 'Name', 'value' => $event->name])
@include('forms.field', ['name' => 'slug', 'label' => 'Slug', 'value' => $event->slug])
@include('forms.field', ['name' => 'date', 'label' => 'Date', 'value' => $event->date?->format('Y-m-d'), 'hint' => 'yyyy-mm-dd'])
@endsection
