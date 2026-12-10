<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            User::factory()->admin()->create([
                'name' => 'Ahmed Karim',
                'email' => 'admin@almaktaba.test',
            ]);

            User::factory()->librarian()->create([
                'name' => 'Layla Haddad',
                'email' => 'librarian@almaktaba.test',
            ]);

            User::factory()->member()->create([
                'name' => 'Omar Farouk',
                'email' => 'member@almaktaba.test',
                'membership_number' => 'MBR-00-000001',
            ]);

            User::factory()->member()->count(12)->create();

            $this->seedCatalog();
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

}
