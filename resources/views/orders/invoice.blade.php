@extends('layouts.app')
@section('title', 'Invoice '.$order->order_no)

@section('content')
<div class="page-head no-print">
    <div>
        <h1>Order Invoice {{ $order->order_no }}</h1>
        <p class="sub">Printable receipt or download as PDF.</p>
    </div>
    <div class="row">
        <button type="button" class="btn btn-secondary" onclick="window.print()">Print</button>
        <a class="btn" href="{{ route('orders.invoice.pdf', $order) }}"><x-icon name="download"/> Download PDF</a>
        <a class="btn btn-ghost" href="{{ route('orders.show', $order) }}">Back to order</a>
    </div>
</div>

<div class="card invoice">
    <div class="inv-head">
        <div>
            <h1 style="color:var(--brand)">{{ $order->seller->shop?->name ?? $order->seller->name }}</h1>
            <p class="muted small">{{ $order->seller->shop?->address ?? 'Dhaka, Bangladesh' }}@if($order->seller->shop?->phone)<br>{{ $order->seller->shop->phone }}@endif</p>
        </div>
        <div class="right">
            <h2>ORDER INVOICE</h2>
            <div class="small muted">{{ $order->order_no }}<br>{{ $order->created_at->format('d M Y, h:i A') }}</div>
            <div class="mt"><span class="badge badge-{{ $order->statusColor() }}">{{ strtoupper($order->statusLabel()) }}</span></div>
        </div>
    </div>
    <hr>
    <div>
        <div class="small muted">Billed &amp; delivered to</div>
        <strong>{{ $order->customer->name }}</strong> · {{ $order->customer->phone }}<br>
        <span class="small muted">{{ $order->customer->address }} {{ $order->customer->city }}</span>
    </div>
    <div class="table-wrap mt">
        <table>
            <thead><tr><th>Item</th><th class="right">Price</th><th class="right">Qty</th><th class="right">Total</th></tr></thead>
            <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td class="right">৳{{ number_format($item->unit_price) }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">৳{{ number_format($item->line_total) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div style="max-width:280px;margin-left:auto" class="mt">
        <div class="summary-row"><span>Subtotal</span><span>৳{{ number_format($order->subtotal) }}</span></div>
        @if ($order->discount_amount > 0)
            <div class="summary-row"><span>Discount {{ $order->coupon ? '('.$order->coupon->code.')' : '' }}</span><span>-৳{{ number_format($order->discount_amount) }}</span></div>
        @endif
        <div class="summary-row"><span>Delivery</span><span>৳{{ number_format($order->delivery_fee) }}</span></div>
        <div class="summary-row total"><span>Total Payable</span><span>৳{{ number_format($order->total) }}</span></div>
    </div>
</div>
@endsection
