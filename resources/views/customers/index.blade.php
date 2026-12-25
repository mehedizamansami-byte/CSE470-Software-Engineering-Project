@extends('layouts.app')
@section('title', __('ui.pages.customers_title'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('ui.pages.customers_title') }}</h1>
        <p class="sub">Keep track of buyer phone numbers, addresses, and order history.</p>
    </div>
    <a class="btn" href="{{ route('orders.create') }}"><x-icon name="plus"/> New order</a>
</div>

<div class="grid grid-main">
    <div class="card">
        <div class="card-head">
            <h2>Customer directory</h2>
            <form method="GET" action="{{ route('customers.index') }}" class="row">
                <input type="text" name="q" value="{{ $search }}" placeholder="Search name, phone, city..." style="width:200px;padding:7px 10px">
                <button class="btn btn-secondary btn-sm" type="submit">Search</button>
            </form>
        </div>

        @if ($customers->isEmpty())
            <div class="empty"><h3>No customers yet</h3><p>Add a customer on the right or create an order.</p></div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Name</th><th>Phone</th><th>City</th><th>Orders</th><th>Total spent</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($customers as $c)
                        <tr>
                            <td><strong><a href="{{ route('customers.show', $c) }}">{{ $c->name }}</a></strong></td>
                            <td>{{ $c->phone }}</td>
                            <td>{{ $c->city ?: '—' }}</td>
                            <td>{{ $c->orders_count }}</td>
                            <td class="nowrap"><strong>৳{{ number_format((int) $c->total_spent) }}</strong></td>
                            <td><a class="btn btn-secondary btn-sm" href="{{ route('customers.show', $c) }}">View</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt">{{ $customers->links('partials.pagination') }}</div>
        @endif
    </div>

    <div class="card" style="height:fit-content">
        <h2>Add customer</h2>
        <form method="POST" action="{{ route('customers.store') }}">
            @csrf
            <div class="field"><label for="nc_name">Full name</label><input id="nc_name" type="text" name="name" required></div>
            <div class="field"><label for="nc_phone">Phone</label><input id="nc_phone" type="tel" name="phone" required placeholder="01712345678"></div>
            <div class="field"><label for="nc_email">Email <span class="muted">(optional)</span></label><input id="nc_email" type="email" name="email"></div>
            <div class="field"><label for="nc_city">City</label><input id="nc_city" type="text" name="city" placeholder="Dhaka"></div>
            <div class="field"><label for="nc_addr">Address</label><input id="nc_addr" type="text" name="address"></div>
            <div class="field"><label for="nc_notes">Notes</label><textarea id="nc_notes" name="notes" style="min-height:65px"></textarea></div>
            <div class="actions"><button class="btn" type="submit" style="width:100%">Save customer</button></div>
        </form>
    </div>
</div>
@endsection
