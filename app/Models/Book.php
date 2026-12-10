<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function isAvailable(): bool
    {
        return $this->available_copies > 0;
    }

}
