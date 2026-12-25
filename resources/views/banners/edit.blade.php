@extends('layouts.app')
@section('title', 'Edit banner')

@section('content')
<div class="page-head">
    <div>
        <h1>Edit banner: {{ $banner->name }}</h1>
        <p class="sub">Update your saved template or export a fresh PNG.</p>
    </div>
    <form method="POST" action="{{ route('banners.destroy', $banner) }}" data-confirm="Delete this custom banner?">
        @csrf @method('DELETE')
        <button class="btn btn-danger btn-sm" type="submit">Delete banner</button>
    </form>
</div>

<form method="POST" action="{{ route('banners.update', $banner) }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    @include('banners._editor')
</form>
@endsection
