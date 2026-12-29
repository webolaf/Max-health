<?php

namespace App\Http\Controllers\Retailer;

use App\Http\Controllers\Controller;
use App\Models\Retailer;

abstract class RetailerController extends Controller
{
    /** The signed-in retailer's own profile. All retailer queries are scoped to it. */
    protected function retailer(): Retailer
    {
        $retailer = auth()->user()?->retailer;
        abort_unless($retailer, 403);

        return $retailer;
    }
}
