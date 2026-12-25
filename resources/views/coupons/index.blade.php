@extends('layouts.app')
@section('title', __('ui.pages.coupons_title'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('ui.pages.coupons_title') }}</h1>
        <p class="sub">Create percentage or fixed BDT codes with expiry dates, minimum order values, and usage limits, and track revenue per code.</p>
    </div>
    <a class="btn" href="{{ route('coupons.create') }}"><x-icon name="plus"/> New coupon</a>
</div>

<div class="grid grid-3 mb">
    <div class="card stat"><span class="label">Total redemptions</span><span class="value">{{ $totalRedemptions }}</span></div>
    <div class="card stat"><span class="label">Revenue via coupons</span><span class="value">৳{{ number_format($totalRevenue) }}</span></div>
    <div class="card stat"><span class="label">Total discounts given</span><span class="value">৳{{ number_format($totalDiscount) }}</span></div>
</div>

<div class="card">
    @if ($coupons->isEmpty())
        <div class="empty">
            <h3>No coupons created yet</h3>
            <p>Offer seasonal discount codes like <code>EID15</code> or <code>WELCOME100</code> to boost conversions.</p>
            <a class="btn" href="{{ route('coupons.create') }}">Create first coupon</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Code</th><th>Discount</th><th>Min order</th><th>Usage</th><th>Revenue</th><th>Expires</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                @foreach ($coupons as $c)
                    <tr>
                        <td><code style="font-weight:700">{{ $c->code }}</code></td>
                        <td><strong>{{ $c->valueLabel() }}</strong></td>
                        <td>৳{{ number_format($c->min_order_value) }}</td>
                        <td>{{ $c->used_count }} / {{ $c->usage_limit ?? '∞' }}</td>
                        <td class="nowrap">
                            <strong>৳{{ number_format((int) $c->total_revenue) }}</strong>
                            <div class="small muted">{{ $c->active_orders_count }} order(s)</div>
                        </td>
                        <td class="small muted nowrap">{{ $c->expires_at ? $c->expires_at->format('d M Y') : 'No expiry' }}</td>
                        <td>
                            @if (! $c->is_active) <span class="badge badge-gray">Inactive</span>
                            @elseif ($c->isExpired()) <span class="badge badge-red">Expired</span>
                            @elseif ($c->isExhausted()) <span class="badge badge-amber">Limit reached</span>
                            @else <span class="badge badge-green">Active</span> @endif
                        </td>
                        <td class="nowrap">
                            <a class="btn btn-secondary btn-sm" href="{{ route('coupons.edit', $c) }}">Edit</a>
                            <form method="POST" action="{{ route('coupons.destroy', $c) }}" class="inline" data-confirm="Delete coupon {{ $c->code }}?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
