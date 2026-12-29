<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Services\AnnouncementService;
use App\Services\AuditLogger;
use App\Services\FileUploadService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProductController extends Controller
{
    public function __construct(protected AuditLogger $audit, protected FileUploadService $files, protected StockService $stock) {}

    public function index(Request $request): View
    {
        return view('admin.products.index', [
            'products' => $this->filtered($request)->paginate((int) $request->query('per_page', 25) ?: 25)->withQueryString(),
            'companies' => Company::ordered()->get(['id', 'name']),
            'categories' => Category::ordered()->get(['id', 'name']),
            'archived' => false,
        ]);
    }

    public function archived(Request $request): View
    {
        return view('admin.products.index', [
            'products' => $this->filtered($request)->onlyTrashed()->paginate(25)->withQueryString(),
            'companies' => Company::ordered()->get(['id', 'name']),
            'categories' => Category::ordered()->get(['id', 'name']),
            'archived' => true,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product([
            'order_unit' => 'box', 'min_order_qty' => 1, 'requires_drug_license' => true,
            'company_id' => request('company'), 'category_id' => request('category'),
        ]));
    }

    public function store(ProductRequest $request, AnnouncementService $announce): RedirectResponse
    {
        $product = DB::transaction(function () use ($request) {
            $product = new Product($request->safe()->only((new Product())->getFillable()));
            $product->slug = $this->slug($product->name);
            $product->is_active = $request->boolean('is_active', true);
            $this->applyFlags($request, $product);
            $product->availability = 'in_stock';
            if ($request->hasFile('image')) {
                $product->image = $this->files->storePublicImage($request->file('image'), 'products');
            }
            $product->save();
            $this->stock->update($product, $request->input('availability'), $request->boolean('track_quantity'),
                $request->boolean('track_quantity') ? (int) $request->input('available_quantity') : null, 'manual', 'Initial availability');
            $this->audit->log('product_created', 'products', $product->id, null, $product->fresh()->only(['sku', 'name', 'company_id', 'category_id', 'pack_size', 'order_unit', 'availability']));

            return $product;
        });

        if ($request->boolean('announce') && $product->is_active) {
            $announce->toRetailers('New product available', "{$product->name} ({$product->pack_size}) by {$product->company->name} is now available to order.",
                route('retailer.products.show', $product, false), 'bi-stars');
        }

        return redirect()->route('admin.products.show', $product)->with('success', "{$product->name} added to the catalogue.");
    }

    public function show(Product $product): View
    {
        $product->load(['company', 'category', 'availabilityLogs' => fn ($q) => $q->with('user')->limit(15)]);

        return view('admin.products.show', [
            'product' => $product,
            'scheme' => $product->activeScheme(),
            'orderStats' => $product->orderItems()->selectRaw('COUNT(DISTINCT order_id) as orders, COALESCE(SUM(requested_qty),0) as qty')->first(),
        ]);
    }

    public function edit(Product $product): View
    {
        return $this->form($product);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product) {
            $original = $product->getAttributes();
            $product->fill($request->safe()->only($product->getFillable()));
            if ($product->isDirty('name')) {
                $product->slug = $this->slug($product->name);
            }
            $product->is_active = $request->boolean('is_active');
            $this->applyFlags($request, $product);
            if ($request->boolean('remove_image') || $request->hasFile('image')) {
                $this->files->delete($product->image);
                $product->image = $request->hasFile('image') ? $this->files->storePublicImage($request->file('image'), 'products') : null;
            }
            $product->save();
            $this->audit->logChanges('product_updated', 'products', $product, $original);
            $this->stock->update($product, $request->input('availability'), $request->boolean('track_quantity'),
                $request->boolean('track_quantity') ? (int) $request->input('available_quantity') : null, 'manual');
        });

        return redirect()->route('admin.products.show', $product)->with('success', 'Product updated.');
    }

    /** Archive (soft delete). Order history keeps its own product snapshot. */
    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();
        \App\Models\CartItem::where('product_id', $product->id)->delete();
        $this->audit->log('product_archived', 'products', $product->id, null, ['sku' => $product->sku]);

        return redirect()->route('admin.products.index')->with('success', "{$product->name} archived. Historical orders are unaffected.");
    }

    public function restore(int $id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();
        $this->audit->log('product_restored', 'products', $product->id);

        return redirect()->route('admin.products.show', $product)->with('success', "{$product->name} restored.");
    }

    public function duplicate(Product $product): RedirectResponse
    {
        $copy = $product->replicate(['slug', 'sku', 'image']);
        $base = Str::limit($product->sku, 40, '').'-COPY';
        $sku = $base;
        $i = 2;
        while (Product::withTrashed()->where('sku', $sku)->exists()) {
            $sku = $base.$i++;
        }
        $copy->sku = $sku;
        $copy->name = $product->name.' (Copy)';
        $copy->slug = $this->slug($copy->name);
        $copy->is_active = false;   // review before publishing
        $copy->save();
        $this->audit->log('product_created', 'products', $copy->id, null, ['sku' => $copy->sku, 'duplicated_from' => $product->id]);

        return redirect()->route('admin.products.edit', $copy)->with('success', 'Product duplicated as an inactive draft. Review the details and activate it.');
    }

    public function toggleStatus(Product $product): RedirectResponse
    {
        $product->is_active = ! $product->is_active;
        $product->save();
        $this->audit->log('product_updated', 'products', $product->id, ['is_active' => ! $product->is_active], ['is_active' => $product->is_active]);

        return back()->with('success', "{$product->name} is now ".($product->is_active ? 'active.' : 'inactive.'));
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'exists:products,id'],
            'action' => ['required', Rule::in(['activate', 'deactivate', 'feature', 'unfeature', 'new_arrival', 'not_new_arrival', 'archive',
                'in_stock', 'out_of_stock', 'coming_soon', 'temporarily_unavailable'])],
        ]);
        $products = Product::whereIn('id', $data['ids'])->get();

        DB::transaction(function () use ($products, $data) {
            foreach ($products as $product) {
                $action = $data['action'];
                if (array_key_exists($action, Product::AVAILABILITY)) {
                    $this->stock->update($product, $action, null, null, 'bulk', 'Bulk availability update');

                    continue;
                }
                if ($action === 'archive') {
                    $product->delete();
                    \App\Models\CartItem::where('product_id', $product->id)->delete();
                    $this->audit->log('product_archived', 'products', $product->id);

                    continue;
                }
                $original = $product->getAttributes();
                match ($action) {
                    'activate' => $product->is_active = true,
                    'deactivate' => $product->is_active = false,
                    'feature' => $product->is_featured = true,
                    'unfeature' => $product->is_featured = false,
                    'new_arrival' => $product->is_new_arrival = true,
                    'not_new_arrival' => $product->is_new_arrival = false,
                };
                $product->save();
                $this->audit->logChanges('product_updated', 'products', $product, $original);
            }
        });

        return back()->with('success', count($products).' product(s) updated.');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $rows = $this->filtered($request)->get()->map(fn (Product $p) => [
            $p->sku, $p->name, $p->company->code, $p->category->name, $p->generic_name, $p->strength, $p->pack_size, $p->order_unit,
            $p->min_order_qty, $p->max_order_qty, $p->mrp, $p->wholesale_rate, $p->hsn_code, $p->gst_rate, $p->scheme_details,
            $p->availability, $p->is_active ? 'yes' : 'no', $p->is_featured ? 'yes' : 'no', $p->is_new_arrival ? 'yes' : 'no',
            $p->requires_drug_license ? 'yes' : 'no', $p->display_order, $p->description,
        ])->all();

        // Same columns as the import template, so an export can be edited and re-imported for bulk updates.
        return Excel::download(new ArrayExport(\App\Exports\ProductTemplateExport::COLUMNS, $rows, 'Products'), 'products-'.now()->format('Ymd-His').'.xlsx');
    }

    protected function form(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'companies' => Company::ordered()->get(['id', 'name', 'is_active']),
            'categories' => Category::ordered()->get(['id', 'name', 'is_active']),
        ]);
    }

    protected function applyFlags(Request $request, Product $product): void
    {
        $product->is_featured = $request->boolean('is_featured');
        $product->is_new_arrival = $request->boolean('is_new_arrival');
        $product->requires_drug_license = $request->boolean('requires_drug_license');
    }

    protected function filtered(Request $request)
    {
        $query = Product::query()->with(['company', 'category'])->search($request->query('search'));
        foreach (['company' => 'company_id', 'category' => 'category_id'] as $param => $column) {
            if ($value = $request->query($param)) {
                $query->where($column, (int) $value);
            }
        }
        if (array_key_exists((string) $request->query('availability'), Product::AVAILABILITY)) {
            $query->where('availability', $request->query('availability'));
        }
        match ($request->query('status')) {
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            'featured' => $query->where('is_featured', true),
            'new' => $query->where('is_new_arrival', true),
            default => null,
        };
        $sort = $request->query('sort', 'name');

        return match ($sort) {
            'newest' => $query->latest('products.id'),
            'order' => $query->orderBy('display_order')->orderBy('name'),
            default => $query->orderBy('name'),
        };
    }

    protected function slug(string $name): string
    {
        return Str::slug($name).'-'.Str::lower(Str::random(6));
    }
}
