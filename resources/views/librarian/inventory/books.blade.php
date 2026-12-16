@extends('layouts.app')

@section('title', __('Inventory') . ' · ' . __('Books'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ __('Inventory') }}</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createBookModal"
            @disabled($authors->isEmpty() || $categories->isEmpty())>
        <i class="bi bi-plus-lg me-1"></i>{{ __('Add book') }}
    </button>
</div>

@include('librarian.inventory._tabs')

@if ($authors->isEmpty() || $categories->isEmpty())
    <div class="alert alert-info">{{ __('Create at least one author and one category before adding books.') }}</div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable w-100" data-order='[[1,"asc"]]' data-empty="{{ __('No books in inventory.') }}">
                <thead>
                    <tr>
                        <th class="no-sort" style="width: 48px"></th>
                        <th>{{ __('Title') }}</th>
                        <th>{{ __('ISBN') }}</th>
                        <th>{{ __('Author') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th>{{ __('Shelf') }}</th>
                        <th class="text-end">{{ __('Available / Total') }}</th>
                        <th class="no-sort text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($books as $book)
                        <tr>
                            <td>
                                @if ($book->cover_url)
                                    <img src="{{ $book->cover_url }}" alt="" width="36" height="54" class="rounded object-fit-cover" loading="lazy" onerror="this.remove()">
                                @endif
                            </td>
                            <td><a href="{{ route('catalog.show', $book) }}">{{ $book->title }}</a></td>
                            <td><code>{{ $book->isbn }}</code></td>
                            <td>{{ $book->author->name }}</td>
                            <td>{{ __($book->category->name) }}</td>
                            <td>{{ $book->shelf_location ?? '—' }}</td>
                            <td class="text-end" data-order="{{ $book->available_copies }}">
                                <span class="{{ $book->available_copies === 0 ? 'text-danger fw-semibold' : '' }}">{{ $book->available_copies }}</span> / {{ $book->total_copies }}
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm" aria-label="{{ __('Edit') }}"
                                        data-bs-toggle="modal" data-bs-target="#editBookModal"
                                        data-action="{{ route('librarian.inventory.books.update', $book) }}"
                                        data-payload="{{ json_encode($book->only(['title', 'isbn', 'author_id', 'category_id', 'publisher', 'publication_year', 'language', 'shelf_location', 'total_copies', 'cover_url', 'description'])) }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('librarian.inventory.books.destroy', $book) }}" class="d-inline" data-confirm="{{ __('Delete ":title"?', ['title' => $book->title]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="{{ __('Delete') }}"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@foreach (['create' => [__('Add book'), route('librarian.inventory.books.store'), null], 'edit' => [__('Edit book'), '#', 'PUT']] as $key => [$heading, $action, $method])
    <div class="modal fade" id="{{ $key }}BookModal" tabindex="-1" aria-labelledby="{{ $key }}BookLabel" aria-hidden="true" @if($method) data-edit-modal @endif>
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form method="POST" action="{{ $action }}" class="modal-content">
                @csrf
                @if ($method) @method($method) @endif
                <div class="modal-header">
                    <h2 class="modal-title h5" id="{{ $key }}BookLabel">{{ $heading }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">@include('librarian.inventory._book-fields')</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection
