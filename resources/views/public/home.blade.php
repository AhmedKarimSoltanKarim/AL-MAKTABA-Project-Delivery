@extends('layouts.app')

@section('title', __('Welcome'))

@section('content')
<section class="p-4 p-lg-5 mb-4 bg-body rounded-3 shadow-sm">
    <h1 class="display-5 fw-bold">{{ __('Welcome to AL-MAKTABA') }}</h1>
    <p class="lead text-body-secondary">{{ __('Library Management System') }}</p>
    @guest
        <div class="d-flex gap-2 mt-4">
            <a href="{{ route('login') }}" class="btn btn-outline-primary">{{ __('Sign in') }}</a>
            <a href="{{ route('register') }}" class="btn btn-primary">{{ __('Become a member') }}</a>
        </div>
    @endguest
</section>
@endsection
