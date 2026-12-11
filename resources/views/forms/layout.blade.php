@extends('layouts.app')
@section('content')
<h2 class="h4 mb-3 pt-3">{{ $model->exists ? 'Edit' : 'Create new' }} {{ $what }}</h2>
<form method="post" action="{{ $action }}" novalidate>
    @csrf
    @if($model->exists) @method('PUT') @endif
    @yield('fields')
    <hr class="mb-4">
    <button class="btn btn-primary" type="submit">Save {{ $what }}</button>
    <a href="{{ $event->exists ? route('events.show', $event) : route('events.index') }}" class="btn btn-link">Cancel</a>
</form>
@endsection
