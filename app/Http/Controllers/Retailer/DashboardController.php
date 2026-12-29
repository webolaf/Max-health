<?php

namespace App\Http\Controllers\Retailer;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Company;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductScheme;
use App\Services\CartService;
use Illuminate\View\View;

class DashboardController extends RetailerController
{
    public function index(CartService $cart): View
    {
        $retailer = $this->retailer();
        $visible = fn () => Product::visibleToRetailers()->with('company');

        $frequentIds = OrderItem::query()->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.retailer_id', $retailer->id)->whereNotNull('order_items.product_id')
            ->selectRaw('order_items.product_id, COUNT(*) as times')->groupBy('order_items.product_id')
            ->orderByDesc('times')->limit(8)->pluck('product_id');
        $frequent = $frequentIds->isEmpty() ? collect() : $visible()->whereIn('products.id', $frequentIds)->get()
            ->sortBy(fn ($p) => $frequentIds->search($p->id))->values();

        $featured = $visible()->where('is_featured', true)->orderBy('display_order')->limit(8)->get();
        $newArrivals = $visible()->where('is_new_arrival', true)->latest('products.created_at')->limit(8)->get();
        $all = $featured->concat($newArrivals)->concat($frequent);

        return view('retailer.dashboard', [
            'retailer' => $retailer,
            'banners' => Banner::live()->get(),
            'companies' => Company::active()->ordered()->get(),
            'categories' => Category::active()->ordered()->get(),
            'featured' => $featured,
            'newArrivals' => $newArrivals,
            'frequent' => $frequent,
            'schemes' => ProductScheme::current()->with(['company', 'product'])->latest()->limit(6)->get(),
            'schemeMap' => $this->schemeMap($cart, $all),
            'recentOrders' => $retailer->orders()->latest('order_date')->limit(5)->get(),
            'cartSummary' => $cart->summary($retailer),
            'licenseStatus' => $retailer->licenseStatus(),
        ]);
    }

    protected function schemeMap(CartService $cart, $products): array
    {
        $schemes = $cart->schemesFor($products);

        return $products->mapWithKeys(fn ($p) => [$p->id => $cart->pickScheme($schemes, $p)])->all();
    }
}
