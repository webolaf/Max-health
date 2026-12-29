{{-- Inline alerts for validation errors and list-type flash messages --}}
@if ($errors->any())
    <div class="alert alert-danger d-flex gap-2" role="alert">
        <i class="bi bi-exclamation-octagon-fill mt-1"></i>
        <div>
            <strong>Please correct the following:</strong>
            <ul class="mb-0 ps-3">
                @foreach (collect($errors->all())->unique()->take(12) as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
@if (session('warning_list'))
    <div class="alert alert-warning" role="alert">
        <strong>Some items were skipped:</strong>
        <ul class="mb-0 ps-3">@foreach (session('warning_list') as $w)<li>{{ $w }}</li>@endforeach</ul>
    </div>
@endif
@if (session('import_errors'))
    <div class="alert alert-danger" role="alert">
        <strong>Import errors</strong>
        <div class="table-responsive mt-2" style="max-height: 320px;">
            <table class="table table-sm mb-0 bg-white">
                <thead><tr><th style="width:90px">Row</th><th>Problems</th></tr></thead>
                <tbody>
                @foreach (session('import_errors') as $row => $messages)
                    <tr><td>{{ $row ?: '—' }}</td><td>{{ implode(' ', $messages) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
