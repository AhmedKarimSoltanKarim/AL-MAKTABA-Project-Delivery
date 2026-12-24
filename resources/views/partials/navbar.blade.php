@php($user = auth()->user())
<nav class="navbar navbar-expand-lg bg-dark border-bottom border-body" data-bs-theme="dark">
    <div class="container">
        <a class="navbar-brand brand-mark" href="{{ route('home') }}">
            <i class="bi bi-book-half me-1"></i> {{ __('AL-MAKTABA') }}
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse portal-nav" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('catalog.*')) active @endif" href="{{ route('catalog.index') }}">{{ __('Catalog') }}</a>
                </li>

                @if ($user?->isMember())
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('member.dashboard')) active @endif" href="{{ route('member.dashboard') }}">{{ __('My Library') }}</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('member.loans')) active @endif" href="{{ route('member.loans') }}">{{ __('Loans') }}</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('member.reservations')) active @endif" href="{{ route('member.reservations') }}">{{ __('Reservations') }}</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('member.fines')) active @endif" href="{{ route('member.fines') }}">{{ __('Fines') }}</a></li>
                @endif

                @if ($user?->isStaff())
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('librarian.dashboard')) active @endif" href="{{ route('librarian.dashboard') }}">{{ __('Circulation Desk') }}</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('librarian.history')) active @endif" href="{{ route('librarian.history') }}">{{ __('History') }}</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle @if(request()->routeIs('librarian.inventory.*')) active @endif" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">{{ __('Inventory') }}</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('librarian.inventory.books') }}">{{ __('Books') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('librarian.inventory.authors') }}">{{ __('Authors') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('librarian.inventory.categories') }}">{{ __('Categories') }}</a></li>
                        </ul>
                    </li>
                @endif

                @if ($user?->isAdmin())
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle @if(request()->routeIs('admin.*')) active @endif" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">{{ __('Administration') }}</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">{{ __('Overview') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.users') }}">{{ __('Users & Roles') }}</a></li>
                        </ul>
                    </li>
                @endif
            </ul>

            <ul class="navbar-nav align-items-lg-center gap-lg-1">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Language') }}">
                        <i class="bi bi-translate me-1"></i>{{ config('app.locales.' . app()->getLocale() . '.name') }}
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        @foreach (config('app.locales') as $code => $meta)
                            <li>
                                <a class="dropdown-item @if(app()->getLocale() === $code) active @endif" href="{{ route('locale.switch', $code) }}" lang="{{ $code }}">{{ $meta['name'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </li>
                <li class="nav-item">
                    <button type="button" class="btn btn-link nav-link" data-theme-toggle title="{{ __('Toggle dark mode') }}" aria-label="{{ __('Toggle dark mode') }}">
                        <i class="bi bi-moon-stars theme-icon-light"></i><i class="bi bi-sun theme-icon-dark"></i>
                    </button>
                </li>

                @auth
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i>{{ $user->name }}
                            <span class="badge text-bg-secondary ms-1">{{ $user->role_type->label() }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @if ($user->membership_number)
                                <li><span class="dropdown-item-text small text-body-secondary">{{ $user->membership_number }}</span></li>
                                <li><hr class="dropdown-divider"></li>
                            @endif
                            @if ($user->isMember())
                                <li><a class="dropdown-item" href="{{ route('member.profile') }}"><i class="bi bi-person-gear me-1"></i>{{ __('My profile') }}</a></li>
                            @endif
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-1"></i>{{ __('Sign out') }}</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">{{ __('Sign in') }}</a></li>
                    <li class="nav-item"><a class="btn btn-primary btn-sm ms-lg-2 mt-1 mt-lg-0" href="{{ route('register') }}">{{ __('Become a member') }}</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>
