@extends('layouts.app')

@section('title', __('My Library'))

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 mb-0">{{ __('Welcome back, :name', ['name' => $member->name]) }}</h1>
        <span class="text-body-secondary small">{{ __('Membership :number', ['number' => $member->membership_number]) }}</span>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('member.profile') }}" class="btn btn-outline-secondary"><i class="bi bi-person-gear me-1"></i>{{ __('My profile') }}</a>
    </div>
</div>

@endsection
