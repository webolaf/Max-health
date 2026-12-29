<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductScheme extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'company_id', 'product_id', 'min_order_qty', 'free_qty', 'description', 'starts_at', 'ends_at', 'is_active',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date', 'is_active' => 'boolean'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** Active and within its date window: expired schemes are hidden automatically. */
    public function scopeCurrent(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $today))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $today));
    }

    public function freeQuantityFor(int $quantity): int
    {
        if ($this->min_order_qty < 1 || $this->free_qty < 1) {
            return 0;
        }

        return intdiv($quantity, $this->min_order_qty) * $this->free_qty;
    }

    public function label(): string
    {
        return $this->free_qty > 0 ? "{$this->min_order_qty} + {$this->free_qty}" : $this->title;
    }

    public function isExpired(): bool
    {
        return $this->ends_at !== null && $this->ends_at->endOfDay()->isPast();
    }
}
