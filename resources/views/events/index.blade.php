@extends('layouts.app')
@section('content')
<div class="row events">
    @forelse($events as $e)
        <div class="col-md-4"><div class="card mb-4 shadow-sm">
            <a href="{{ route('events.show', $e) }}" class="btn text-left event"><div class="card-body">
                <h5 class="card-title">{{ $e->name }}</h5>
                <p class="card-subtitle">{{ $e->date->translatedFormat(__('F j, Y')) }}</p>
                <hr>
                <p class="card-text">{{ __(':count registrations', ['count' => number_format($e->registrations_count)]) }}</p>
            </div></a>
        </div></div>
    @empty
        <p class="col">{{ __('No events yet.') }}</p>
    @endforelse
</div>
@endsection
