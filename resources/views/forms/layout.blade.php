@extends('layouts.app')
@section('content')
<h2 class="h4 mb-3 pt-3">{{ __(($model->exists ? 'Edit ' : 'Create new ').$what) }}</h2>
<form method="post" action="{{ $action }}" novalidate>
    @csrf
    @if($model->exists) @method('PUT') @endif
    @yield('fields')
    <hr class="mb-4">
    <button class="btn btn-primary" type="submit">{{ __('Save '.$what) }}</button>
    <a href="{{ $event->exists ? route('events.show', $event) : route('events.index') }}" class="btn btn-link">{{ __('Cancel') }}</a>
</form>
<script>
(function () {
    var name = document.getElementById('name'), slug = document.getElementById('slug');
    if (!name || !slug) return;
    var touched = slug.value !== '';
    slug.addEventListener('input', function () { touched = true; });
    name.addEventListener('input', function () {
        if (touched) return;
        slug.value = name.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 45);
    });
})();
</script>
@endsection
