@extends('layouts.base')
@section('body')
<nav class="navbar navbar-dark fixed-top bg-dark flex-md-nowrap p-0 shadow">
    <a class="navbar-brand col-sm-3 col-md-2 mr-0" href="{{ route('events.index') }}">{{ __('Event Platform') }}</a>
    <span class="navbar-organizer w-100">{{ auth()->user()->name }}</span>
    <form method="post" action="{{ route('logout') }}" class="px-3">@csrf
        <button class="btn btn-link nav-link text-nowrap text-white-50">{{ __('Sign out') }}</button>
    </form>
</nav>
<div class="container-fluid"><div class="row">
    <nav class="col-md-2 d-none d-md-block bg-light sidebar"><div class="sidebar-sticky">
        <ul class="nav flex-column"><li class="nav-item"><a class="nav-link {{ request()->routeIs('events.index') ? 'active' : '' }}" href="{{ route('events.index') }}">{{ __('Manage Events') }}</a></li></ul>
        @if(isset($event) && $event->exists)
            <h6 class="sidebar-heading px-3 mt-4 mb-1 text-muted">{{ $event->name }}</h6>
            <ul class="nav flex-column"><li class="nav-item"><a class="nav-link {{ request()->routeIs('events.show') ? 'active' : '' }}" href="{{ route('events.show', $event) }}">{{ __('Overview') }}</a></li></ul>
            <h6 class="sidebar-heading px-3 mt-4 mb-1 text-muted">{{ __('Reports') }}</h6>
            <ul class="nav flex-column"><li class="nav-item"><a class="nav-link {{ request()->routeIs('events.reports') ? 'active' : '' }}" href="{{ route('events.reports', $event) }}">{{ __('Room capacity') }}</a></li></ul>
        @endif
    </div></nav>
    <main class="col-md-9 ml-sm-auto col-lg-10 px-4">
        @if(session('success'))<div class="alert alert-success mt-3">{{ __(session('success')) }}</div>@endif
        <div class="border-bottom mb-3 pt-3 pb-2">
            @if(isset($event) && $event->exists)
                <div class="d-flex justify-content-between align-items-center">
                    <h1 class="h2">{{ $event->name }}</h1>
                    @if(request()->routeIs('events.show'))<a href="{{ route('events.edit', $event) }}" class="btn btn-sm btn-outline-secondary">{{ __('Edit event') }}</a>@endif
                </div>
                <span class="h6">{{ $event->date->translatedFormat(__('F j, Y')) }}</span>
            @else
                <div class="d-flex justify-content-between align-items-center">
                    <h1 class="h2">{{ __('Manage Events') }}</h1>
                    @if(request()->routeIs('events.index'))<a href="{{ route('events.create') }}" class="btn btn-sm btn-outline-secondary">{{ __('Create new event') }}</a>@endif
                </div>
            @endif
        </div>
        @yield('content')
    </main>
</div></div>
@endsection
