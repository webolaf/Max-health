<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Imports\AvailabilityImport;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductAvailabilityLog;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StockController extends Controller
{
    public function __construct(protected StockService $stock) {}

    public function index(Request $request): View
    {
        $query = Product::query()->with('company')->search($request->query('search'));
        if ($company = $request->query('company')) {
            $query->where('company_id', (int) $company);
        }
        if ($category = $request->query('category')) {
            $query->where('category_id', (int) $category);
        }
        if (array_key_exists((string) $request->query('availability'), Product::AVAILABILITY)) {
            $query->where('availability', $request->query('availability'));
        }
        if ($request->query('tracked') === '1') {
            $query->where('track_quantity', true);
        }

        return view('admin.stock.index', [
            'products' => $query->orderBy('name')->paginate(30)->withQueryString(),
            'companies' => Company::ordered()->get(['id', 'name']),
            'categories' => Category::ordered()->get(['id', 'name']),
            'counts' => Product::selectRaw('availability, COUNT(*) as total')->groupBy('availability')->pluck('total', 'availability'),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'availability' => ['required', Rule::in(array_keys(Product::AVAILABILITY))],
            'track_quantity' => ['boolean'],
            'available_quantity' => ['nullable', 'required_if:track_quantity,1', 'integer', 'min:0', 'max:10000000'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);
        $track = $request->boolean('track_quantity');
        $changed = DB::transaction(fn () => $this->stock->update(
            Product::whereKey($product->id)->lockForUpdate()->first(), $data['availability'], $track,
            $track ? (int) $data['available_quantity'] : null, 'manual', $data['remarks'] ?? null
        ));

        return back()->with($changed ? 'success' : 'info', $changed ? "Availability of {$product->name} updated." : 'No changes were made.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'exists:products,id'],
            'availability' => ['required', Rule::in(array_keys(Product::AVAILABILITY))],
        ]);
        $count = 0;
        DB::transaction(function () use ($data, &$count) {
            foreach (Product::whereIn('id', $data['ids'])->lockForUpdate()->get() as $product) {
                $count += (int) $this->stock->update($product, $data['availability'], null, null, 'bulk', 'Bulk availability update');
            }
        });

        return back()->with('success', "{$count} product(s) updated.");
    }

    public function template(): BinaryFileResponse
    {
        $rows = Product::orderBy('name')->get()->map(fn ($p) => [$p->sku, $p->name, $p->availability, $p->track_quantity ? $p->available_quantity : null])->all();

        return Excel::download(new ArrayExport(['sku', 'product_name (reference only)', 'availability', 'available_quantity'], $rows, 'Availability'), 'availability-update.xlsx');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:'.config('mhc.uploads.import_max_kb')]]);
        $import = new AvailabilityImport();
        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'The file could not be read. Use the availability template.');
        }
        if ($import->errors) {
            return back()->with('import_errors', $import->errors)->with('error', 'No changes were saved. Fix the rows listed below.');
        }

        return back()->with('success', "Availability updated for {$import->updated} product(s).");
    }

    public function history(Request $request): View
    {
        $query = ProductAvailabilityLog::with(['product', 'user'])->latest('created_at')->latest('id');
        if ($search = trim((string) $request->query('search'))) {
            $query->whereHas('product', fn ($q) => $q->withTrashed()->search($search));
        }
        if ($source = $request->query('source')) {
            $query->where('source', $source);
        }

        return view('admin.stock.history', ['logs' => $query->paginate(40)->withQueryString()]);
    }
}
