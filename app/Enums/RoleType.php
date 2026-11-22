<?php

namespace App\Enums;

enum RoleType: string
{
    case Visitor = 'visitor';
    case Member = 'member';
    case Librarian = 'librarian';
    case Admin = 'admin';

    public function label(): string
    {
        return __(ucfirst($this->value));
    }

    public function isStaff(): bool
    {
        return $this === self::Librarian || $this === self::Admin;
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Librarian => 'librarian.dashboard',
            self::Member => 'member.dashboard',
            self::Visitor => 'home', // Default landing page
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
