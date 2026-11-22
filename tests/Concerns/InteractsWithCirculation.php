<?php

namespace Tests\Concerns;

use App\Models\User;

trait InteractsWithCirculation
{
    protected function librarian(): User
    {
        return User::factory()->librarian()->create();
    }

    protected function member(): User
    {
        return User::factory()->member()->create();
    }

}
