<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductScheme;
use App\Models\Retailer;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function cartFor(Retailer $retailer): Cart
    {
        return Cart::firstOrCreate(['retailer_id' => $retailer->id]);
    }

    /**
     * Server-side ordering rules for a single product line.
     * Returns a human readable error, or null when the line is orderable.
     */
    public function validateLine(Retailer $retailer, ?Product $product, int $quantity): ?string
    {
        if (! $product || $product->trashed() || ! $product->is_active) {
            return 'This product is no longer available for ordering.';
        }
        if (! $product->company?->is_active || $product->company?->trashed() || ! $product->category?->is_active || $product->category?->trashed()) {
            return "{$product->name} is not currently offered.";
        }
        if ($product->availability !== 'in_stock') {
            return "{$product->name} is {$product->availabilityLabel()}.";
        }
        if ($product->requires_drug_license && ! $retailer->hasValidLicense()) {
            return "{$product->name} requires a valid, verified drug licence on your account. Please contact Max Health Care.";
        }
        if ($quantity < 1) {
            return 'Quantity must be at least 1.';
        }
        if ($quantity < $product->min_order_qty) {
            return "Minimum order quantity for {$product->name} is {$product->min_order_qty} {$product->order_unit}(s).";
        }
        if ($quantity > $product->maxOrderQty()) {
            return "Maximum order quantity for {$product->name} is {$product->maxOrderQty()} {$product->order_unit}(s).";
        }
        if ($product->track_quantity && $quantity > (int) $product->available_quantity) {
            return "Only {$product->available_quantity} {$product->order_unit}(s) of {$product->name} are available.";
        }

        return null;
    }

    public function add(Retailer $retailer, Product $product, int $quantity): CartItem
    {
        $cart = $this->cartFor($retailer);
        $existing = $cart->items()->where('product_id', $product->id)->first();
        $newQty = ($existing?->quantity ?? 0) + $quantity;

        $this->assertValid($retailer, $product, $newQty);

        return CartItem::updateOrCreate(
            ['cart_id' => $cart->id, 'product_id' => $product->id],
            ['quantity' => $newQty]
        );
    }

    public function setQuantity(Retailer $retailer, Product $product, int $quantity): ?CartItem
    {
        $cart = $this->cartFor($retailer);
        if ($quantity <= 0) {
            $cart->items()->where('product_id', $product->id)->delete();

            return null;
        }
        $this->assertValid($retailer, $product, $quantity);

        return CartItem::updateOrCreate(['cart_id' => $cart->id, 'product_id' => $product->id], ['quantity' => $quantity]);
    }

    public function remove(Retailer $retailer, int $productId): void
    {
        $this->cartFor($retailer)->items()->where('product_id', $productId)->delete();
    }

    public function clear(Retailer $retailer): void
    {
        $cart = $this->cartFor($retailer);
        $cart->items()->delete();
        $cart->update(['remarks' => null]);
    }

    /**
     * Full cart summary used by the cart page, header badge and checkout.
     */
    public function summary(Retailer $retailer): array
    {
        $cart = $this->cartFor($retailer)->load(['items.product.company', 'items.product.category']);
        $showPrices = show_prices();
        $schemes = $this->schemesFor($cart->items->pluck('product'));

        $lines = $cart->items->map(function (CartItem $item) use ($retailer, $schemes, $showPrices) {
            $product = $item->product;
            $scheme = $product ? $this->pickScheme($schemes, $product) : null;
            $rate = $showPrices && $product?->wholesale_rate !== null ? (string) $product->wholesale_rate : null;

            return (object) [
                'item' => $item,
                'product' => $product,
                'quantity' => $item->quantity,
                'scheme' => $scheme,
                'free_qty' => $scheme?->freeQuantityFor($item->quantity) ?? 0,
                'error' => $this->validateLine($retailer, $product, $item->quantity),
                'rate' => $rate,
                'amount' => $rate !== null ? bcmul($rate, (string) $item->quantity, 2) : null,
            ];
        });

        $total = $showPrices ? $lines->reduce(fn ($c, $l) => $l->amount !== null ? bcadd($c, $l->amount, 2) : $c, '0.00') : null;

        return [
            'cart' => $cart,
            'lines' => $lines,
            'product_types' => $lines->count(),
            'by_unit' => $lines->groupBy(fn ($l) => $l->product?->order_unit ?? 'unit')->map(fn ($g) => $g->sum('quantity'))->all(),
            'free_by_unit' => $lines->filter(fn ($l) => $l->free_qty > 0)->groupBy(fn ($l) => $l->product->order_unit)->map(fn ($g) => $g->sum('free_qty'))->all(),
            'has_errors' => $lines->contains(fn ($l) => $l->error !== null),
            'show_prices' => $showPrices,
            'total' => $total,
        ];
    }

    public function count(Retailer $retailer): int
    {
        return CartItem::whereHas('cart', fn ($q) => $q->where('retailer_id', $retailer->id))->count();
    }

    /** Pre-load all current schemes relevant to a set of products (avoids N+1). */
    public function schemesFor(Collection $products): Collection
    {
        $products = $products->filter();
        if ($products->isEmpty()) {
            return collect();
        }

        return ProductScheme::current()
            ->where(fn ($q) => $q->whereIn('product_id', $products->pluck('id'))
                ->orWhere(fn ($q2) => $q2->whereNull('product_id')->whereIn('company_id', $products->pluck('company_id')->unique())))
            ->orderBy('min_order_qty')
            ->get();
    }

    public function pickScheme(Collection $schemes, Product $product): ?ProductScheme
    {
        return $schemes->firstWhere('product_id', $product->id)
            ?? $schemes->first(fn ($s) => $s->product_id === null && $s->company_id === $product->company_id);
    }

    protected function assertValid(Retailer $retailer, Product $product, int $quantity): void
    {
        if ($error = $this->validateLine($retailer, $product, $quantity)) {
            throw ValidationException::withMessages(['quantity' => $error]);
        }
    }
}
