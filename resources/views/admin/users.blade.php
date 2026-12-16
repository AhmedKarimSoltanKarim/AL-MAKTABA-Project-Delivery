@extends('layouts.app')

@section('title', __('Users & Roles'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0"><i class="bi bi-people me-2"></i>{{ __('Users & Roles') }}</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
        <i class="bi bi-person-plus me-1"></i>{{ __('Add user') }}
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable w-100" data-page-length="25" data-order='[[0,"asc"]]' data-empty="{{ __('No users.') }}">
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Role') }}</th>
                        <th>{{ __('Membership #') }}</th>
                        <th class="text-end">{{ __('Active loans') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Joined') }}</th>
                        <th class="no-sort text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td dir="ltr">{{ $user->email }}</td>
                            <td><span class="badge text-bg-{{ $user->role_type->isStaff() ? 'dark' : 'info' }}">{{ $user->role_type->label() }}</span></td>
                            <td>{{ $user->membership_number ?? '—' }}</td>
                            <td class="text-end">{{ $user->active_loans_count }}</td>
                            <td>
                                @if ($user->is_active)
                                    <span class="badge text-bg-success">{{ __('Active') }}</span>
                                @else
                                    <span class="badge text-bg-secondary">{{ __('Inactive') }}</span>
                                @endif
                            </td>
                            <td data-order="{{ $user->created_at->timestamp }}">{{ $user->created_at->translatedFormat('d M Y') }}</td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm" aria-label="{{ __('Edit') }}"
                                        data-bs-toggle="modal" data-bs-target="#editUserModal"
                                        data-action="{{ route('admin.users.update', $user) }}"
                                        data-payload="{{ json_encode([
                                            'name' => $user->name,
                                            'email' => $user->email,
                                            'phone' => $user->phone,
                                            'address' => $user->address,
                                            'role_type' => $user->role_type->value,
                                            'is_active' => $user->is_active,
                                            'password' => '',
                                        ]) }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                @unless ($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="d-inline" data-confirm="{{ __('Remove :email? Users with loan history are deactivated instead.', ['email' => $user->email]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="{{ __('Delete') }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@foreach (['create' => [__('Add user'), route('admin.users.store'), null], 'edit' => [__('Edit user'), '#', 'PUT']] as $key => [$heading, $action, $method])
    <div class="modal fade" id="{{ $key }}UserModal" tabindex="-1" aria-labelledby="{{ $key }}UserLabel" aria-hidden="true" @if($method) data-edit-modal @endif>
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form method="POST" action="{{ $action }}" class="modal-content" autocomplete="off">
                @csrf
                @if ($method) @method($method) @endif
                <div class="modal-header">
                    <h2 class="modal-title h5" id="{{ $key }}UserLabel">{{ $heading }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Full name') }}</label>
                            <input type="text" name="name" class="form-control" required maxlength="150">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Email') }}</label>
                            <input type="email" name="email" class="form-control" dir="ltr" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Phone') }}</label>
                            <input type="tel" name="phone" class="form-control" dir="ltr" maxlength="32">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Role') }}</label>
                            <select name="role_type" class="form-select" required>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->value }}" @selected($role === \App\Enums\RoleType::Member)>{{ $role->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Address') }}</label>
                            <input type="text" name="address" class="form-control" maxlength="255">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Password') }}</label>
                            <input type="password" name="password" class="form-control" autocomplete="new-password" @if(! $method) required @endif>
                            @if ($method)
                                <div class="form-text">{{ __('Leave blank to keep the current password.') }}</div>
                            @endif
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="{{ $key }}-is-active" checked>
                                <label class="form-check-label" for="{{ $key }}-is-active">{{ __('Account active') }}</label>
                            </div>
                        </div>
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
