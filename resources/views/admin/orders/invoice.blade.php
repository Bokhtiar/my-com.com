@php $symbol = config('shop.currency_symbol'); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->order_number }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 14mm; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } .sheet { box-shadow: none !important; border: 0 !important; padding: 0 !important; } }
    </style>
</head>
<body class="bg-canvas py-8 print:py-0">
    <div class="no-print mx-auto mb-4 flex max-w-3xl justify-end gap-2 px-4">
        <x-button variant="outline" href="{{ route('admin.orders.show', $order) }}">Back</x-button>
        <x-button onclick="window.print()"><x-icon name="receipt" class="size-4" /> Print</x-button>
    </div>

    <div class="sheet mx-auto max-w-3xl rounded-card border border-line/70 bg-white p-10 shadow-soft">
        <div class="flex items-start justify-between gap-6">
            <div>
                <p class="flex items-center gap-3 text-2xl font-extrabold">
                    @if ($currentStore?->setting('logo'))<x-store-logo class="size-10 rounded-lg" />@endif
                    {{ config('shop.name') }}
                </p>
                <p class="mt-1 text-sm text-muted">
                    {{ config('shop.contact.address') }}
                    @if (config('shop.contact.address'))<br>@endif
                    {{ collect([config('shop.contact.phone'), config('shop.contact.email')])->filter()->implode(' · ') }}
                </p>
            </div>
            <div class="text-right">
                <p class="text-3xl font-bold tracking-tight text-primary-700">INVOICE</p>
                <p class="mt-1 text-sm font-semibold">{{ $order->order_number }}</p>
                <p class="text-sm text-muted">{{ $order->created_at->format('d M Y') }}</p>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-2 gap-6 rounded-xl bg-canvas p-5 text-sm">
            <div>
                <p class="text-xs font-semibold tracking-wide text-muted uppercase">Bill & ship to</p>
                <p class="mt-1 font-semibold">{{ $order->customer_name }}</p>
                <p>{{ $order->phone }}</p>
                <p>{{ $order->address }}, {{ $order->city }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs font-semibold tracking-wide text-muted uppercase">Payment</p>
                <p class="mt-1 font-semibold">{{ $order->payment_method === 'cod' ? 'Cash on Delivery' : strtoupper($order->payment_method) }}</p>
                <p>Status: {{ ucfirst($order->payment_status) }}</p>
                <p>Order: {{ $order->status->label() }}</p>
            </div>
        </div>

        <table class="mt-8 w-full text-left text-sm">
            <thead class="border-b-2 border-ink text-xs tracking-wide uppercase">
                <tr><th class="py-2">#</th><th class="py-2">Item</th><th class="py-2 text-right">Price</th><th class="py-2 text-right">Qty</th><th class="py-2 text-right">Amount</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($order->items as $item)
                    <tr>
                        <td class="py-2.5 text-muted">{{ $loop->iteration }}</td>
                        <td class="py-2.5">
                            {{ $item->product_name }}
                            @if ($item->variant)<span class="block text-xs text-muted">{{ collect($item->variant)->map(fn ($v, $k) => ucfirst($k).": $v")->implode(' · ') }}</span>@endif
                        </td>
                        <td class="py-2.5 text-right">{{ $symbol }}{{ number_format($item->unit_price, 2) }}</td>
                        <td class="py-2.5 text-right">{{ $item->quantity }}</td>
                        <td class="py-2.5 text-right font-medium">{{ $symbol }}{{ number_format($item->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4 ml-auto w-64 space-y-1.5 text-sm">
            <div class="flex justify-between"><span class="text-muted">Subtotal</span><span>{{ $symbol }}{{ number_format($order->subtotal, 2) }}</span></div>
            <div class="flex justify-between"><span class="text-muted">Delivery</span><span>{{ $symbol }}{{ number_format($order->delivery_charge, 2) }}</span></div>
            <div class="flex justify-between border-t-2 border-ink pt-2 text-base font-bold"><span>Total</span><span>{{ $symbol }}{{ number_format($order->total, 2) }}</span></div>
        </div>

        @if ($order->note)
            <p class="mt-8 text-sm"><span class="font-semibold">Note:</span> {{ $order->note }}</p>
        @endif
        <p class="mt-12 text-center text-xs text-muted">Thank you for shopping with {{ config('shop.name') }}!</p>
    </div>
</body>
</html>
