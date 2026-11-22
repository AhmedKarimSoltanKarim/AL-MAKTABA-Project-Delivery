@extends('layouts.app')

@section('title', __('Sign in'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-4"><i class="bi bi-shield-lock me-2"></i>{{ __('Sign in to AL-MAKTABA') }}</h1>

                <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">{{ __('Email address') }}</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" dir="ltr"
                               class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="username">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">{{ __('Password') }}</label>
                        <input type="password" id="password" name="password"
                               class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" value="1" id="remember" name="remember">
                        <label class="form-check-label" for="remember">{{ __('Keep me signed in') }}</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">{{ __('Sign in') }}</button>
                </form>

                <p class="text-center small text-body-secondary mt-4 mb-0">
                    {{ __('Not a member yet?') }} <a href="{{ route('register') }}">{{ __('Create a membership') }}</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
