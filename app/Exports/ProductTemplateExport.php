<?php

namespace App\Exports;

use App\Models\Category;
use App\Models\Company;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Excel template for bulk product import, with reference sheets for companies and categories. */
class ProductTemplateExport implements Export, WithMultipleSheets
{
    public const COLUMNS = [
        'sku', 'name', 'company_code', 'category', 'generic_name', 'strength', 'pack_size', 'order_unit',
        'min_order_qty', 'max_order_qty', 'mrp', 'wholesale_rate', 'hsn_code', 'gst_rate', 'scheme_details',
        'availability', 'is_active', 'is_featured', 'is_new_arrival', 'requires_drug_license', 'display_order', 'description',
    ];

    public function sheets(): array
    {
        $example = [
            'MEN-PARA-500', 'Paracetamol 500 Tablet', Company::orderBy('display_order')->value('code') ?? 'MENDINE', 'Tablets',
            'Paracetamol IP', '500 mg', '10 x 10', 'box', 1, 50, '', '', '3004', '', '',
            'in_stock', 'yes', 'no', 'yes', 'yes', 0, 'Delete this example row before importing',
        ];

        return [
            new ArrayExport(self::COLUMNS, [$example], 'Products'),
            new ArrayExport(['company_code', 'company_name'], Company::ordered()->get(['code', 'name'])->map(fn ($c) => [$c->code, $c->name])->all(), 'Companies'),
            new ArrayExport(['category'], Category::ordered()->pluck('name')->map(fn ($n) => [$n])->all(), 'Categories'),
            new ArrayExport(['field', 'allowed values / notes'], [
                ['sku', 'Required, unique. Existing SKU = update that product.'],
                ['company_code', 'Required. See Companies sheet.'],
                ['category', 'Required. Category name, see Categories sheet.'],
                ['order_unit', implode(', ', config('mhc.order_units'))],
                ['availability', 'in_stock, out_of_stock, coming_soon, temporarily_unavailable'],
                ['is_active / is_featured / is_new_arrival / requires_drug_license', 'yes or no'],
                ['mrp / wholesale_rate', 'Optional numbers, e.g. 125.50'],
                ['gst_rate', 'Optional. One of: '.implode(', ', \App\Models\Product::GST_RATES)],
            ], 'Instructions'),
        ];
    }
}
