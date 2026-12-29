<?php

namespace App\Http\Controllers\Retailer;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductScheme;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends RetailerController
{
    public function __construct(protected CartService $cart) {}

    public function index(Request $request): View
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $products = $this->query($request)->paginate((int) $request->query('per_page', 24) === 48 ? 48 : 24)->withQueryString();
        $cartQty = $this->cart->cartFor($this->retailer())->items()->pluck('quantity', 'product_id');

        return view('retailer.products.index', [
            'products' => $products,
            'companies' => Company::active()->ordered()->get(['id', 'name']),
            'categories' => Category::active()->ordered()->get(['id', 'name']),
            'schemeMap' => $this->schemeMap($products->getCollection()),
            'cartQty' => $cartQty,
            'view' => $request->query('view') === 'grid' ? 'grid' : 'list',
            'activeCompany' => $request->query('company') ? Company::active()->find($request->query('company')) : null,
            'activeCategory' => $request->query('category') ? Category::active()->find($request->query('category')) : null,
            'canOrderRestricted' => $this->retailer()->hasValidLicense(),
        ]);
    }

    /** AJAX live search (JSON). */
    public function search(Request $request): JsonResponse
    {
        $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $products = Product::visibleToRetailers()->with('company:id,name')->search($request->query('q'))
            ->orderBy('name')->limit(10)->get();

        return response()->json($products->map(fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'strength' => $p->strength,
            'generic' => $p->generic_name,
            'company' => $p->company?->name,
            'pack' => $p->pack_size,
            'unit' => $p->order_unit,
            'min' => $p->min_order_qty,
            'max' => $p->maxOrderQty(),
            'price' => show_prices() && $p->wholesale_rate !== null ? inr($p->wholesale_rate) : null,
            'availability' => $p->availabilityLabel(),
            'in_stock' => $p->isInStock(),
            'image' => $p->imageUrl(),
            'url' => route('retailer.products.show', $p),
        ]));
    }

    public function show(Product $product): View
    {
        abort_unless(Product::visibleToRetailers()->whereKey($product->id)->exists(), 404);
        $product->load(['company', 'category']);
        $retailer = $this->retailer();

        return view('retailer.products.show', [
            'product' => $product,
            'scheme' => $product->activeScheme(),
            'inCart' => $this->cart->cartFor($retailer)->items()->where('product_id', $product->id)->value('quantity'),
            'restricted' => $product->requires_drug_license && ! $retailer->hasValidLicense(),
            'related' => Product::visibleToRetailers()->with('company')->where('company_id', $product->company_id)
                ->whereKeyNot($product->id)->inRandomOrder()->limit(4)->get(),
        ]);
    }

    public function companies(): View
    {
        return view('retailer.companies', [
            'companies' => Company::active()->ordered()
                ->withCount(['products' => fn ($q) => $q->where('is_active', true)])->get(),
        ]);
    }

    public function categories(): View
    {
        return view('retailer.categories', [
            'categories' => Category::active()->ordered()
                ->withCount(['products' => fn ($q) => $q->where('is_active', true)->whereHas('company', fn ($c) => $c->where('is_active', true))])->get(),
        ]);
    }

    public function offers(): View
    {
        $schemes = ProductScheme::current()->with(['company', 'product.company'])
            ->where(fn ($q) => $q->whereNull('product_id')->orWhereHas('product', fn ($p) => $p->visibleToRetailers()))
            ->where(fn ($q) => $q->whereNull('company_id')->orWhereHas('company', fn ($c) => $c->where('is_active', true)))
            ->orderBy('ends_at')->get();

        return view('retailer.offers', ['schemes' => $schemes]);
    }

    public function quickOrder(): View
    {
        return view('retailer.quick-order', ['cartSummary' => $this->cart->summary($this->retailer())]);
    }

    protected function query(Request $request)
    {
        $query = Product::visibleToRetailers()->with(['company', 'category'])->search($request->query('q'));
        if ($company = $request->query('company')) {
            $query->where('company_id', (int) $company);
        }
        if ($category = $request->query('category')) {
            $query->where('category_id', (int) $category);
        }
        if (array_key_exists((string) $request->query('availability'), Product::AVAILABILITY)) {
            $query->where('availability', $request->query('availability'));
        }
        if ($request->query('filter') === 'featured') {
            $query->where('is_featured', true);
        }
        if ($request->query('filter') === 'new') {
            $query->where('is_new_arrival', true);
        }

        return match ($request->query('sort')) {
            'za' => $query->orderByDesc('products.name'),
            'newest' => $query->latest('products.created_at'),
            default => $query->orderBy('products.name'),
        };
    }

    protected function schemeMap($products): array
    {
        $schemes = $this->cart->schemesFor($products);

        return $products->mapWithKeys(fn ($p) => [$p->id => $this->cart->pickScheme($schemes, $p)])->all();
    }
}
