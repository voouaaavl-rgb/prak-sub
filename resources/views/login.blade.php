@extends('layouts.base')
@section('body')
<div class="container-fluid"><div class="row"><main class="col-md-6 mx-sm-auto px-4">
    <div class="pt-3 pb-2 mb-3 border-bottom text-center"><h1 class="h2">{{ __('WorldSkills Event Platform') }}</h1></div>
    <form class="form-signin" method="post" action="{{ url('login') }}">
        @csrf
        <h1 class="h3 mb-3 font-weight-normal">{{ __('Please sign in') }}</h1>
        @if(session('error'))<div class="alert alert-danger">{{ __(session('error')) }}</div>@endif
        <input type="email" name="email" class="form-control" placeholder="{{ __('Email') }}" value="{{ old('email') }}" autofocus>
        <input type="password" name="password" class="form-control" placeholder="{{ __('Password') }}">
        <button class="btn btn-lg btn-primary btn-block" type="submit">{{ __('Sign in') }}</button>
    </form>
</main></div></div>
@endsection
