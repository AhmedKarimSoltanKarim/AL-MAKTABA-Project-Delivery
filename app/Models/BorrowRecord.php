<?php

namespace App\Models;

use App\Enums\BorrowStatus;
use App\Services\FineCalculatorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class BorrowRecord extends Model
{
    use HasFactory;
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'book_id',
        'issued_by',
        'received_by',
        'borrowed_at',
        'due_at',
        'returned_at',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'borrowed_at' => 'datetime',
        'due_at' => 'datetime',
        'returned_at' => 'datetime',
        'status' => BorrowStatus::class,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function fine(): HasOne
    {
        return $this->hasOne(Fine::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', BorrowStatus::active());
    }

    public function isActive(): bool
    {
        return $this->status !== BorrowStatus::Returned;
    }

    public function isOverdue(?Carbon $at = null): bool
    {
        return $this->isActive() && $this->due_at->lt($at ?? now());
    }

    public function daysOverdue(?Carbon $at = null): int
    {
        return app(FineCalculatorService::class)->daysOverdue($this, $at);
    }

    public function accruedFine(?Carbon $at = null): float
    {
        return app(FineCalculatorService::class)->amountFor($this, $at);
    }
}
