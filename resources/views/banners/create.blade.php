@extends('layouts.app')
@section('title', 'Create banner')

@section('content')
<div class="page-head">
    <div>
        <h1>Create custom banner</h1>
        <p class="sub">Customize text, colours, layout and background, then save or export as PNG.</p>
    </div>
</div>

<form method="POST" action="{{ route('banners.store') }}" enctype="multipart/form-data">
    @csrf
    @include('banners._editor')
</form>
@endsection
