<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\Concerns\RendersShopPages;
use App\Http\Requests\Customer\CheckoutRequest;
use App\Http\Requests\Customer\PlaceOrderRequest;
use App\Models\Order;
use App\Services\Customer\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    use RendersShopPages;

    public function __construct(private CheckoutService $checkout) {}

    /** Step 1: Begin checkout — delivery details form */
    public function index(Request $request): View
    {
        return $this->shopView('checkout.index', $this->checkout->begin($request->boolean('buy_now')));
    }

    public function saveDetails(CheckoutRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $buyNow = (bool) ($data['buy_now'] ?? false);
        unset($data['buy_now']);

        $this->checkout->saveDetails($data, $buyNow);

        return redirect()->route('checkout.confirm');
    }

    /** Step 2: Review + payment method */
    public function confirm(): View
    {
        return $this->shopView('checkout.confirm', [
            ...$this->checkout->review(),
            'paymentMethods' => PlaceOrderRequest::PAYMENT_METHODS,
        ]);
    }

    public function store(PlaceOrderRequest $request): RedirectResponse
    {
        $order = $this->checkout->placeOrder($request->validated('payment_method'));

        return redirect()->route('checkout.complete', $order)
            ->with('success', "Order {$order->order_number} placed successfully!");
    }

    public function complete(Order $order): View
    {
        abort_unless($this->checkout->canView($order), 404);

        return $this->shopView('checkout.complete', ['order' => $order->load('items')]);
    }
}
