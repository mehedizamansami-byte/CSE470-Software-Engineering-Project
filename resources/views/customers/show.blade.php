@extends('layouts.app')
@section('title', $customer->name)

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $customer->name }}</h1>
        <p class="sub">{{ $customer->phone }} · {{ $orders->count() }} order(s) · Total spent ৳{{ number_format($totalSpent) }}</p>
    </div>
    <a class="btn btn-ghost" href="{{ route('customers.index') }}">Back to customers</a>
</div>

<div class="grid grid-main">
    <div class="card">
        <h2>Order history</h2>
        @if ($orders->isEmpty())
            <p class="muted">No orders from this customer yet.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Order #</th><th>Items</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    @foreach ($orders as $o)
                        <tr>
                            <td><a href="{{ route('orders.show', $o) }}"><strong>{{ $o->order_no }}</strong></a></td>
                            <td>{{ $o->items_count }}</td>
                            <td>৳{{ number_format($o->total) }}</td>
                            <td><span class="badge badge-{{ $o->statusColor() }}">{{ $o->statusLabel() }}</span></td>
                            <td class="small muted">{{ $o->created_at->format('d M Y') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Edit customer</h2>
        <form method="POST" action="{{ route('customers.update', $customer) }}">
            @csrf @method('PUT')
            <div class="field"><label>Name</label><input type="text" name="name" value="{{ old('name', $customer->name) }}" required></div>
            <div class="field"><label>Phone</label><input type="tel" name="phone" value="{{ old('phone', $customer->phone) }}" required></div>
            <div class="field"><label>Email</label><input type="email" name="email" value="{{ old('email', $customer->email) }}"></div>
            <div class="field"><label>City</label><input type="text" name="city" value="{{ old('city', $customer->city) }}"></div>
            <div class="field"><label>Address</label><input type="text" name="address" value="{{ old('address', $customer->address) }}"></div>
            <div class="field"><label>Notes</label><textarea name="notes" style="min-height:65px">{{ old('notes', $customer->notes) }}</textarea></div>
            <div class="actions">
                <button class="btn" type="submit">Update</button>
            </div>
        </form>
        @if ($orders->isEmpty())
            <hr>
            <form method="POST" action="{{ route('customers.destroy', $customer) }}" data-confirm="Delete this customer?">
                @csrf @method('DELETE')
                <button class="btn btn-danger btn-sm" type="submit">Delete customer</button>
            </form>
        @endif
    </div>
</div>
@endsection
