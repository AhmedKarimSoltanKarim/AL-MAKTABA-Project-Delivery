@extends('layouts.app')

@section('title', __('Inventory') . ' · ' . __('Categories'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ __('Inventory') }}</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
        <i class="bi bi-plus-lg me-1"></i>{{ __('Add category') }}
    </button>
</div>

@include('librarian.inventory._tabs')

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable w-100" data-order='[[0,"asc"]]' data-empty="{{ __('No categories yet.') }}">
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Slug') }}</th>
                        <th>{{ __('Description') }}</th>
                        <th class="text-end">{{ __('Books') }}</th>
                        <th class="no-sort text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td><a href="{{ route('catalog.index', ['category' => $category->id]) }}">{{ __($category->name) }}</a></td>
                            <td><code>{{ $category->slug }}</code></td>
                            <td class="text-body-secondary small">{{ \Illuminate\Support\Str::limit($category->description, 80) }}</td>
                            <td class="text-end">{{ $category->books_count }}</td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm" aria-label="{{ __('Edit') }}"
                                        data-bs-toggle="modal" data-bs-target="#editCategoryModal"
                                        data-action="{{ route('librarian.inventory.categories.update', $category) }}"
                                        data-payload="{{ json_encode($category->only(['name', 'description'])) }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('librarian.inventory.categories.destroy', $category) }}" class="d-inline" data-confirm="{{ __('Delete category :name?', ['name' => __($category->name)]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="{{ __('Delete') }}" @disabled($category->books_count > 0)><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@foreach (['create' => [__('Add category'), route('librarian.inventory.categories.store'), null], 'edit' => [__('Edit category'), '#', 'PUT']] as $key => [$heading, $action, $method])
    <div class="modal fade" id="{{ $key }}CategoryModal" tabindex="-1" aria-labelledby="{{ $key }}CategoryLabel" aria-hidden="true" @if($method) data-edit-modal @endif>
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ $action }}" class="modal-content">
                @csrf
                @if ($method) @method($method) @endif
                <div class="modal-header">
                    <h2 class="modal-title h5" id="{{ $key }}CategoryLabel">{{ $heading }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">{{ __('Name') }}</label>
                        <input type="text" name="name" class="form-control" required maxlength="120">
                    </div>
                    <div>
                        <label class="form-label">{{ __('Description') }}</label>
                        <textarea name="description" class="form-control" rows="3" maxlength="2000"></textarea>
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
