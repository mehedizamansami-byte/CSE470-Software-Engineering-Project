@extends('layouts.app')
@section('title', 'Edit product')

@section('content')
<div class="page-head">
    <div>
        <h1>Edit product: {{ $product->name }}</h1>
        <p class="sub">Edit details or regenerate product copy with the AI writer.</p>
    </div>
    @can('content')
        <a class="btn btn-secondary" href="{{ route('posts.create', ['product' => $product->id]) }}">Write social post</a>
    @endcan
</div>

<form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    @include('products._form')
</form>
@endsection
