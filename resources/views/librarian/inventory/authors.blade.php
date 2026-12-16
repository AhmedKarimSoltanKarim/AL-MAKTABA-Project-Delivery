@extends('layouts.app')

@section('title', __('Inventory') . ' · ' . __('Authors'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ __('Inventory') }}</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAuthorModal">
        <i class="bi bi-plus-lg me-1"></i>{{ __('Add author') }}
    </button>
</div>

@include('librarian.inventory._tabs')

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable w-100" data-order='[[0,"asc"]]' data-empty="{{ __('No authors yet.') }}">
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Nationality') }}</th>
                        <th class="text-end">{{ __('Books') }}</th>
                        <th class="no-sort text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($authors as $author)
                        <tr>
                            <td><a href="{{ route('catalog.index', ['author' => $author->id]) }}">{{ $author->name }}</a></td>
                            <td>{{ $author->nationality ?? '—' }}</td>
                            <td class="text-end">{{ $author->books_count }}</td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm" aria-label="{{ __('Edit') }}"
                                        data-bs-toggle="modal" data-bs-target="#editAuthorModal"
                                        data-action="{{ route('librarian.inventory.authors.update', $author) }}"
                                        data-payload="{{ json_encode($author->only(['name', 'nationality', 'biography'])) }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('librarian.inventory.authors.destroy', $author) }}" class="d-inline" data-confirm="{{ __('Delete author :name?', ['name' => $author->name]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="{{ __('Delete') }}" @disabled($author->books_count > 0)><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@foreach (['create' => [__('Add author'), route('librarian.inventory.authors.store'), null], 'edit' => [__('Edit author'), '#', 'PUT']] as $key => [$heading, $action, $method])
    <div class="modal fade" id="{{ $key }}AuthorModal" tabindex="-1" aria-labelledby="{{ $key }}AuthorLabel" aria-hidden="true" @if($method) data-edit-modal @endif>
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ $action }}" class="modal-content">
                @csrf
                @if ($method) @method($method) @endif
                <div class="modal-header">
                    <h2 class="modal-title h5" id="{{ $key }}AuthorLabel">{{ $heading }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">{{ __('Name') }}</label>
                        <input type="text" name="name" class="form-control" required maxlength="150">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Nationality') }}</label>
                        <input type="text" name="nationality" class="form-control" maxlength="80">
                    </div>
                    <div>
                        <label class="form-label">{{ __('Biography') }}</label>
                        <textarea name="biography" class="form-control" rows="4" maxlength="5000"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection
