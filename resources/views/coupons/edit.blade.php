@extends('layouts.app')
@section('title', 'Edit coupon '.$coupon->code)

@section('content')
<div class="page-head">
    <div><h1>Edit coupon {{ $coupon->code }}</h1><p class="sub">Used {{ $coupon->used_count }} time(s).</p></div>
</div>
<form method="POST" action="{{ route('coupons.update', $coupon) }}">
    @csrf @method('PUT')
    @include('coupons._form')
</form>
@endsection
