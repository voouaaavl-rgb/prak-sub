@extends('forms.layout', ['model' => $ticket, 'what' => 'ticket', 'action' => $ticket->exists ? route('events.tickets.update', [$event, $ticket]) : route('events.tickets.store', $event)])
@section('fields')
@php($rule = $ticket->rule())
@include('forms.field', ['name' => 'name', 'label' => 'Name', 'value' => $ticket->name, 'hint' => 'e.g. Normal'])
@include('forms.field', ['name' => 'cost', 'label' => 'Cost', 'type' => 'number', 'value' => $ticket->cost ?? 0])
@include('forms.field', ['name' => 'special_validity', 'label' => 'Special Validity', 'value' => $rule['type'] ?? '', 'options' => ['' => 'None', 'amount' => 'Limited amount', 'date' => 'Purchaseable till date']])
@include('forms.field', ['name' => 'amount', 'label' => 'Maximum amount of tickets to be sold', 'type' => 'number', 'value' => $rule['amount'] ?? 0])
@include('forms.field', ['name' => 'valid_until', 'label' => 'Tickets can be sold until', 'type' => 'datetime-local', 'value' => $rule['date'] ?? ''])
@endsection
