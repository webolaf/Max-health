<?php

namespace App\Imports;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\StockService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Bulk product upload / update. Every row is validated first; if any row is invalid
 * nothing is saved and detailed row errors are returned.
 */
class ProductsImport implements SkipsEmptyRows, ToCollection, WithHeadingRow
{
    public array $errors = [];
    public int $created = 0;
    public int $updated = 0;

    public function collection(Collection $rows): void
    {
        $companies = Company::withTrashed()->get()->keyBy(fn ($c) => Str::upper($c->code));
        $categories = Category::withTrashed()->get()->keyBy(fn ($c) => Str::lower($c->name));
        $valid = [];
        $seen = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;   // heading row is line 1
            $data = $this->normalise($row->toArray());
            $validator = Validator::make($data, [
                'sku' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-_\/\.]+$/'],
                'name' => ['required', 'string', 'max:255'],
                'company_code' => ['required', 'string'],
                'category' => ['required', 'string'],
                'generic_name' => ['nullable', 'string', 'max:255'],
                'strength' => ['nullable', 'string', 'max:100'],
                'pack_size' => ['required', 'string', 'max:100'],
                'order_unit' => ['required', 'in:'.implode(',', config('mhc.order_units'))],
                'min_order_qty' => ['required', 'integer', 'min:1', 'max:100000'],
                'max_order_qty' => ['nullable', 'integer', 'gte:min_order_qty', 'max:'.\App\Models\Product::ORDER_QTY_CAP],
                'mrp' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
                'wholesale_rate' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
                'hsn_code' => ['nullable', 'string', 'max:20'],
                'gst_rate' => ['nullable', new \App\Rules\GstRate],
                'scheme_details' => ['nullable', 'string', 'max:255'],
                'availability' => ['required', 'in:'.implode(',', array_keys(Product::AVAILABILITY))],
                'is_active' => ['boolean'],
                'is_featured' => ['boolean'],
                'is_new_arrival' => ['boolean'],
                'requires_drug_license' => ['boolean'],
                'display_order' => ['nullable', 'integer', 'min:0'],
                'description' => ['nullable', 'string', 'max:2000'],
            ]);

            $rowErrors = $validator->errors()->all();
            $company = $companies[Str::upper((string) $data['company_code'])] ?? null;
            $category = $categories[Str::lower((string) $data['category'])] ?? null;
            if ($data['company_code'] && ! $company) {
                $rowErrors[] = "Unknown company code \"{$data['company_code']}\".";
            }
            if ($data['category'] && ! $category) {
                $rowErrors[] = "Unknown category \"{$data['category']}\".";
            }
            $skuKey = Str::upper((string) $data['sku']);
            if ($skuKey !== '' && isset($seen[$skuKey])) {
                $rowErrors[] = "Duplicate SKU \"{$data['sku']}\" (also on row {$seen[$skuKey]}).";
            }
            $seen[$skuKey] = $line;

            if ($rowErrors) {
                $this->errors[$line] = $rowErrors;

                continue;
            }
            $data['company_id'] = $company->id;
            $data['category_id'] = $category->id;
            $valid[] = $data;
        }

        if ($this->errors || $valid === []) {
            if (! $this->errors) {
                $this->errors[0] = ['The file does not contain any product rows.'];
            }

            return;
        }

        $stock = app(StockService::class);
        DB::transaction(function () use ($valid, $stock) {
            foreach ($valid as $data) {
                $product = Product::withTrashed()->where('sku', $data['sku'])->first();
                $isNew = ! $product;
                $product ??= new Product(['slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(5))]);
                $original = $product->getAttributes();

                $product->fill(collect($data)->only([
                    'sku', 'name', 'company_id', 'category_id', 'generic_name', 'strength', 'pack_size', 'order_unit',
                    'min_order_qty', 'max_order_qty', 'mrp', 'wholesale_rate', 'hsn_code', 'gst_rate', 'scheme_details',
                    'is_featured', 'is_new_arrival', 'requires_drug_license', 'display_order', 'description',
                ])->all());
                $product->is_active = $data['is_active'];
                if ($isNew) {
                    $product->availability = $data['availability'];
                }
                $product->save();

                if ($isNew) {
                    $this->created++;
                    app(AuditLogger::class)->log('product_created', 'products', $product->id, null, ['sku' => $product->sku, 'source' => 'excel_import']);
                } else {
                    $this->updated++;
                    app(AuditLogger::class)->logChanges('product_updated', 'products', $product, $original);
                    $stock->update($product, $data['availability'], null, null, 'import', 'Excel product import');
                }
            }
        });
    }

    protected function normalise(array $row): array
    {
        $bool = fn ($v, $default) => $v === null || $v === '' ? $default
            : in_array(Str::lower(trim((string) $v)), ['1', 'yes', 'y', 'true', 'active'], true);
        $str = fn ($v) => $v === null ? null : (trim((string) $v) === '' ? null : trim((string) $v));

        return [
            'sku' => $str($row['sku'] ?? null),
            'name' => $str($row['name'] ?? null),
            'company_code' => $str($row['company_code'] ?? null),
            'category' => $str($row['category'] ?? null),
            'generic_name' => $str($row['generic_name'] ?? null),
            'strength' => $str($row['strength'] ?? null),
            'pack_size' => $str($row['pack_size'] ?? null),
            'order_unit' => Str::lower((string) $str($row['order_unit'] ?? null)),
            'min_order_qty' => $str($row['min_order_qty'] ?? null) ?? 1,
            'max_order_qty' => $str($row['max_order_qty'] ?? null),
            'mrp' => $str($row['mrp'] ?? null),
            'wholesale_rate' => $str($row['wholesale_rate'] ?? null),
            'hsn_code' => $str($row['hsn_code'] ?? null),
            'gst_rate' => $str($row['gst_rate'] ?? null),
            'scheme_details' => $str($row['scheme_details'] ?? null),
            'availability' => Str::snake(Str::lower((string) ($str($row['availability'] ?? null) ?? 'in_stock'))),
            'is_active' => $bool($row['is_active'] ?? null, true),
            'is_featured' => $bool($row['is_featured'] ?? null, false),
            'is_new_arrival' => $bool($row['is_new_arrival'] ?? null, false),
            'requires_drug_license' => $bool($row['requires_drug_license'] ?? null, true),
            'display_order' => $str($row['display_order'] ?? null) ?? 0,
            'description' => $str($row['description'] ?? null),
        ];
    }
}
