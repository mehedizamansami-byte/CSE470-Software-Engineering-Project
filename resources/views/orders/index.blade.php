@extends('layouts.app')
@section('title', __('ui.pages.orders_title'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('ui.pages.orders_title') }}</h1>
        <p class="sub">Create orders from your catalog, update delivery statuses, export PDF invoices, and confirm via Messenger/WhatsApp.</p>
    </div>
    <a class="btn" href="{{ route('orders.create') }}"><x-icon name="plus"/> New order</a>
</div>

<div class="grid grid-4 mb">
    <div class="card stat"><span class="label">Total orders</span><span class="value">{{ $counts['all'] }}</span></div>
    <div class="card stat"><span class="label">Pending</span><span class="value">{{ $counts['pending'] }}</span></div>
    <div class="card stat"><span class="label">Delivered</span><span class="value">{{ $counts['delivered'] }}</span></div>
    <div class="card stat"><span class="label">Net revenue</span><span class="value">৳{{ number_format($revenue) }}</span></div>
</div>

<div class="card">
    <div class="tabs">
        <a class="tab {{ ! $status ? 'active' : '' }}" href="{{ route('orders.index') }}">All <span class="n">{{ $counts['all'] }}</span></a>
        @foreach (\App\Models\Order::STATUSES as $key => $label)
            <a class="tab {{ $status === $key ? 'active' : '' }}" href="{{ route('orders.index', ['status' => $key]) }}">{{ $label }} <span class="n">{{ $counts[$key] }}</span></a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('orders.index') }}" class="row mb">
        @if ($status) <input type="hidden" name="status" value="{{ $status }}"> @endif
        <input type="text" name="q" value="{{ $search }}" placeholder="Search order #, customer name or phone..." style="max-width:300px;padding:7px 10px">
        <button class="btn btn-secondary btn-sm" type="submit">Search</button>
    </form>

    @if ($orders->isEmpty())
        <div class="empty">
            <h3>No orders found</h3>
            <p>Create your first customer order from products in your catalog.</p>
            <a class="btn" href="{{ route('orders.create') }}">Create order</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Order #</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr></thead>
                <tbody>
                @foreach ($orders as $o)
                    <tr>
                        <td><strong><a href="{{ route('orders.show', $o) }}">{{ $o->order_no }}</a></strong></td>
                        <td>
                            <strong>{{ $o->customer->name }}</strong>
                            <div class="small muted">{{ $o->customer->phone }}</div>
                        </td>
                        <td>{{ $o->items_count }}</td>
                        <td class="nowrap">
                            <strong>৳{{ number_format($o->total) }}</strong>
                            @if ($o->discount_amount > 0) <div class="small muted">-৳{{ number_format($o->discount_amount) }} ({{ $o->coupon?->code ?? 'coupon' }})</div> @endif
                        </td>
                        <td><span class="badge badge-{{ $o->statusColor() }}">{{ $o->statusLabel() }}</span></td>
                        <td class="small muted nowrap">{{ $o->created_at->format('d M Y') }}</td>
                        <td class="nowrap">
                            <a class="btn btn-secondary btn-sm" href="{{ route('orders.show', $o) }}">Open</a>
                            <a class="btn btn-secondary btn-sm" href="{{ route('orders.invoice.pdf', $o) }}">PDF</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt">{{ $orders->links('partials.pagination') }}</div>
    @endif
</div>
@endsection
