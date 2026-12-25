@extends('layouts.app')
@section('title', 'Add product')

@section('content')
<div class="page-head">
    <div>
        <h1>Add product</h1>
        <p class="sub">Add details manually or generate product copy using AI credits.</p>
    </div>
</div>

<form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data">
    @csrf
    @include('products._form')
</form>
@endsection
