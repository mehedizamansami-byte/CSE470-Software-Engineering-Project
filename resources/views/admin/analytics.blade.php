@extends('layouts.app')
@section('title', 'Admin — Platform analytics')

@section('content')
<div class="page-head">
    <div>
        <h1>Platform analytics</h1>
        <p class="sub">Platform-wide users, subscriptions, simulated revenue, seller GMV, AI usage, marketplace, and support metrics.</p>
    </div>
    <div class="row">
        <a class="btn btn-secondary" href="{{ route('admin.plans') }}">Pricing tiers</a>
        <a class="btn btn-secondary" href="{{ route('admin.disputes') }}">Disputes ({{ $openDisputes }})</a>
    </div>
</div>

<div class="grid grid-4">
    <div class="card stat">
        <span class="label">Total users</span>
        <span class="value">{{ $totalUsers }}</span>
        <span class="hint">{{ $activeUsers }} active · {{ $suspendedUsers }} suspended</span>
    </div>
    <div class="card stat">
        <span class="label">Platform revenue</span>
        <span class="value">৳{{ number_format($platformRevenue) }}</span>
        <span class="hint">{{ $paidPayments }} paid invoice(s)</span>
    </div>
    <div class="card stat">
        <span class="label">Seller GMV</span>
        <span class="value">৳{{ number_format($sellerGmv) }}</span>
        <span class="hint">{{ $totalOrders }} orders · {{ $totalProducts }} products</span>
    </div>
    <div class="card stat">
        <span class="label">AI credits used</span>
        <span class="value">{{ number_format($creditsSpent) }}</span>
        <span class="hint">{{ $totalBrandKits }} kits · {{ $totalPosts }} posts</span>
    </div>
</div>

<div class="grid grid-2 mt">
    <div class="card">
        <h2>Users by role</h2>
        <ul class="list">
            @foreach (\App\Models\User::ROLES as $r)
                <li><span>{{ ucfirst($r) }}s</span><strong>{{ $roleCounts[$r] ?? 0 }}</strong></li>
            @endforeach
        </ul>
    </div>

    <div class="card">
        <h2>Active subscriptions by tier</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Plan</th><th class="right">Monthly price</th><th class="right">Active sellers</th></tr></thead>
                <tbody>
                @foreach ($planBreakdown as $row)
                    <tr>
                        <td><strong>{{ $row['name'] }}</strong></td>
                        <td class="right">৳{{ number_format($row['price']) }}</td>
                        <td class="right"><strong>{{ $row['active_count'] }}</strong></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid grid-2 mt">
    <div class="card">
        <h2>Marketplace health</h2>
        <ul class="list">
            <li><span>Total design jobs</span><strong>{{ $totalJobs }}</strong></li>
            <li><span>Approved deliveries</span><strong>{{ $approvedJobs }}</strong></li>
            <li><span>Open / active disputes</span><strong class="{{ $openDisputes ? 'error' : '' }}">{{ $openDisputes }}</strong></li>
        </ul>
        <div class="actions"><a class="btn btn-secondary btn-sm" href="{{ route('admin.disputes') }}">Manage disputes</a></div>
    </div>

    <div class="card">
        <h2>Support overview</h2>
        <ul class="list">
            <li><span>Open / in-progress tickets</span><strong>{{ $openTickets }}</strong></li>
            <li><span>Average satisfaction rating</span><strong>{{ $avgTicketRating !== null ? '★ '.$avgTicketRating.' / 5' : 'No ratings yet' }}</strong></li>
        </ul>
        <div class="actions"><a class="btn btn-secondary btn-sm" href="{{ route('admin.tickets') }}">Open ticket queue</a></div>
    </div>
</div>
@endsection
