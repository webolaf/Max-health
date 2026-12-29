<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ProductTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\ProductsImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProductImportController extends Controller
{
    public function create(): View
    {
        return view('admin.products.import');
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new ProductTemplateExport(), 'product-import-template.xlsx');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:'.config('mhc.uploads.import_max_kb')],
        ]);

        $import = new ProductsImport();
        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'The file could not be read. Please use the provided template (.xlsx).');
        }

        if ($import->errors) {
            return back()->with('import_errors', $import->errors)
                ->with('error', 'No products were imported. Fix the rows listed below and upload the file again.');
        }

        return redirect()->route('admin.products.index')
            ->with('success', "Import complete: {$import->created} product(s) created, {$import->updated} updated.");
    }
}
