<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Order;
use App\Models\Retailer;
use App\Services\OrderService;
use App\Services\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orders) {}

    public function index(Request $request): View
    {
        return view('admin.orders.index', [
            'orders' => $this->filtered($request)->paginate(25)->withQueryString(),
            'retailers' => Retailer::withTrashed()->orderBy('store_name')->get(['id', 'store_name', 'retailer_code']),
            'companies' => Company::ordered()->get(['id', 'name']),
            'cities' => Order::query()->distinct()->whereNotNull('city')->orderBy('city')->pluck('city'),
            'statusCounts' => Order::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['items.product', 'statusLogs.user', 'revisions.user', 'revisions.item', 'retailer.user']);

        return view('admin.orders.show', [
            'order' => $order,
            'actions' => OrderService::ADMIN_ACTIONS[$order->status] ?? [],
            'canModify' => in_array($order->status, OrderService::MODIFIABLE, true),
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(OrderService::ADMIN_ACTIONS[$order->status] ?? [])],
            'remarks' => [Rule::requiredIf(in_array($request->input('status'), ['rejected', 'cancelled'], true)), 'nullable', 'string', 'max:1000'],
        ], [
            'status.in' => 'That status change is not allowed for this order.',
            'remarks.required' => 'Please give a reason for rejecting or cancelling the order.',
        ]);
        $this->orders->transition($order, $data['status'], $request->user(), $data['remarks'] ?? null);

        return back()->with('success', 'Order status updated to '.Order::STATUSES[$data['status']].'. The retailer has been notified.');
    }

    public function modify(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['required', 'integer', 'min:0', 'max:1000000'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);
        $order = $this->orders->modify($order, array_map('intval', $data['quantities']), $request->user(), $data['remarks'] ?? null);

        return back()->with('success', $order->status === 'awaiting_retailer_confirmation'
            ? 'Quantities updated. The retailer has been asked to confirm the modified order.'
            : 'Order confirmed with the requested quantities.');
    }

    public function pdf(Request $request, Order $order, PdfService $pdf): Response
    {
        $this->authorize('view', $order);
        $document = $pdf->order($order);
        $name = PdfService::fileName($order->order_number);

        return $request->boolean('download') ? $document->download($name) : $document->stream($name);
    }

    public function export(Order $order): BinaryFileResponse
    {
        $order->load('items');
        $rows = $order->items->values()->map(fn ($i, $k) => [
            $k + 1, $i->sku, $i->product_name, $i->company_name, $i->pack_size, ucfirst($i->order_unit),
            $i->requested_qty, $i->confirmed_qty, $i->free_qty, $i->scheme_text,
        ])->all();

        return Excel::download(new ArrayExport(
            ['Sl.', 'SKU', 'Product', 'Company', 'Pack', 'Unit', 'Requested Qty', 'Confirmed Qty', 'Free Qty', 'Scheme'],
            $rows, 'Order'
        ), PdfService::fileName($order->order_number).'.xlsx');
    }

    public function exportList(Request $request): BinaryFileResponse
    {
        $rows = $this->filtered($request)->get()->map(fn (Order $o) => [
            $o->order_number, fmt_datetime($o->order_date), $o->retailer_code, $o->store_name, $o->mobile, $o->city,
            $o->total_items, $o->statusLabel(), $o->remarks, $o->admin_remarks,
        ])->all();

        return Excel::download(new ArrayExport(
            ['Order No.', 'Order Date', 'Retailer ID', 'Medical Store', 'Mobile', 'City', 'Product Types', 'Status', 'Retailer Remarks', 'Admin Remarks'],
            $rows, 'Orders'
        ), 'orders-'.now()->format('Ymd-His').'.xlsx');
    }

    protected function filtered(Request $request)
    {
        $query = Order::query()->with('retailer');
        if ($number = trim((string) $request->query('order_number'))) {
            $query->where('order_number', 'like', '%'.addcslashes($number, '%_\\').'%');
        }
        if ($from = $request->date('from')) {
            $query->where('order_date', '>=', $from->startOfDay());
        }
        if ($to = $request->date('to')) {
            $query->where('order_date', '<=', $to->endOfDay());
        }
        if (array_key_exists((string) $request->query('status'), Order::STATUSES)) {
            $query->where('status', $request->query('status'));
        }
        if ($retailer = $request->query('retailer')) {
            $query->where('retailer_id', (int) $retailer);
        }
        if ($city = $request->query('city')) {
            $query->where('city', $city);
        }
        if ($company = $request->query('company')) {
            $query->whereHas('items', fn ($q) => $q->where('company_id', (int) $company));
        }
        if ($product = trim((string) $request->query('product'))) {
            $like = '%'.addcslashes($product, '%_\\').'%';
            $query->whereHas('items', fn ($q) => $q->where('product_name', 'like', $like)->orWhere('sku', 'like', $like));
        }

        return $query->latest('order_date')->latest('id');
    }
}
