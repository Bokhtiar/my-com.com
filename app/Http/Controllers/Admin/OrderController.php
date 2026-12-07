<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\Admin\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request): View
    {
        return view('admin.orders.index', [
            'orders' => $this->orders->paginate($request->only(['q', 'status'])),
            'counts' => $this->orders->statusCounts(),
            'currentStatus' => OrderStatus::tryFrom((string) $request->query('status')),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $this->orders->forDetails($order),
            'allowedStatuses' => $this->orders->allowedStatuses($order),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $status = OrderStatus::from($request->validated('status'));
        $this->orders->changeStatus($order, $status, $request->user('admin'));

        return redirect()->route('admin.orders.show', $order)
            ->with('success', "Order {$order->order_number} is now {$status->label()}.");
    }

    public function invoice(Order $order): View
    {
        return view('admin.orders.invoice', ['order' => $order->load('items')]);
    }
}
