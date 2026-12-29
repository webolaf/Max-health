<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Pending',
        'awaiting_retailer_confirmation' => 'Awaiting Retailer Confirmation',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'dispatched' => 'Dispatched',
        'completed' => 'Completed',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
    ];

    public const STATUS_COLORS = [
        'pending' => 'warning',
        'awaiting_retailer_confirmation' => 'info',
        'confirmed' => 'primary',
        'processing' => 'secondary',
        'dispatched' => 'dark',
        'completed' => 'success',
        'rejected' => 'danger',
        'cancelled' => 'danger',
    ];

    /** Every column is set explicitly by OrderService; nothing is mass assignable from requests. */
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'order_date' => 'datetime',
            'confirmed_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'completed_at' => 'datetime',
            'is_modified' => 'boolean',
            'stock_reserved' => 'boolean',
        ];
    }

    public function retailer(): BelongsTo
    {
        return $this->belongsTo(Retailer::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('created_at')->orderBy('id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(OrderItemRevision::class)->latest('created_at');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::STATUS_COLORS[$this->status] ?? 'secondary';
    }

    /** Quantities grouped by order unit, e.g. ['box' => 12, 'strip' => 40]. */
    public function quantitiesByUnit(string $column = 'requested_qty'): array
    {
        return $this->items->groupBy('order_unit')
            ->map(fn ($items) => $items->sum(fn ($i) => (int) ($i->{$column} ?? $i->requested_qty)))
            ->all();
    }
}
