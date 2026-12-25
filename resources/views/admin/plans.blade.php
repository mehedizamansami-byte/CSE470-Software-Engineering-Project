@extends('layouts.app')
@section('title', 'Admin — Subscription pricing tiers')

@section('content')
<div class="page-head">
    <div>
        <h1>Subscription pricing tiers</h1>
        <p class="sub">Adjust monthly BDT pricing, AI credit allowances, team/kit limits, and feature highlights shown on the Billing page.</p>
    </div>
</div>

<div class="grid grid-2">
    @foreach ($plans as $plan)
        <div class="card">
            <div class="card-head">
                <h2>{{ $plan->name }} <span class="muted small">({{ $plan->slug }})</span></h2>
                <span class="badge">৳{{ number_format($plan->price) }}/mo</span>
            </div>
            <form method="POST" action="{{ route('admin.plans.update', $plan) }}">
                @csrf @method('PUT')
                <div class="form-grid">
                    <div class="field"><label>Display name</label><input type="text" name="name" value="{{ $plan->name }}" required></div>
                    <div class="field"><label>Monthly price (BDT)</label><input type="number" name="price" min="0" value="{{ $plan->price }}" required></div>
                    <div class="field"><label>Monthly AI credits</label><input type="number" name="monthly_credits" min="0" value="{{ $plan->monthly_credits }}" required></div>
                    <div class="field"><label>Team limit <span class="muted">(blank = unlimited)</span></label><input type="number" name="team_limit" min="0" value="{{ $plan->team_limit }}"></div>
                    <div class="field full"><label>Brand kit limit <span class="muted">(blank = unlimited)</span></label><input type="number" name="brand_kit_limit" min="1" value="{{ $plan->brand_kit_limit }}"></div>
                    <div class="field full">
                        <label>Plan feature bullets <span class="muted">(one per line)</span></label>
                        <textarea name="features_text" rows="5" style="min-height:118px">{{ implode("\n", $plan->features ?? []) }}</textarea>
                    </div>
                </div>
                <div class="actions"><button class="btn btn-sm" type="submit">Save {{ $plan->name }} tier</button></div>
            </form>
        </div>
    @endforeach
</div>
@endsection
