<?php

namespace Database\Factories;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /** @var array<int, array<int, mixed>>|null */
    private static ?array $catalog = null;

    /**
     * Titles and blurbs come from the real seed catalogue so test pages look
     * realistic. ISBNs are generated (979 prefix, valid checksum) because the
     * real ones are reserved for the seeder and must stay unique.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [, $title, , , $publisher, $year, , $description] = fake()->randomElement(self::catalog());
        $copies = fake()->numberBetween(1, 5);
        $isbn = self::isbn13();

        return [
            'category_id' => Category::factory(),
            'author_id' => Author::factory(),
            'isbn' => $isbn,
            'title' => $title,
            'publisher' => $publisher,
            'publication_year' => $year,
            'language' => 'English',
            'shelf_location' => strtoupper(fake()->bothify('??-##')),
            'description' => $description,
            'cover_url' => "https://picsum.photos/seed/{$isbn}/300/450",
            'total_copies' => $copies,
            'available_copies' => $copies,
        ];
    }

    public function copies(int $total, ?int $available = null): static
    {
        return $this->state(fn () => [
            'total_copies' => $total,
            'available_copies' => $available ?? $total,
        ]);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private static function catalog(): array
    {
        return self::$catalog ??= (require database_path('data/catalog.php'))['books'];
    }

    private static function isbn13(): string
    {
        $digits = '979' . fake()->unique()->numerify('#########');

        $sum = 0;
        foreach (str_split($digits) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 1 : 3);
        }

        return $digits . ((10 - $sum % 10) % 10);
    }
}
