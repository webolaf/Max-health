<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    public const LINK_TYPES = [
        'none' => 'No link', 'company' => 'Company', 'product' => 'Product', 'category' => 'Category', 'offers' => 'Offers page',
    ];

    protected $fillable = ['title', 'description', 'link_type', 'link_id', 'display_order', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date', 'is_active' => 'boolean'];
    }

    public function scopeLive(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $today))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $today))
            ->orderBy('display_order');
    }

    /**
     * Destinations are generated from internal named routes only, never from
     * free-form URLs, so banners cannot link off-site.
     */
    public function destinationUrl(): ?string
    {
        return match ($this->link_type) {
            'company' => $this->link_id ? route('retailer.products.index', ['company' => $this->link_id]) : null,
            'category' => $this->link_id ? route('retailer.products.index', ['category' => $this->link_id]) : null,
            'product' => $this->link_id ? route('retailer.products.show', $this->link_id) : null,
            'offers' => route('retailer.offers'),
            default => null,
        };
    }
}
