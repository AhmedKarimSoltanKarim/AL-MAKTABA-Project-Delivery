<?php

namespace App\Enums;

enum BorrowStatus: string
{
    case Borrowed = 'borrowed';
    case Overdue = 'overdue';
    case Returned = 'returned';

    public function label(): string
    {
        return __(ucfirst($this->value));
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return array<int, string>
     */
    public static function active(): array
    {
        return [self::Borrowed->value, self::Overdue->value];
    }
}
