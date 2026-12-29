<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Validation\Rule;

class ProductRequest extends AdminRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['sku' => strtoupper(trim((string) $this->input('sku')))]);
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id;

        return [
            'sku' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9\-_\/\.]+$/', Rule::unique('products', 'sku')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'generic_name' => ['nullable', 'string', 'max:255'],
            'strength' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'pack_size' => ['required', 'string', 'max:100'],
            'order_unit' => ['required', Rule::in(config('mhc.order_units'))],
            'min_order_qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'max_order_qty' => ['nullable', 'integer', 'gte:min_order_qty', 'max:'.\App\Models\Product::ORDER_QTY_CAP],
            'mrp' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'decimal:0,2'],
            'wholesale_rate' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'decimal:0,2'],
            'hsn_code' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+$/'],
            'gst_rate' => ['nullable', new \App\Rules\GstRate],
            'scheme_details' => ['nullable', 'string', 'max:255'],
            'availability' => ['required', Rule::in(array_keys(Product::AVAILABILITY))],
            'track_quantity' => ['boolean'],
            'available_quantity' => ['nullable', 'required_if:track_quantity,1', 'integer', 'min:0', 'max:10000000'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'is_new_arrival' => ['boolean'],
            'requires_drug_license' => ['boolean'],
            'restriction_note' => ['nullable', 'string', 'max:255'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'image' => $this->imageRule(),
            'remove_image' => ['boolean'],
            'announce' => ['boolean'],
        ];
    }
}
