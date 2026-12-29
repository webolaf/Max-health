<?php

namespace App\Rules;

use App\Models\Product;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** GST rate must be one of the allowed slabs (Product::GST_RATES). Accepts "5", "5.0", "5.00". */
class GstRate implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! in_array((float) $value, array_map('floatval', Product::GST_RATES), true)) {
            $fail('GST rate must be one of: '.implode('%, ', Product::GST_RATES).'%.');
        }
    }
}
