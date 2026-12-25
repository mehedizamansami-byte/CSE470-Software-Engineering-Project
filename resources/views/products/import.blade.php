@extends('layouts.app')
@section('title', 'Bulk CSV import')

@section('content')
<div class="page-head">
    <div>
        <h1>Bulk CSV product upload</h1>
        <p class="sub">Upload a CSV file to add many products at once. Required columns: <code>name</code> and <code>price</code>.</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('products.import.sample') }}"><x-icon name="download"/> Download sample CSV</a>
</div>

<div class="card" style="max-width:680px">
    <form method="POST" action="{{ route('products.import.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="field">
            <label for="csv_file">Choose CSV file</label>
            <input id="csv_file" type="file" name="csv_file" accept=".csv,.txt" required>
            <p class="help">Optional columns: <code>sku</code>, <code>category</code>, <code>stock</code>, <code>description</code>, <code>highlights</code> (separate bullets with <code>|</code>).</p>
        </div>
        <div class="actions">
            <button class="btn" type="submit">Import products</button>
            <a class="btn btn-ghost" href="{{ route('products.index') }}">Back to catalog</a>
        </div>
    </form>
</div>
@endsection
