<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    public const AVAILABILITY = [
        'in_stock' => 'In Stock',
        'out_of_stock' => 'Out of Stock',
        'coming_soon' => 'Coming Soon',
        'temporarily_unavailable' => 'Temporarily Unavailable',
    ];

    /**
     * Availability, stock quantity and status columns are deliberately not
     * fillable: they are changed only through StockService (which logs history).
     */
    protected $fillable = [
        'sku', 'name', 'slug', 'company_id', 'category_id', 'generic_name', 'strength', 'description',
        'pack_size', 'order_unit', 'min_order_qty', 'max_order_qty', 'mrp', 'wholesale_rate',
        'hsn_code', 'gst_rate', 'scheme_details', 'is_featured', 'is_new_arrival', 'display_order',
        'requires_drug_license', 'restriction_note',
    ];

    protected function casts(): array
    {
        return [
            'mrp' => 'decimal:2',
            'wholesale_rate' => 'decimal:2',
            'gst_rate' => 'decimal:2',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_new_arrival' => 'boolean',
            'track_quantity' => 'boolean',
            'requires_drug_license' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    public function schemes(): HasMany
    {
        return $this->hasMany(ProductScheme::class);
    }

    public function availabilityLogs(): HasMany
    {
        return $this->hasMany(ProductAvailabilityLog::class)->latest('created_at');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Products a retailer may see: active product, company and category. */
    public function scopeVisibleToRetailers(Builder $query): Builder
    {
        return $query->where('products.is_active', true)
            ->whereHas('company', fn ($q) => $q->where('is_active', true)->whereNull('deleted_at'))
            ->whereHas('category', fn ($q) => $q->where('is_active', true)->whereNull('deleted_at'));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';

        return $query->where(function ($q) use ($like) {
            $q->where('products.name', 'like', $like)
                ->orWhere('products.generic_name', 'like', $like)
                ->orWhere('products.sku', 'like', $like)
                ->orWhere('products.strength', 'like', $like)
                ->orWhereHas('company', fn ($c) => $c->where('name', 'like', $like));
        });
    }

    /** Allowed GST slabs (%). */
    public const GST_RATES = [0, 5, 18];

    /** ['0' => '0%', '5' => '5%', '18' => '18%'] for select inputs. */
    public static function gstOptions(): array
    {
        return collect(self::GST_RATES)->mapWithKeys(fn ($r) => [(string) $r => $r.'%'])->all();
    }

    /** Normalises a stored rate ("5.00") to a select key ("5"); null stays null. */
    public static function gstKey(mixed $rate): ?string
    {
        return $rate === null || $rate === '' ? null : (string) (float) $rate;
    }

    /** Hard ceiling on the quantity of one product in a single cart/order. */
    public const ORDER_QTY_CAP = 100;

    /** Effective maximum order quantity: the product's own limit, never above ORDER_QTY_CAP. */
    public function maxOrderQty(): int
    {
        return min($this->max_order_qty ?: self::ORDER_QTY_CAP, self::ORDER_QTY_CAP);
    }

    public function isInStock(): bool
    {
        return $this->availability === 'in_stock';
    }

    public function availabilityLabel(): string
    {
        return self::AVAILABILITY[$this->availability] ?? ucfirst($this->availability);
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset('storage/'.$this->image) : null;
    }

    public function unitLabel(): string
    {
        return ucfirst($this->order_unit);
    }

    /** Currently active scheme for this product (product-level first, then company-level). */
    public function activeScheme(): ?ProductScheme
    {
        return ProductScheme::current()
            ->where(fn ($q) => $q->where('product_id', $this->id)
                ->orWhere(fn ($q2) => $q2->whereNull('product_id')->where('company_id', $this->company_id)))
            ->orderByRaw('product_id IS NULL')   // product-specific scheme wins
            ->orderBy('min_order_qty')
            ->first();
    }
}
