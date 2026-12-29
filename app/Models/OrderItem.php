<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:2', 'gst_rate' => 'decimal:2'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(OrderItemRevision::class)->latest('created_at');
    }

    public function isModified(): bool
    {
        return $this->confirmed_qty !== null && (int) $this->confirmed_qty !== (int) $this->requested_qty;
    }
}
