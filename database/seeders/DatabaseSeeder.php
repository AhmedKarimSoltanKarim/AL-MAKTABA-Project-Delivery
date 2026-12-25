<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Services\CirculationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(CirculationService $circulation): void
    {
        DB::transaction(function () use ($circulation): void {
            $admin = User::factory()->admin()->create([
                'name' => 'Ahmed Karim',
                'email' => 'admin@almaktaba.test',
            ]);

            $librarian = User::factory()->librarian()->create([
                'name' => 'Layla Haddad',
                'email' => 'librarian@almaktaba.test',
            ]);

            $member = User::factory()->member()->create([
                'name' => 'Omar Farouk',
                'email' => 'member@almaktaba.test',
                'membership_number' => 'MBR-00-000001',
            ]);

            $others = User::factory()->member()->count(12)->create();

            $books = $this->seedCatalog();

            $this->seedCirculation($circulation, $librarian, $member, $others->first(), $books);
        });
    }

    /**
     * @return array<string, Book> keyed by ISBN
     */
    private function seedCatalog(): array
    {
        $catalog = require database_path('data/catalog.php');

        $categories = [];
        foreach ($catalog['categories'] as $name => $meta) {
            $categories[$name] = Category::create(['name' => $name, 'description' => $meta['description']]);
        }

        $authors = [];
        foreach ($catalog['authors'] as $name => $nationality) {
            $authors[$name] = Author::create(['name' => $name, 'nationality' => $nationality]);
        }

        $books = [];
        $shelf = [];
        foreach ($catalog['books'] as [$isbn, $title, $author, $category, $publisher, $year, $copies, $description]) {
            $code = $catalog['categories'][$category]['code'];
            $shelf[$code] = ($shelf[$code] ?? 0) + 1;

            $book = new Book([
                'isbn' => $isbn,
                'title' => $title,
                'author_id' => $authors[$author]->id,
                'category_id' => $categories[$category]->id,
                'publisher' => $publisher,
                'publication_year' => $year,
                'language' => 'English',
                'shelf_location' => sprintf('%s-%02d', $code, $shelf[$code]),
                'description' => $description,
                'cover_url' => "https://covers.openlibrary.org/b/isbn/{$isbn}-L.jpg?default=false",
                'total_copies' => $copies,
            ]);
            $book->available_copies = $copies;
            $book->save();

            $books[$isbn] = $book;
        }

        return $books;
    }

    /**
     * A little history so dashboards are not empty: two overdue loans,
     * one late return with a fine, and a pending reservation.
     *
     * @param  array<string, Book>  $books
     */
    private function seedCirculation(
        CirculationService $circulation,
        User $librarian,
        User $member,
        User $other,
        array $books,
    ): void {
        Carbon::setTestNow(now()->subDays(25));

        try {
            $circulation->checkout($member, $books['9780132350884'], $librarian);
            $late = $circulation->checkout($member, $books['9780385264662'], $librarian);
            $circulation->checkout($other, $books['9780062316097'], $librarian);

            Carbon::setTestNow(now()->addDays(20));
            $circulation->returnBook($late, $librarian);
        } finally {
            Carbon::setTestNow();
        }

        $circulation->checkout($other, $books['9781449373320'], $librarian);
        $circulation->reserve($member, $books['9780394404288']);
        $circulation->markOverdueLoans();
    }
}
