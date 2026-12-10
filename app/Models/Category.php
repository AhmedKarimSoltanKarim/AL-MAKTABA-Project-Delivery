<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    protected static function booted(): void
    {
        static::saving(function (Category $category): void {
            if (blank($category->slug) || $category->isDirty('name')) {
                $category->slug = static::uniqueSlug($category->name, $category->getKey());
            }
        });
    }

    // Names like "C++" and "C#" both slug to "c", and symbol-only names slug to "".
    private static function uniqueSlug(string $name, ?string $ignoreId): string
    {
        $base = rtrim(substr(Str::slug($name), 0, 130), '-') ?: 'category';
        $slug = $base;

        for ($n = 2; static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }
}
