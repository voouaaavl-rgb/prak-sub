@extends('forms.layout', ['model' => $event, 'what' => 'event', 'action' => $event->exists ? route('events.update', $event) : route('events.store', [])])
@section('fields')
@include('forms.field', ['name' => 'name', 'label' => 'Name', 'value' => $event->name, 'hint' => 'e.g. React Conf 2026'])
@include('forms.field', ['name' => 'slug', 'label' => 'Slug', 'value' => $event->slug, 'hint' => 'e.g. react-conf-2026'])
@include('forms.field', ['name' => 'date', 'label' => 'Date', 'type' => 'date', 'value' => $event->date?->format('Y-m-d')])
@endsection
