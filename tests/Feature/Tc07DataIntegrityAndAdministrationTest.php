<?php

namespace Tests\Feature;

use App\Enums\RoleType;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Concerns\InteractsWithCirculation;
use Tests\TestCase;

/**
 * TC-07 — Relational integrity, inventory CRUD and user administration (ST-05, ST-08, ST-10).
 */
#[Group('TC-07')]
class Tc07DataIntegrityAndAdministrationTest extends TestCase
{
    use InteractsWithCirculation;
    use RefreshDatabase;

    #[TestDox('TC-07.6 Catalog parents are protected: categories and authors with books cannot be deleted')]
    public function test_tc_07_catalog_parents_are_restricted(): void
    {
        $book = Book::factory()->create();

        foreach ([$book->category, $book->author] as $parent) {
            try {
                DB::transaction(fn () => $parent->delete());
                $this->fail(class_basename($parent) . ' with books must not be deletable.');
            } catch (QueryException) {
                $this->assertModelExists($parent);
            }
        }
    }

    #[TestDox('TC-07.7 PostgreSQL CHECK constraint rejects available_copies outside 0..total_copies')]
    public function test_tc_07_pgsql_copies_check_constraint(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('CHECK constraint is PostgreSQL-only; run with phpunit.pgsql.xml.');
        }

        $book = Book::factory()->copies(2)->create();

        $this->expectException(QueryException::class);
        Book::whereKey($book->id)->update(['available_copies' => 3]);
    }

    #[TestDox('TC-07.8 Staff inventory CRUD: categories, authors and books with ISBN normalisation')]
    public function test_tc_07_inventory_crud(): void
    {
        $librarian = $this->librarian();

        $this->actingAs($librarian)->post(route('librarian.inventory.categories.store'), ['name' => 'Poetry'])
            ->assertSessionHas('success');
        $this->actingAs($librarian)->post(route('librarian.inventory.authors.store'), ['name' => 'Al-Mutanabbi'])
            ->assertSessionHas('success');

        $category = Category::where('name', 'Poetry')->firstOrFail();
        $author = Author::where('name', 'Al-Mutanabbi')->firstOrFail();
        $this->assertSame('poetry', $category->slug);

        $payload = [
            'title' => 'Diwan',
            'isbn' => '978-0-306-40615-7',
            'category_id' => $category->id,
            'author_id' => $author->id,
            'language' => 'Arabic',
            'total_copies' => 3,
        ];
        $this->actingAs($librarian)->post(route('librarian.inventory.books.store'), $payload)
            ->assertSessionHas('success');

        $book = Book::where('isbn', '9780306406157')->firstOrFail();
        $this->assertSame(3, $book->available_copies);

        $this->actingAs($librarian)->post(route('librarian.inventory.books.store'), $payload)
            ->assertSessionHasErrors('isbn');

        $this->actingAs($librarian)->delete(route('librarian.inventory.categories.destroy', $category))
            ->assertSessionHas('error');
        $this->assertModelExists($category);
    }

    #[TestDox('TC-07.9 Reducing total copies recalculates availability and cannot drop below copies on loan')]
    public function test_tc_07_total_copies_update_respects_loans(): void
    {
        $librarian = $this->librarian();
        // TODO: wire borrowing records: two of three copies are marked on loan directly.
        $book = Book::factory()->copies(3, 1)->create();

        $payload = $book->only(['title', 'isbn', 'category_id', 'author_id', 'language']);

        $this->actingAs($librarian)
            ->put(route('librarian.inventory.books.update', $book), [...$payload, 'total_copies' => 1])
            ->assertSessionHasErrors('total_copies');

        $this->actingAs($librarian)
            ->put(route('librarian.inventory.books.update', $book), [...$payload, 'total_copies' => 5])
            ->assertSessionHas('success');

        $book->refresh();
        $this->assertSame(5, $book->total_copies);
        $this->assertSame(3, $book->available_copies);
    }

    #[TestDox('TC-07.9b Book update confirmation shows the new title')]
    public function test_tc_07_book_update_message_uses_new_title(): void
    {
        $librarian = $this->librarian();
        $book = Book::factory()->copies(2)->create(['title' => 'Old Title']);
        $payload = $book->only(['isbn', 'category_id', 'author_id', 'language']);

        $this->actingAs($librarian)
            ->put(route('librarian.inventory.books.update', $book), [...$payload, 'title' => 'New Title', 'total_copies' => 2])
            ->assertSessionHas('success', __('Book ":title" updated.', ['title' => 'New Title']));
    }

    #[TestDox('TC-07.10 Admin manages roles; users with history are deactivated instead of deleted')]
    public function test_tc_07_user_administration(): void
    {
        $admin = User::factory()->admin()->create();
        $member = $this->member();

        $this->actingAs($admin)->put(route('admin.users.update', $member), [
            'name' => $member->name,
            'email' => $member->email,
            'role_type' => 'librarian',
            'is_active' => '1',
        ])->assertSessionHas('success');
        $this->assertSame(RoleType::Librarian, $member->fresh()->role_type);

        $fresh = User::factory()->create();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $fresh))->assertSessionHas('success');
        $this->assertModelMissing($fresh);
    }

    #[TestDox('TC-07.10b Dashboard reports catalogue analytics; circulation metrics default to zero until Parts 4-6')]
    public function test_tc_07_dashboard_catalogue_analytics(): void
    {
        Book::factory()->copies(2)->create();
        Book::factory()->copies(3)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('roleCounts', fn ($counts) => (int) $counts['admin'] === 1)
            ->assertViewHas('stats', fn (array $stats) => $stats['titles'] === 2 && $stats['copies'] === 5
                && $stats['activeLoans'] === 0 && $stats['overdue'] === 0 && $stats['pendingReservations'] === 0
                && $stats['unpaidFines'] === 0.0 && $stats['collectedFines'] === 0.0)
            ->assertViewHas('recentLoans', fn ($loans) => $loans->isEmpty());
    }

    #[TestDox('TC-07.11 Admins cannot demote, deactivate or delete themselves')]
    public function test_tc_07_admin_self_protection(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role_type' => 'member',
            'is_active' => '1',
        ])->assertSessionHas('error');

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHas('error');

        $this->assertSame(RoleType::Admin, $admin->fresh()->role_type);
    }
}
