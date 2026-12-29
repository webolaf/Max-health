@extends('layouts.admin')
@section('title', 'Import Products')
@section('content')
<x-page-header title="Bulk Product Upload / Update" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Products' => route('admin.products.index'), 'Import' => null]" />
<div class="row g-3">
    <div class="col-lg-7">
        <form method="POST" action="{{ route('admin.products.import.store') }}" enctype="multipart/form-data" class="card">
            @csrf
            <div class="card-body">
                <x-input name="file" type="file" label="Excel file (.xlsx, .xls or .csv)" accept=".xlsx,.xls,.csv" required help="Maximum 10 MB." />
                <button class="btn btn-primary"><i class="bi bi-upload me-1"></i>Validate &amp; import</button>
            </div>
        </form>
    </div>
    <div class="col-lg-5">
        <div class="card"><div class="card-header">How it works</div><div class="card-body small">
            <ol class="ps-3 mb-3">
                <li>Download the template. It lists valid company codes and categories on separate sheets.</li>
                <li>One row per product. A row whose <strong>SKU</strong> already exists <strong>updates</strong> that product; a new SKU <strong>creates</strong> a product.</li>
                <li>Every row is validated first. If any row has an error, nothing is saved and you get a row-by-row error list.</li>
                <li>To bulk-edit existing products, use <strong>Export</strong> on the product list, edit the file, and import it here.</li>
            </ol>
            <a href="{{ route('admin.products.import.template') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Download template</a>
            <a href="{{ route('admin.products.export') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-download me-1"></i>Export current products</a>
        </div></div>
    </div>
</div>
@endsection
