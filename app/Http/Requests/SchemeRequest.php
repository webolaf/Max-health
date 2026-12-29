<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class SchemeRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'company_id' => ['nullable', 'required_without:product_id', 'integer', Rule::exists('companies', 'id')],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'min_order_qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'free_qty' => ['required', 'integer', 'min:0', 'max:100000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
            'announce' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['company_id.required_without' => 'Select a company or a specific product for this scheme.'];
    }
}
