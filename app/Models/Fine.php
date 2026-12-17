<?php

namespace App\Models;

use App\Enums\FineStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fine extends Model
{
    use HasFactory;
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'borrow_record_id',
        'days_overdue',
        'amount',
        'status',
        'paid_at',
        'settled_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'days_overdue' => 'integer',
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'status' => FineStatus::class,
    ];

    public function borrowRecord(): BelongsTo
    {
        return $this->belongsTo(BorrowRecord::class);
    }

    public function settledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->where('status', FineStatus::Unpaid->value);
    }
}
