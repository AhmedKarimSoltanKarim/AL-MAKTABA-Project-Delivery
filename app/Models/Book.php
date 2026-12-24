<?php

namespace App\Models;

use App\Enums\BorrowStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;
    use HasUuids;

    // available_copies is left out on purpose: only CirculationService touches it, under a row lock.
    protected $fillable = [
        'category_id',
        'author_id',
        'isbn',
        'title',
        'publisher',
        'publication_year',
        'language',
        'shelf_location',
        'description',
        'cover_url',
        'total_copies',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'publication_year' => 'integer',
        'total_copies' => 'integer',
        'available_copies' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function borrowRecords(): HasMany
    {
        return $this->hasMany(BorrowRecord::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function pendingReservations(): HasMany
    {
        // Excludes holds whose pickup window lapsed but are not yet swept.
        return $this->reservations()
            ->holding()
            ->orderBy('reserved_at');
    }

    public function activeLoanCount(): int
    {
        return $this->borrowRecords()->whereIn('status', BorrowStatus::active())->count();
    }

    public function isAvailable(): bool
    {
        return $this->available_copies > 0;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        // Escape LIKE wildcards so % and _ in the term match literally. PostgreSQL uses
        // backslash as the LIKE escape by default; SQLite has none unless declared.
        $like = '%' . addcslashes($term, '%_\\') . '%';
        $match = $query->getConnection()->getDriverName() === 'pgsql'
            ? fn (string $column) => "{$column} ILIKE ?"
            : fn (string $column) => "{$column} LIKE ? ESCAPE '\\'";

        // Resolved up front rather than as an EXISTS subquery: a plain author_id IN (...)
        // lets PostgreSQL combine every branch with BitmapOr over the trigram indexes.
        $authorIds = Author::query()->whereRaw($match('name'), [$like])->pluck('id');

        return $query->where(function (Builder $q) use ($match, $like, $authorIds): void {
            $q->whereRaw($match('title'), [$like])
                ->orWhereRaw($match('isbn'), [$like])
                ->orWhereRaw($match('publisher'), [$like])
                ->when($authorIds->isNotEmpty(), fn (Builder $q) => $q->orWhereIn('author_id', $authorIds));
        });
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('available_copies', '>', 0);
    }
}
