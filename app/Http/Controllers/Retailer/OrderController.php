<?php

namespace App\Http\Controllers\Retailer;

use App\Models\Order;
use App\Models\Product;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends RetailerController
{
    public function __construct(protected OrderService $orders, protected CartService $cart) {}

    public function index(Request $request): View
    {
        $query = $this->retailer()->orders()->withSum('items as requested', 'requested_qty');
        if (array_key_exists((string) $request->query('status'), Order::STATUSES)) {
            $query->where('status', $request->query('status'));
        }
        if ($search = trim((string) $request->query('search'))) {
            $query->where('order_number', 'like', '%'.addcslashes($search, '%_\\').'%');
        }

        return view('retailer.orders.index', ['orders' => $query->latest('order_date')->paginate(15)->withQueryString()]);
    }

    /** Order review step. Issues a one-time idempotency token for the submit form. */
    public function review(Request $request): View|RedirectResponse
    {
        $retailer = $this->retailer();
        $summary = $this->cart->summary($retailer);
        if ($summary['product_types'] === 0) {
            return redirect()->route('retailer.cart.index')->with('info', 'Your cart is empty.');
        }
        $token = (string) Str::uuid();
        $request->session()->put('checkout_token', $token);

        return view('retailer.checkout', ['summary' => $summary, 'retailer' => $retailer, 'token' => $token]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Please confirm that the order details are correct.']);

        try {
            $order = $this->orders->placeFromCart($this->retailer(), $data['idempotency_key'], $data['remarks'] ?? null, $data['delivery_address']);
        } catch (ValidationException $e) {
            return redirect()->route('retailer.cart.index')->withErrors($e->errors())->with('error', 'Your order could not be placed. Please review the highlighted items.');
        }
        $request->session()->forget('checkout_token');

        return redirect()->route('retailer.orders.confirmation', $order);
    }

    public function confirmation(Order $order): View
    {
        $this->authorize('view', $order);

        return view('retailer.orders.confirmation', ['order' => $order->load('items')]);
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);
        $order->load(['items', 'statusLogs']);

        return view('retailer.orders.show', ['order' => $order]);
    }

    public function pdf(Request $request, Order $order, PdfService $pdf): Response
    {
        $this->authorize('view', $order);
        $document = $pdf->order($order);
        $name = PdfService::fileName($order->order_number);

        return $request->boolean('download') ? $document->download($name) : $document->stream($name);
    }

    public function respond(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('respond', $order);
        $data = $request->validate(['decision' => ['required', 'in:accept,decline'], 'remarks' => ['nullable', 'string', 'max:500']]);
        $this->orders->respondToModification($order, $this->retailer(), $data['decision'] === 'accept', $data['remarks'] ?? null);

        return back()->with('success', $data['decision'] === 'accept'
            ? 'Thank you. The modified order is confirmed.'
            : 'The modified order has been declined and cancelled.');
    }

    /** Add the products of a previous order to the cart again. */
    public function reorder(Order $order): RedirectResponse
    {
        $this->authorize('reorder', $order);
        $retailer = $this->retailer();
        $added = 0;
        $skipped = [];
        foreach ($order->items as $item) {
            $product = $item->product_id ? Product::visibleToRetailers()->find($item->product_id) : null;
            if (! $product) {
                $skipped[] = "{$item->product_name} (no longer available)";

                continue;
            }
            $qty = min(max($item->requested_qty, $product->min_order_qty), $product->maxOrderQty());
            try {
                $this->cart->setQuantity($retailer, $product, $qty);
                $added++;
            } catch (ValidationException $e) {
                $skipped[] = collect($e->errors())->flatten()->first();
            }
        }

        $redirect = redirect()->route('retailer.cart.index');
        if ($added) {
            $redirect->with('success', "{$added} product(s) from {$order->order_number} added to your cart.");
        }
        if ($skipped) {
            $redirect->with('warning_list', $skipped);
        }

        return $added ? $redirect : $redirect->with('error', 'None of the products from this order can be ordered right now.');
    }
}
