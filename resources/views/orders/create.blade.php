@extends('layouts.app')
@section('title', 'New order')

@section('content')
<div class="page-head">
    <div>
        <h1>Create new order</h1>
        <p class="sub">Select catalog products, choose or add a customer, and optionally apply a coupon code.</p>
    </div>
    <a class="btn btn-ghost" href="{{ route('orders.index') }}">Back to orders</a>
</div>

@if ($products->isEmpty())
    <div class="card">
        <div class="empty">
            <h3>Your product catalog is empty</h3>
            <p>Add at least one product before creating an order.</p>
            @can('products')
                <a class="btn" href="{{ route('products.create') }}">Add product</a>
            @endcan
        </div>
    </div>
@else
<form method="POST" action="{{ route('orders.store') }}" data-order-builder data-validate-url="{{ route('coupons.validate') }}">
    @csrf
    <div class="grid grid-main">
        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <h2>1. Order items</h2>
                    <button type="button" class="btn btn-secondary btn-sm" data-add-item>+ Add item</button>
                </div>
                <div data-order-items>
                    <div class="order-line row mb" data-order-line>
                        <select name="items[0][product_id]" data-line-product style="flex:2;min-width:200px" required>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}" data-price="{{ $p->price }}" data-stock="{{ $p->stock }}">
                                    {{ $p->name }} — ৳{{ number_format($p->price) }} (Stock: {{ $p->stock }})
                                </option>
                            @endforeach
                        </select>
                        <input type="number" name="items[0][quantity]" value="1" min="1" max="999" data-line-qty style="width:90px" required>
                        <span class="nowrap" data-line-total style="min-width:85px;font-weight:700">৳0</span>
                        <button type="button" class="btn btn-ghost btn-sm" data-remove-item>✕</button>
                    </div>
                </div>
            </div>

            <div class="card">
                <h2>2. Customer details</h2>
                @if ($customers->isNotEmpty())
                    <div class="field">
                        <label for="o_customer_id">Existing customer <span class="muted">(or leave blank to create new below)</span></label>
                        <select id="o_customer_id" name="customer_id" data-existing-customer>
                            <option value="">-- New customer --</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}" @selected((string) old('customer_id') === (string) $c->id)>{{ $c->name }} ({{ $c->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="form-grid" data-new-customer-fields>
                    <div class="field"><label for="c_name">Customer name</label><input id="c_name" type="text" name="customer_name" value="{{ old('customer_name') }}" placeholder="Nusrat Jahan"></div>
                    <div class="field"><label for="c_phone">Phone number</label><input id="c_phone" type="tel" name="customer_phone" value="{{ old('customer_phone') }}" placeholder="01712345678"></div>
                    <div class="field"><label for="c_city">City / District</label><input id="c_city" type="text" name="customer_city" value="{{ old('customer_city') }}" placeholder="Dhaka"></div>
                    <div class="field"><label for="c_email">Email <span class="muted">(optional)</span></label><input id="c_email" type="email" name="customer_email" value="{{ old('customer_email') }}"></div>
                    <div class="field full"><label for="c_addr">Delivery address</label><input id="c_addr" type="text" name="customer_address" value="{{ old('customer_address') }}" placeholder="House 14, Road 9, Mirpur DOHS"></div>
                </div>
                <div class="field">
                    <label for="o_notes">Order notes <span class="muted">(optional)</span></label>
                    <textarea id="o_notes" name="notes" style="min-height:65px" placeholder="Size L, call before delivery">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        <div class="card" style="height:fit-content">
            <h2>3. Summary &amp; coupon</h2>
            <div class="field">
                <label for="o_delivery">Delivery fee (BDT ৳)</label>
                <input id="o_delivery" type="number" name="delivery_fee" min="0" value="{{ old('delivery_fee', 80) }}" data-delivery-fee>
            </div>
            <div class="field">
                <label for="o_coupon">Coupon code <span class="muted">(optional)</span></label>
                <div class="row" style="flex-wrap:nowrap">
                    <input id="o_coupon" type="text" name="coupon_code" value="{{ old('coupon_code') }}" placeholder="EID15" style="text-transform:uppercase" data-coupon-input>
                    <button type="button" class="btn btn-secondary btn-sm" data-check-coupon>Apply</button>
                </div>
                <div class="small mt" data-coupon-feedback></div>
                @if ($coupons->isNotEmpty())
                    <p class="help">Active codes: {{ $coupons->pluck('code')->implode(', ') }}</p>
                @endif
            </div>
            <hr>
            <div class="summary-row"><span>Subtotal</span><strong data-sum-subtotal>৳0</strong></div>
            <div class="summary-row"><span>Discount</span><strong data-sum-discount>-৳0</strong></div>
            <div class="summary-row"><span>Delivery</span><strong data-sum-delivery>৳80</strong></div>
            <div class="summary-row total"><span>Total</span><span data-sum-total>৳80</span></div>
            <button class="btn block" type="submit">Create order</button>
        </div>
    </div>
</form>
@endif
@endsection
