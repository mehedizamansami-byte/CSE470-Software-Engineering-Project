@extends('layouts.app')
@section('title', 'Order '.$order->order_no)

@section('content')
<div class="page-head">
    <div>
        <h1>Order {{ $order->order_no }}</h1>
        <p class="sub">Placed {{ $order->created_at->format('d M Y, h:i A') }} · <span class="badge badge-{{ $order->statusColor() }}">{{ $order->statusLabel() }}</span></p>
    </div>
    <div class="row">
        <a class="btn btn-secondary" href="{{ route('orders.invoice', $order) }}">Printable invoice</a>
        <a class="btn" href="{{ route('orders.invoice.pdf', $order) }}"><x-icon name="download"/> Download PDF invoice</a>
    </div>
</div>

<div class="grid grid-main">
    <div class="stack">
        <div class="card">
            <h2>Order items</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Product</th><th class="right">Unit price</th><th class="right">Qty</th><th class="right">Line total</th></tr></thead>
                    <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td><strong>{{ $item->product_name }}</strong></td>
                            <td class="right">৳{{ number_format($item->unit_price) }}</td>
                            <td class="right">{{ $item->quantity }}</td>
                            <td class="right"><strong>৳{{ number_format($item->line_total) }}</strong></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div style="max-width:300px;margin-left:auto" class="mt">
                <div class="summary-row"><span>Subtotal</span><span>৳{{ number_format($order->subtotal) }}</span></div>
                @if ($order->discount_amount > 0)
                    <div class="summary-row"><span>Discount {{ $order->coupon ? '('.$order->coupon->code.')' : '' }}</span><span>-৳{{ number_format($order->discount_amount) }}</span></div>
                @endif
                <div class="summary-row"><span>Delivery fee</span><span>৳{{ number_format($order->delivery_fee) }}</span></div>
                <div class="summary-row total"><span>Total</span><span>৳{{ number_format($order->total) }}</span></div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h2>Confirm via Messenger / WhatsApp</h2>
                <div class="row">
                    <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $confirmMsg }}">Copy message</button>
                    @if ($waUrl)
                        <a class="btn btn-sm" href="{{ $waUrl }}" target="_blank" rel="noopener">Open in WhatsApp</a>
                    @endif
                </div>
            </div>
            <p class="small muted">Send this ready-made confirmation message to your customer on Facebook Messenger or WhatsApp.</p>
            <pre class="code" style="display:block;white-space:pre-wrap;padding:14px;margin:0;line-height:1.55">{{ $confirmMsg }}</pre>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <h2>Update order status</h2>
            <form method="POST" action="{{ route('orders.status', $order) }}">
                @csrf @method('PUT')
                <div class="field">
                    <label for="o_status">Status</label>
                    <select id="o_status" name="status">
                        @foreach (\App\Models\Order::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="actions"><button class="btn" type="submit" style="width:100%">Save status</button></div>
            </form>
        </div>

        <div class="card">
            <h2>Customer</h2>
            <p><strong><a href="{{ route('customers.show', $order->customer) }}">{{ $order->customer->name }}</a></strong></p>
            <p class="small muted">📞 {{ $order->customer->phone }}@if($order->customer->email)<br>✉️ {{ $order->customer->email }}@endif</p>
            @if ($order->customer->address || $order->customer->city)
                <p class="small">📍 {{ $order->customer->address }}@if($order->customer->city), {{ $order->customer->city }}@endif</p>
            @endif
            @if ($order->notes)
                <hr>
                <p class="small"><strong>Notes:</strong> {{ $order->notes }}</p>
            @endif
        </div>

        <div class="card">
            <form method="POST" action="{{ route('orders.destroy', $order) }}" data-confirm="Delete order {{ $order->order_no }} permanently?">
                @csrf @method('DELETE')
                <button class="btn btn-danger btn-sm" type="submit">Delete order</button>
            </form>
        </div>
    </div>
</div>
@endsection
