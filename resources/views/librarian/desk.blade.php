@extends('layouts.app')

@section('title', __('Circulation Desk'))

@section('content')
<h1 class="h4 mb-4"><i class="bi bi-arrow-left-right me-2"></i>{{ __('Circulation desk') }}</h1>

<div class="card border-0 shadow-sm">
    <div class="card-body text-body-secondary">{{ __('No circulation activity yet.') }}</div>
</div>
@endsection
