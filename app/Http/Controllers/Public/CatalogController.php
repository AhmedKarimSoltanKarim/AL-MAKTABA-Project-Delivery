<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    private const PER_PAGE = 12;

    /**
     * Whitelisted sort key => [column, direction, nullable]. Nullable columns sort
     * their NULLs last on every driver (PostgreSQL puts them first under DESC).
     *
     * @var array<string, array{0: string, 1: string, 2: bool}>
     */
    private const SORTS = [
        'title' => ['title', 'asc', false],
        'newest' => ['created_at', 'desc', false],
        'year' => ['publication_year', 'desc', true],
    ];

    public function home(): View
    {
        return view('public.home', [
            'latest' => Book::with(['author', 'category'])->latest()->limit(8)->get(),
            'categories' => Category::withCount('books')->orderBy('name')->get(),
            'stats' => [
                'titles' => Book::count(),
                'copies' => (int) Book::sum('total_copies'),
                'authors' => Author::count(),
            ],
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'uuid'],
            'author' => ['nullable', 'uuid'],
            'available' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:' . implode(',', array_keys(self::SORTS))],
        ]);

        [$column, $direction, $nullable] = self::SORTS[$filters['sort'] ?? 'title'];

        $books = Book::query()
            ->with(['author', 'category'])
            ->search($filters['q'] ?? null)
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['author'] ?? null, fn ($q, $id) => $q->where('author_id', $id))
            ->when($request->boolean('available'), fn ($q) => $q->available())
            // $column comes from the SORTS whitelist, never from the request.
            ->when($nullable, fn ($q) => $q->orderByRaw("{$column} IS NULL"))
            ->orderBy($column, $direction)
            // Unique tie-breaker: equal titles/years keep one order across pages.
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('public.catalog.index', [
            'books' => $books,
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'authors' => Author::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Book $book): View
    {
        $book->load(['author', 'category'])->loadCount('pendingReservations');

        $userReservation = auth()->user()
            ? $book->pendingReservations()->where('user_id', auth()->id())->first()
            : null;

        return view('public.catalog.show', [
            'book' => $book,
            'userReservation' => $userReservation,
            'related' => Book::where('category_id', $book->category_id)
                ->whereKeyNot($book->id)
                ->with('author')
                ->limit(4)
                ->get(),
        ]);
    }
}
