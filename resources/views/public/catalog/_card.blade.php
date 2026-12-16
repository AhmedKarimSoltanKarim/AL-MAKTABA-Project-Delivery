<div class="card book-card border-0 shadow-sm h-100 overflow-hidden">
    @include('partials.book-cover', ['book' => $book])
    <div class="card-body d-flex flex-column">
        <span class="badge text-bg-secondary align-self-start mb-2">{{ __($book->category->name) }}</span>
        <h3 class="h6 card-title mb-1">
            <a href="{{ route('catalog.show', $book) }}" class="stretched-link text-decoration-none text-body">{{ $book->title }}</a>
        </h3>
        <p class="small text-body-secondary mb-2">{{ $book->author->name }}</p>
        <div class="mt-auto small">
            @if ($book->available_copies > 0)
                <span class="text-success"><i class="bi bi-check-circle"></i> {{ __(':available of :total available', ['available' => $book->available_copies, 'total' => $book->total_copies]) }}</span>
            @else
                <span class="text-danger"><i class="bi bi-x-circle"></i> {{ __('All copies on loan') }}</span>
            @endif
        </div>
    </div>
</div>
