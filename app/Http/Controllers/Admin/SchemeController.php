<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SchemeRequest;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductScheme;
use App\Services\AnnouncementService;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchemeController extends Controller
{
    public function __construct(protected AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $query = ProductScheme::with(['company', 'product']);
        $today = now()->toDateString();
        match ($request->query('state')) {
            'current' => $query->current(),
            'expired' => $query->whereNotNull('ends_at')->where('ends_at', '<', $today),
            'upcoming' => $query->where('starts_at', '>', $today),
            default => null,
        };
        if ($search = trim((string) $request->query('search'))) {
            $query->where('title', 'like', '%'.addcslashes($search, '%_\\').'%');
        }

        return view('admin.schemes.index', ['schemes' => $query->latest()->paginate(25)->withQueryString()]);
    }

    public function create(): View
    {
        return $this->form(new ProductScheme(['is_active' => true, 'starts_at' => now()]));
    }

    public function store(SchemeRequest $request, AnnouncementService $announce): RedirectResponse
    {
        $scheme = new ProductScheme($this->payload($request));
        $scheme->save();
        $this->audit->log('scheme_created', 'schemes', $scheme->id, null, $scheme->only(['title', 'company_id', 'product_id', 'min_order_qty', 'free_qty']));

        if ($request->boolean('announce') && $scheme->is_active) {
            $target = $scheme->product?->name ?? $scheme->company?->name;
            $announce->toRetailers('New scheme: '.$scheme->title, "{$scheme->label()} scheme on {$target}".($scheme->ends_at ? ' until '.fmt_date($scheme->ends_at) : '').'.',
                route('retailer.offers', [], false), 'bi-gift');
        }

        return redirect()->route('admin.schemes.index')->with('success', 'Scheme created.');
    }

    public function edit(ProductScheme $scheme): View
    {
        return $this->form($scheme);
    }

    public function update(SchemeRequest $request, ProductScheme $scheme): RedirectResponse
    {
        $original = $scheme->getAttributes();
        $scheme->fill($this->payload($request))->save();
        $this->audit->logChanges('scheme_updated', 'schemes', $scheme, $original);

        return redirect()->route('admin.schemes.index')->with('success', 'Scheme updated.');
    }

    public function destroy(ProductScheme $scheme): RedirectResponse
    {
        $scheme->delete();
        $this->audit->log('scheme_deleted', 'schemes', $scheme->id, ['title' => $scheme->title]);

        return redirect()->route('admin.schemes.index')->with('success', 'Scheme deleted. Orders already placed keep their scheme details.');
    }

    protected function payload(SchemeRequest $request): array
    {
        $data = $request->safe()->except(['announce', 'is_active']);
        if (! empty($data['product_id'])) {
            $data['company_id'] = Product::withTrashed()->find($data['product_id'])?->company_id;
        }
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    protected function form(ProductScheme $scheme): View
    {
        return view('admin.schemes.form', [
            'scheme' => $scheme,
            'companies' => Company::ordered()->get(['id', 'name']),
            'products' => Product::with('company:id,name')->orderBy('name')->get(['id', 'name', 'pack_size', 'company_id']),
        ]);
    }
}
