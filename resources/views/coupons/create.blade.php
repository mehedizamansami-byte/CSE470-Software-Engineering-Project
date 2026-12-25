@extends('layouts.app')
@section('title', 'New coupon')

@section('content')
<div class="page-head">
    <div><h1>Create coupon code</h1><p class="sub">Set discount rules, minimum order value, expiry, and usage limit.</p></div>
</div>
<form method="POST" action="{{ route('coupons.store') }}">
    @csrf
    @include('coupons._form')
</form>
@endsection
