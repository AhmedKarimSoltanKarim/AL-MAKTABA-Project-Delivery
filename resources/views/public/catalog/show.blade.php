@extends('layouts.app')

@section('title', $book->title)

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('catalog.index') }}">{{ __('Catalog') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('catalog.index', ['category' => $book->category_id]) }}">{{ __($book->category->name) }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $book->title }}</li>
    </ol>
</nav>

<div class="card border-0 shadow-sm mb-4 overflow-hidden">
    <div class="row g-0">
        <div class="col-md-4 col-lg-3">
            @include('partials.book-cover', ['book' => $book, 'class' => 'book-cover-lg'])
        </div>
        <div class="col-md-8 col-lg-9">
            <div class="card-body p-4">
                <h1 class="h3">{{ $book->title }}</h1>
                <p class="text-body-secondary mb-3">
                    {{ __('by') }} <a href="{{ route('catalog.index', ['author' => $book->author_id]) }}">{{ $book->author->name }}</a>
                </p>

                <dl class="row small mb-3">
                    <dt class="col-sm-3">{{ __('ISBN') }}</dt><dd class="col-sm-9"><code>{{ $book->isbn }}</code></dd>
                    <dt class="col-sm-3">{{ __('Publisher') }}</dt><dd class="col-sm-9">{{ $book->publisher ?? '—' }}</dd>
                    <dt class="col-sm-3">{{ __('Year') }}</dt><dd class="col-sm-9">{{ $book->publication_year ?? '—' }}</dd>
                    <dt class="col-sm-3">{{ __('Language') }}</dt><dd class="col-sm-9">{{ __($book->language) }}</dd>
                    <dt class="col-sm-3">{{ __('Shelf') }}</dt><dd class="col-sm-9">{{ $book->shelf_location ?? '—' }}</dd>
                    <dt class="col-sm-3">{{ __('Availability') }}</dt>
                    <dd class="col-sm-9">
                        @if ($book->available_copies > 0)
                            <span class="text-success fw-semibold">{{ __(':available of :total on shelf', ['available' => $book->available_copies, 'total' => $book->total_copies]) }}</span>
                        @else
                            <span class="text-danger fw-semibold">{{ __('All :total copies on loan', ['total' => $book->total_copies]) }}</span>
                        @endif
                        @if ($book->pending_reservations_count > 0)
                            <span class="text-body-secondary">&middot; {{ __(':count in reservation queue', ['count' => $book->pending_reservations_count]) }}</span>
                        @endif
                    </dd>
                </dl>

                @if ($book->description)
                    <p>{{ $book->description }}</p>
                @endif

                @auth
                    @if (auth()->user()->isMember())
                        @if ($userReservation)
                            <form method="POST" action="{{ route('member.reservations.cancel', $userReservation) }}" data-confirm="{{ __('Cancel this reservation?') }}">
                                @csrf
                                @method('DELETE')
                                <span class="badge text-bg-primary me-2">{{ __('Reserved :time', ['time' => $userReservation->reserved_at->diffForHumans()]) }}</span>
                                <button type="submit" class="btn btn-outline-danger btn-sm">{{ __('Cancel reservation') }}</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('member.reserve', $book) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary"><i class="bi bi-bookmark-plus me-1"></i>{{ __('Reserve this title') }}</button>
                            </form>
                        @endif
                    @endif
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-primary">{{ __('Sign in to reserve') }}</a>
                @endauth
            </div>
        </div>
    </div>
</div>

@if ($related->isNotEmpty())
    <h2 class="h5 mb-3">{{ __('More in :category', ['category' => __($book->category->name)]) }}</h2>
    <div class="row g-3">
        @foreach ($related as $item)
            @php($item->setRelation('category', $book->category))
            <div class="col-sm-6 col-lg-3">@include('public.catalog._card', ['book' => $item])</div>
        @endforeach
    </div>
@endif
@endsection
