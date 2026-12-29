<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $report['title'] }}</title>@include('pdf._styles')</head>
<body>
<div class="footer">{{ strtoupper($s->get('company_short_name')) }} | {{ strtoupper($report['title']) }} | Generated {{ now()->format('d/m/Y h:i A') }}<span class="pn"></span></div>
@include('pdf._header')
<h1 class="title">{{ strtoupper($report['title']) }}</h1>
<div class="subtitle">
    @if (in_array('date', $report['filters']))Period: {{ $filters['from']->format('d/m/Y') }} – {{ $filters['to']->format('d/m/Y') }}@endif
    @if ($filters['status']) · Status: {{ \App\Models\Order::STATUSES[$filters['status']] }}@endif
    @if (! empty($report['note'])) · {{ $report['note'] }}@endif
</div>
<table class="items">
    <thead><tr>@foreach ($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse ($report['rows'] as $row)
        <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($report['columns']) }}" class="c muted">No data for the selected filters.</td></tr>
    @endforelse
    @if (! empty($report['totals']))
        <tr>@foreach ($report['totals'] as $t)<td class="b" style="background:#eef2f9">{{ $t }}</td>@endforeach</tr>
    @endif
    </tbody>
</table>
</body></html>
