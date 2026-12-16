<?php

namespace Tests\Concerns;

use App\Models\Book;
use App\Models\BorrowRecord;
use App\Models\User;
use App\Services\CirculationService;

trait InteractsWithCirculation
{
    /**
     * Resolved per call so config() overrides made inside a test are honoured.
     */
    protected function circulation(): CirculationService
    {
        return app(CirculationService::class);
    }

    protected function librarian(): User
    {
        return User::factory()->librarian()->create();
    }

    protected function member(): User
    {
        return User::factory()->member()->create();
    }

    protected function issue(User $member, Book $book, ?User $staff = null): BorrowRecord
    {
        return $this->circulation()->checkout($member, $book, $staff ?? $this->librarian());
    }
}
