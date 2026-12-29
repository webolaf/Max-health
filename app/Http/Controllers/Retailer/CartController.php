<?php

namespace App\Http\Controllers\Retailer;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Persistent database cart. Every endpoint is scoped to the signed-in retailer's own cart. */
class CartController extends RetailerController
{
    public function __construct(protected CartService $cart) {}

    public function index(): View
    {
        return view('retailer.cart', ['summary' => $this->cart->summary($this->retailer())]);
    }

    public function summary(): JsonResponse
    {
        return response()->json($this->payload());
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);
        $product = Product::visibleToRetailers()->find($data['product_id']);
        if (! $product) {
            throw ValidationException::withMessages(['product_id' => 'This product is not available.']);
        }
        $item = $this->cart->add($this->retailer(), $product, (int) $data['quantity']);

        return $this->respond($request, "{$product->name} added to cart ({$item->quantity} {$product->order_unit}).", ['product_quantity' => $item->quantity]);
    }

    public function update(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:100000']]);
        $item = $this->cart->setQuantity($this->retailer(), $product, (int) $data['quantity']);

        return $this->respond($request, $item ? 'Quantity updated.' : "{$product->name} removed from cart.", ['product_quantity' => $item?->quantity ?? 0]);
    }

    public function remove(Request $request, int $product): JsonResponse|RedirectResponse
    {
        $this->cart->remove($this->retailer(), $product);

        return $this->respond($request, 'Product removed from cart.', ['product_quantity' => 0]);
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $this->cart->clear($this->retailer());

        return $this->respond($request, 'Your cart has been cleared.');
    }

    public function remarks(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['remarks' => ['nullable', 'string', 'max:1000']]);
        $this->cart->cartFor($this->retailer())->update(['remarks' => $data['remarks']]);

        return $this->respond($request, 'Order remarks saved.');
    }

    protected function respond(Request $request, string $message, array $extra = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message] + $extra + $this->payload());
        }

        return back()->with('success', $message);
    }

    protected function payload(): array
    {
        $s = $this->cart->summary($this->retailer());

        return [
            'count' => $s['product_types'],
            'by_unit' => collect($s['by_unit'])->map(fn ($q, $u) => $q.' '.ucfirst($u).($q == 1 ? '' : 's'))->values(),
            'has_errors' => $s['has_errors'],
            'total' => $s['show_prices'] ? inr($s['total']) : null,
            'lines' => $s['lines']->mapWithKeys(fn ($l) => [$l->item->product_id => [
                'quantity' => $l->quantity,
                'free_qty' => $l->free_qty,
                'error' => $l->error,
                'amount' => $l->amount !== null ? inr($l->amount) : null,
            ]]),
        ];
    }
}
