<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Concerns\InteractsWithCirculation;
use Tests\TestCase;

/**
 * TC-07 — Category slugs and ISBN validation through the inventory screens.
 */
#[Group('TC-07')]
class Tc07CatalogValidationTest extends TestCase
{
    use InteractsWithCirculation;
    use RefreshDatabase;

    #[TestDox('TC-07.13 Categories whose names slug the same get a numbered suffix')]
    public function test_tc_07_colliding_category_slugs_get_suffixes(): void
    {
        $librarian = $this->librarian();

        foreach (['C++', 'C#', '!!!'] as $name) {
            $this->actingAs($librarian)->post(route('librarian.inventory.categories.store'), ['name' => $name])
                ->assertSessionHas('success');
        }

        $this->assertSame('c', Category::where('name', 'C++')->value('slug'));
        $this->assertSame('c-2', Category::where('name', 'C#')->value('slug'));
        $this->assertSame('category', Category::where('name', '!!!')->value('slug'));
    }

    #[TestDox('TC-07.14 A category keeps its slug on update, and long names fit the column')]
    public function test_tc_07_category_slug_is_stable_and_bounded(): void
    {
        $librarian = $this->librarian();
        Category::create(['name' => 'C++']);
        $sharp = Category::create(['name' => 'C#']);

        $this->actingAs($librarian)
            ->put(route('librarian.inventory.categories.update', $sharp), ['name' => 'C#', 'description' => 'Microsoft stack'])
            ->assertSessionHas('success');
        $this->assertSame('c-2', $sharp->refresh()->slug);

        $this->actingAs($librarian)
            ->put(route('librarian.inventory.categories.update', $sharp), ['name' => 'C'])
            ->assertSessionHas('success');
        $this->assertSame('c-2', $sharp->refresh()->slug);

        $long = Category::create(['name' => mb_substr(str_repeat('الأدب ', 24), 0, 120)]);
        $this->assertLessThanOrEqual(140, strlen($long->slug));
    }

    #[TestDox('TC-07.15 Books with an invalid ISBN are rejected; valid ones are stored normalised')]
    public function test_tc_07_book_isbn_is_validated(): void
    {
        $librarian = $this->librarian();
        $payload = [
            'title' => 'Diwan',
            'category_id' => Category::factory()->create()->id,
            'author_id' => Author::factory()->create()->id,
            'language' => 'Arabic',
            'total_copies' => 1,
        ];

        foreach (['978000000000X', '9780306406158'] as $isbn) {
            $this->actingAs($librarian)->post(route('librarian.inventory.books.store'), [...$payload, 'isbn' => $isbn])
                ->assertSessionHasErrors('isbn');
        }

        $this->actingAs($librarian)->post(route('librarian.inventory.books.store'), [...$payload, 'isbn' => '978-0-306-40615-7'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Book::where('isbn', '9780306406157')->exists());
    }
}
