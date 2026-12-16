@extends('layouts.app')

@section('title', __('Catalog'))

@section('content')
<div class="row g-4">
    <aside class="col-lg-3">
        <form method="GET" action="{{ route('catalog.index') }}" class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 mb-3"><i class="bi bi-funnel me-1"></i>{{ __('Search & filter') }}</h2>
                <div class="mb-3">
                    <label for="q" class="form-label small">{{ __('Keyword') }}</label>
                    <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Title, author, ISBN') }}">
                </div>
                <div class="mb-3">
                    <label for="category" class="form-label small">{{ __('Category') }}</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">{{ __('All categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(($filters['category'] ?? null) === $category->id)>{{ __($category->name) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label for="author" class="form-label small">{{ __('Author') }}</label>
                    <select id="author" name="author" class="form-select">
                        <option value="">{{ __('All authors') }}</option>
                        @foreach ($authors as $author)
                            <option value="{{ $author->id }}" @selected(($filters['author'] ?? null) === $author->id)>{{ $author->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label for="sort" class="form-label small">{{ __('Sort by') }}</label>
                    <select id="sort" name="sort" class="form-select">
                        <option value="title" @selected(($filters['sort'] ?? 'title') === 'title')>{{ __('Title (A–Z)') }}</option>
                        <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>{{ __('Recently added') }}</option>
                        <option value="year" @selected(($filters['sort'] ?? '') === 'year')>{{ __('Publication year') }}</option>
                    </select>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" value="1" id="available" name="available" @checked(!empty($filters['available']))>
                    <label class="form-check-label small" for="available">{{ __('Available now only') }}</label>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">{{ __('Apply') }}</button>
                    <a href="{{ route('catalog.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Reset') }}</a>
                </div>
            </div>
        </form>
    </aside>

    <section class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">{{ __('Catalog') }}</h1>
            <span class="text-body-secondary small" data-result-count="{{ $books->total() }}">{{ trans_choice(':count result|:count results', $books->total()) }}</span>
        </div>

        <div class="row g-3">
            @forelse ($books as $book)
                <div class="col-sm-6 col-xl-4">@include('public.catalog._card', ['book' => $book])</div>
            @empty
                <div class="col-12">
                    <div class="alert alert-light border">{{ __('No books match your search.') }}</div>
                </div>
            @endforelse
        </div>

        <div class="mt-4">{{ $books->links('pagination::bootstrap-5') }}</div>
    </section>
</div>
@endsection
