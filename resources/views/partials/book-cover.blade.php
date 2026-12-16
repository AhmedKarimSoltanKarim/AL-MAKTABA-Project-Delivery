<div class="book-cover {{ $class ?? '' }}">
    @if ($book->cover_url)
        <img src="{{ $book->cover_url }}" alt="{{ __('Cover of :title', ['title' => $book->title]) }}" loading="lazy"
             onerror="this.remove()">
    @endif
    <i class="bi bi-book" aria-hidden="true"></i>
</div>
