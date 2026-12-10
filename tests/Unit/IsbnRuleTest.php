<?php

namespace Tests\Unit;

use App\Rules\Isbn;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

#[Group('TC-07')]
class IsbnRuleTest extends TestCase
{
    #[DataProvider('validIsbns')]
    #[TestDox('TC-07.12 ISBN rule accepts valid ISBN-10 and ISBN-13')]
    public function test_valid_isbns_pass(string $isbn): void
    {
        $this->assertTrue(Validator::make(['isbn' => $isbn], ['isbn' => [new Isbn()]])->passes());
    }

    #[DataProvider('invalidIsbns')]
    #[TestDox('TC-07.12 ISBN rule rejects bad prefixes, lengths and checksums')]
    public function test_invalid_isbns_fail(string $isbn): void
    {
        $this->assertTrue(Validator::make(['isbn' => $isbn], ['isbn' => [new Isbn()]])->fails());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validIsbns(): array
    {
        return [
            'isbn-10' => ['0306406152'],
            'isbn-10 ending in X' => ['080442957X'],
            'isbn-13, 978 prefix' => ['9780306406157'],
            'isbn-13, 979 prefix' => ['9798886451740'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidIsbns(): array
    {
        return [
            'isbn-13 ending in X' => ['978000000000X'],
            'isbn-13 bad checksum' => ['9780306406158'],
            'isbn-10 bad checksum' => ['0306406153'],
            'isbn-13 bad prefix' => ['9770306406157'],
            'too short' => ['12345'],
        ];
    }
}
