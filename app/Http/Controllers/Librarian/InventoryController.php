<?php

namespace App\Http\Controllers\Librarian;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuthorRequest;
use App\Http\Requests\BookRequest;
use App\Http\Requests\CategoryRequest;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    // Books

    public function books(): View
    {
        return view('librarian.inventory.books', [
            'books' => Book::with(['author', 'category'])->orderBy('title')->get(),
            'authors' => Author::orderBy('name')->get(['id', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeBook(BookRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $book = new Book($data);
        $book->available_copies = $data['total_copies'];
        $book->save();

        return back()->with('success', __('Book ":title" added.', ['title' => $book->title]));
    }

    public function updateBook(BookRequest $request, Book $book): RedirectResponse
    {
        $updated = DB::transaction(function () use ($request, $book): Book {
            /** @var Book $locked */
            $locked = Book::query()->whereKey($book->id)->lockForUpdate()->firstOrFail();
            $data = $request->validated();

            // BookRequest checked this against the unlocked route model; a checkout
            // may have committed since, so re-check against the locked row.
            $onLoan = $locked->total_copies - $locked->available_copies;
            if ((int) $data['total_copies'] < $onLoan) {
                throw ValidationException::withMessages([
                    'total_copies' => __(
                        'Total copies cannot be lower than the :count copies currently on loan.',
                        ['count' => $onLoan],
                    ),
                ]);
            }

            $locked->fill($data);
            $locked->available_copies = (int) $data['total_copies'] - $onLoan;
            $locked->save();

            return $locked;
        });

        return back()->with('success', __('Book ":title" updated.', ['title' => $updated->title]));
    }

    public function destroyBook(Book $book): RedirectResponse
    {
        if ($book->borrowRecords()->exists()) {
            return back()->with('error', __('Books with circulation history cannot be deleted.'));
        }

        try {
            // A checkout can still land after the check above; the RESTRICT foreign key
            // rejects the delete, so report it the same way instead of failing the request.
            DB::transaction(fn () => $book->delete());
        } catch (QueryException $e) {
            if (! str_starts_with((string) $e->getCode(), '23')) {
                throw $e;
            }

            return back()->with('error', __('Books with circulation history cannot be deleted.'));
        }

        return back()->with('success', __('Book deleted.'));
    }

    // Authors

    public function authors(): View
    {
        return view('librarian.inventory.authors', [
            'authors' => Author::withCount('books')->orderBy('name')->get(),
        ]);
    }

    public function storeAuthor(AuthorRequest $request): RedirectResponse
    {
        Author::create($request->validated());

        return back()->with('success', __('Author added.'));
    }

    public function updateAuthor(AuthorRequest $request, Author $author): RedirectResponse
    {
        $author->update($request->validated());

        return back()->with('success', __('Author updated.'));
    }

    public function destroyAuthor(Author $author): RedirectResponse
    {
        if ($author->books()->exists()) {
            return back()->with('error', __('Authors with catalogued books cannot be deleted.'));
        }

        $author->delete();

        return back()->with('success', __('Author deleted.'));
    }

    // Categories

    public function categories(): View
    {
        return view('librarian.inventory.categories', [
            'categories' => Category::withCount('books')->orderBy('name')->get(),
        ]);
    }

    public function storeCategory(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return back()->with('success', __('Category added.'));
    }

    public function updateCategory(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return back()->with('success', __('Category updated.'));
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->books()->exists()) {
            return back()->with('error', __('Categories containing books cannot be deleted.'));
        }

        $category->delete();

        return back()->with('success', __('Category deleted.'));
    }
}
