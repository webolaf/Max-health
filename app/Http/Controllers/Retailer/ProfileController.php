<?php

namespace App\Http\Controllers\Retailer;

use Illuminate\View\View;

class ProfileController extends RetailerController
{
    public function show(): View
    {
        $retailer = $this->retailer()->load('user');

        return view('retailer.profile', [
            'retailer' => $retailer,
            'orderCount' => $retailer->orders()->count(),
            'licenseStatus' => $retailer->licenseStatus(),
        ]);
    }

    public function support(): View
    {
        return view('retailer.support');
    }
}
