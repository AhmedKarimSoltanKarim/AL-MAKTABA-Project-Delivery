<ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link @if(request()->routeIs('librarian.inventory.books')) active @endif" href="{{ route('librarian.inventory.books') }}">{{ __('Books') }}</a></li>
    <li class="nav-item"><a class="nav-link @if(request()->routeIs('librarian.inventory.authors')) active @endif" href="{{ route('librarian.inventory.authors') }}">{{ __('Authors') }}</a></li>
    <li class="nav-item"><a class="nav-link @if(request()->routeIs('librarian.inventory.categories')) active @endif" href="{{ route('librarian.inventory.categories') }}">{{ __('Categories') }}</a></li>
</ul>
