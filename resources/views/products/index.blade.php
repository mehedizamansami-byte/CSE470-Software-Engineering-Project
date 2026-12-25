@extends('layouts.app')
@section('title', __('ui.pages.products_title'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('ui.pages.products_title') }}</h1>
        <p class="sub">Manage your products, bulk upload via CSV, generate AI descriptions, and pull product info straight into posts.</p>
    </div>
    <div class="row">
        <a class="btn btn-secondary" href="{{ route('products.import') }}">Bulk CSV upload</a>
        <a class="btn" href="{{ route('products.create') }}"><x-icon name="plus"/> Add product</a>
    </div>
</div>

<div class="grid grid-3 mb">
    <div class="card stat"><span class="label">Total products</span><span class="value">{{ $totalCount }}</span></div>
    <div class="card stat"><span class="label">Categories</span><span class="value">{{ $categories->count() }}</span></div>
    <div class="card stat"><span class="label">Low stock (≤ 5)</span><span class="value">{{ $lowStockCount }}</span></div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Catalog items</h2>
        <form method="GET" action="{{ route('products.index') }}" class="row">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search name or SKU..." style="width:200px;padding:7px 10px">
            <select name="category" style="width:auto;padding:7px 10px">
                <option value="">All categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
            <button class="btn btn-secondary btn-sm" type="submit">Filter</button>
        </form>
    </div>

    @if ($products->isEmpty())
        <div class="empty">
            <h3>No products yet</h3>
            <p>Add your first product or upload a CSV file to build your catalog.</p>
            <div class="row" style="justify-content:center">
                <a class="btn" href="{{ route('products.create') }}">Add product</a>
                <a class="btn btn-secondary" href="{{ route('products.import') }}">Import CSV</a>
            </div>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                @foreach ($products as $p)
                    <tr>
                        <td>
                            <div class="post-row">
                                <div class="post-thumb">
                                    @if ($p->imageUrl())
                                        <img class="post-thumb" src="{{ $p->imageUrl() }}" alt="{{ $p->name }}">
                                    @else
                                        <x-icon name="box"/>
                                    @endif
                                </div>
                                <div>
                                    <strong>{{ $p->name }}</strong>
                                    @if ($p->sku) <div class="small muted">SKU: {{ $p->sku }}</div> @endif
                                    @if ($p->description) <div class="small muted">{{ \Illuminate\Support\Str::limit($p->description, 80) }}</div> @endif
                                </div>
                            </div>
                        </td>
                        <td><span class="chip">{{ $p->category }}</span></td>
                        <td class="nowrap"><strong>৳{{ number_format($p->price) }}</strong></td>
                        <td>
                            <span class="badge {{ $p->stock === 0 ? 'badge-red' : ($p->stock <= 5 ? 'badge-amber' : 'badge-green') }}">{{ $p->stock }}</span>
                        </td>
                        <td><span class="badge {{ $p->is_active ? 'badge-green' : 'badge-gray' }}">{{ $p->is_active ? 'Active' : 'Hidden' }}</span></td>
                        <td class="nowrap">
                            @can('content')
                                <a class="btn btn-secondary btn-sm" href="{{ route('posts.create', ['product' => $p->id]) }}">Write post</a>
                            @endcan
                            <a class="btn btn-secondary btn-sm" href="{{ route('products.edit', $p) }}">Edit</a>
                            <form method="POST" action="{{ route('products.destroy', $p) }}" class="inline" data-confirm="Delete &quot;{{ $p->name }}&quot;?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt">{{ $products->links('partials.pagination') }}</div>
    @endif
</div>
@endsection
