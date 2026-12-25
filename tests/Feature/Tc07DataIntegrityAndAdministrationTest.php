<?php

namespace Tests\Feature;

use App\Enums\FineStatus;
use App\Enums\RoleType;
use App\Http\Requests\BookRequest;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Fine;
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

    #[TestDox('TC-07.1 fines.borrow_record_id is unique: a loan can carry at most one fine')]
    public function test_tc_07_fine_is_unique_per_borrow_record(): void
    {
        $record = $this->issue($this->member(), Book::factory()->create());
        $attributes = ['borrow_record_id' => $record->id, 'days_overdue' => 1, 'amount' => 0.5, 'status' => FineStatus::Unpaid];
        Fine::create($attributes);

        $this->expectException(QueryException::class);
        Fine::create($attributes);
    }

    #[TestDox('TC-07.2 Deleting a user cascades to their reservations')]
    public function test_tc_07_reservations_cascade_on_user_delete(): void
    {
        $member = $this->member();
        $this->circulation()->reserve($member, Book::factory()->create());

        $member->delete();

        $this->assertDatabaseCount('reservations', 0);
    }

    #[TestDox('TC-07.3 Deleting a book cascades to its reservations')]
    public function test_tc_07_reservations_cascade_on_book_delete(): void
    {
        $book = Book::factory()->create();
        $this->circulation()->reserve($this->member(), $book);

        $book->delete();

        $this->assertDatabaseCount('reservations', 0);
    }

    #[TestDox('TC-07.4 Circulation history is protected: borrowers and books with loans cannot be deleted')]
    public function test_tc_07_history_blocks_hard_delete(): void
    {
        $member = $this->member();
        $book = Book::factory()->create();
        $this->issue($member, $book);

        foreach ([$member, $book] as $model) {
            try {
                DB::transaction(fn () => $model->delete());
                $this->fail(class_basename($model) . ' with circulation history must not be deletable.');
            } catch (QueryException) {
                $this->assertModelExists($model);
            }
        }
    }

    #[TestDox('TC-07.4a A checkout landing between the history check and a book delete is reported, not a server error')]
    public function test_tc_07_concurrent_checkout_during_book_delete_is_rejected(): void
    {
        $librarian = $this->librarian();
        $book = Book::factory()->create();

        $injected = false;
        DB::listen(function ($query) use (&$injected, $book, $librarian): void {
            if (! $injected && str_contains($query->sql, 'exists') && str_contains($query->sql, 'borrow_records')) {
                $injected = true;
                $this->issue($this->member(), $book, $librarian);
            }
        });

        $this->actingAs($librarian)
            ->delete(route('librarian.inventory.books.destroy', $book))
            ->assertSessionHas('error', __('Books with circulation history cannot be deleted.'));

        $this->assertTrue($injected, 'The concurrent checkout was not injected.');
        $this->assertModelExists($book);
        $this->assertSame(1, $book->borrowRecords()->count());
    }

    #[TestDox('TC-07.5 Staff referenced by audit columns cannot be hard-deleted')]
    public function test_tc_07_audit_staff_blocks_hard_delete(): void
    {
        $librarian = $this->librarian();
        $this->issue($this->member(), Book::factory()->create(), $librarian);

        $this->expectException(QueryException::class);
        $librarian->delete();
    }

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

    #[TestDox('TC-07.6a A book catalogued between the check and an author or category delete is reported, not a server error')]
    public function test_tc_07_concurrent_book_during_parent_delete_is_rejected(): void
    {
        $librarian = $this->librarian();
        $cases = [
            ['librarian.inventory.authors.destroy', Author::factory()->create(), 'author_id', __('Authors with catalogued books cannot be deleted.')],
            ['librarian.inventory.categories.destroy', Category::factory()->create(), 'category_id', __('Categories containing books cannot be deleted.')],
        ];

        // [column, id] of the parent the next books exists() check should race with.
        $target = null;
        DB::listen(function ($query) use (&$target): void {
            if ($target !== null && str_contains($query->sql, 'exists') && str_contains($query->sql, 'books')) {
                [$column, $id] = $target;
                $target = null;
                Book::factory()->create([$column => $id]);
            }
        });

        foreach ($cases as [$route, $parent, $column, $error]) {
            $target = [$column, $parent->id];

            $this->actingAs($librarian)
                ->delete(route($route, $parent))
                ->assertSessionHas('error', $error);

            $this->assertNull($target, 'The concurrent book was not injected.');
            $this->assertModelExists($parent);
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
        $book = Book::factory()->copies(3)->create();
        $this->issue($this->member(), $book, $librarian);
        $this->issue($this->member(), $book, $librarian);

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

    #[TestDox('TC-07.9a A checkout committed between validation and the row lock still blocks dropping total copies below loans')]
    public function test_tc_07_total_copies_recheck_under_lock_catches_concurrent_checkout(): void
    {
        $librarian = $this->librarian();
        $book = Book::factory()->copies(3)->create();
        $this->issue($this->member(), $book, $librarian); // 1 on loan, 2 available

        // Runs after BookRequest has validated against the unlocked route model
        // (1 on loan, so total_copies=1 passes) and before the controller takes
        // its lock: simulates a second librarian's checkout landing in that gap.
        $this->app->afterResolving(BookRequest::class, function () use ($book, $librarian): void {
            $this->issue($this->member(), $book->fresh(), $librarian);
        });

        $payload = $book->only(['title', 'isbn', 'category_id', 'author_id', 'language']);

        $this->actingAs($librarian)
            ->put(route('librarian.inventory.books.update', $book), [...$payload, 'total_copies' => 1])
            ->assertSessionHasErrors('total_copies')
            ->assertSessionMissing('success');

        $book->refresh();
        $this->assertSame(2, $book->borrowRecords()->count(), 'The concurrent checkout should have committed.');
        $this->assertSame(3, $book->total_copies);
        $this->assertSame(1, $book->available_copies);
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

        $staff = $member->fresh();
        $this->issue($this->member(), Book::factory()->create(), $staff);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $staff))->assertSessionHas('success');
        $this->assertModelExists($staff);
        $this->assertFalse($staff->fresh()->is_active);

        $fresh = User::factory()->create();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $fresh))->assertSessionHas('success');
        $this->assertModelMissing($fresh);
    }

    #[TestDox('TC-07.10a A checkout landing between the history check and the delete forces deactivation, not a server error')]
    public function test_tc_07_concurrent_checkout_during_user_delete_forces_deactivation(): void
    {
        $admin = User::factory()->admin()->create();
        $librarian = $this->librarian();
        $member = $this->member(); // no circulation history: eligible for hard delete
        $book = Book::factory()->create();

        // The last history query (settled_by) runs just before the DELETE. Inject a
        // checkout for this member right after it: the window a concurrent request
        // would need. On PostgreSQL the row lock closes that window; this proves the
        // fallback still holds if a reference slips through.
        $injected = false;
        DB::listen(function ($query) use (&$injected, $member, $book, $librarian): void {
            if (! $injected && str_contains($query->sql, 'settled_by')) {
                $injected = true;
                $this->issue($member, $book, $librarian);
            }
        });

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $member))
            ->assertRedirect()
            ->assertSessionHas('success', __('User has circulation history and was deactivated instead of deleted.'));

        $this->assertTrue($injected, 'The concurrent checkout was not injected.');
        $this->assertModelExists($member);
        $this->assertFalse($member->fresh()->is_active);
        $this->assertSame(1, $member->borrowRecords()->count(), 'The concurrent checkout must survive.');
    }

    #[TestDox('TC-07.10b Dashboard reports catalogue and circulation analytics')]
    public function test_tc_07_dashboard_analytics(): void
    {
        $first = Book::factory()->copies(2)->create();
        $second = Book::factory()->copies(3)->create();

        $this->travel(-(config('library.loan_period_days') + 1))->days();
        $this->issue($this->member(), $first);
        $this->travelBack();
        $this->issue($this->member(), $second);
        $this->circulation()->reserve($this->member(), $first);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('roleCounts', fn ($counts) => (int) $counts['admin'] === 1)
            ->assertViewHas('stats', fn (array $stats) => $stats['titles'] === 2 && $stats['copies'] === 5
                && $stats['activeLoans'] === 2 && $stats['overdue'] === 1 && $stats['pendingReservations'] === 1
                && $stats['unpaidFines'] === 0.0 && $stats['collectedFines'] === 0.0)
            ->assertViewHas('recentLoans', fn ($loans) => $loans->count() === 2);
    }

    #[TestDox('TC-07.10c Collected-fines metric sums only paid fines')]
    public function test_tc_07_dashboard_collected_fines_counts_paid_only(): void
    {
        $book = Book::factory()->copies(5)->create();
        foreach ([[FineStatus::Paid, 1.50], [FineStatus::Paid, 2.00], [FineStatus::Waived, 4.00], [FineStatus::Unpaid, 0.50]] as [$status, $amount]) {
            Fine::create([
                'borrow_record_id' => $this->issue($this->member(), $book)->id,
                'days_overdue' => 1,
                'amount' => $amount,
                'status' => $status,
            ]);
        }

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['collectedFines'] === 3.5 && $stats['unpaidFines'] === 0.5);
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
