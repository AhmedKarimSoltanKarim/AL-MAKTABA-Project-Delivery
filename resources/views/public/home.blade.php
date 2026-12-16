@extends('layouts.app')

@section('title', __('Welcome'))

@section('content')
<section class="p-4 p-lg-5 mb-4 bg-body rounded-3 shadow-sm">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <h1 class="display-5 fw-bold">{{ __('Welcome to AL-MAKTABA') }}</h1>
            <p class="lead text-body-secondary">{{ __('Search our collection, check availability in real time and reserve titles before you visit the desk.') }}</p>
            <form action="{{ route('catalog.index') }}" method="GET" class="d-flex gap-2 mt-4" role="search">
                <input type="search" name="q" class="form-control form-control-lg" placeholder="{{ __('Title, author, ISBN or publisher') }}" aria-label="{{ __('Search the catalog') }}">
                <button class="btn btn-primary btn-lg" type="submit" aria-label="{{ __('Search') }}"><i class="bi bi-search"></i></button>
            </form>
        </div>
        <div class="col-lg-5">
            <div class="row g-3">
                <div class="col-4">@include('partials.stat-card', ['icon' => 'bi-journal-bookmark', 'label' => __('Titles'), 'value' => number_format($stats['titles'])])</div>
                <div class="col-4">@include('partials.stat-card', ['icon' => 'bi-stack', 'label' => __('Copies'), 'value' => number_format($stats['copies']), 'variant' => 'success'])</div>
                <div class="col-4">@include('partials.stat-card', ['icon' => 'bi-people', 'label' => __('Authors'), 'value' => number_format($stats['authors']), 'variant' => 'warning'])</div>
            </div>
        </div>
    </div>
</section>

<section class="mb-4">
    <h2 class="h5 mb-3">{{ __('Browse by category') }}</h2>
    <div class="d-flex flex-wrap gap-2">
        @forelse ($categories as $category)
            <a href="{{ route('catalog.index', ['category' => $category->id]) }}" class="btn btn-outline-secondary btn-sm">
                {{ __($category->name) }} <span class="badge text-bg-secondary">{{ $category->books_count }}</span>
            </a>
        @empty
            <span class="text-body-secondary">{{ __('No categories yet.') }}</span>
        @endforelse
    </div>
</section>

<section>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">{{ __('Recently added') }}</h2>
        <a href="{{ route('catalog.index', ['sort' => 'newest']) }}" class="small">{{ __('View all') }}</a>
    </div>
    <div class="row g-3">
        @forelse ($latest as $book)
            <div class="col-sm-6 col-lg-3">@include('public.catalog._card', ['book' => $book])</div>
        @empty
            <div class="col-12 text-body-secondary">{{ __('The catalog is empty.') }}</div>
        @endforelse
    </div>
</section>
@endsection
