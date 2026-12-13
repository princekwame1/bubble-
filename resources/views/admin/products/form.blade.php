@extends('layouts.admin')
@section('title', $product->exists ? 'Edit '.$product->name : 'New product')

@section('content')
<div class="page-head">
    <div>
        <a class="muted" href="{{ route('dashboard.products') }}" style="text-decoration:none">← Products</a>
        <h1 class="section-title">{{ $product->exists ? 'Edit '.$product->name : 'New product' }}</h1>
    </div>
</div>

<form class="card card-pad" method="POST" enctype="multipart/form-data"
      action="{{ $product->exists ? route('dashboard.products.update', $product) : route('dashboard.products.store') }}">
    @csrf
    @if ($product->exists) @method('PUT') @endif
    <div class="bb-form">
        <div><label>Name</label><input type="text" name="name" value="{{ old('name', $product->name) }}" required></div>
        <div><label>Badge (optional)</label><input type="text" name="badge" value="{{ old('badge', $product->badge) }}" placeholder="e.g. New, Bestseller"></div>
        <div class="full"><label>Tagline</label><input type="text" name="tagline" value="{{ old('tagline', $product->tagline) }}"></div>
        <div class="full"><label>Description</label><textarea name="description" rows="4">{{ old('description', $product->description) }}</textarea></div>
        <div><label>Price (GH₵)</label><input type="number" step="0.01" name="price" value="{{ old('price', $product->price) }}" required></div>
        <div><label>Was price (GH₵, optional)</label><input type="number" step="0.01" name="compare_price" value="{{ old('compare_price', $product->compare_price) }}"></div>
        <div><label>Stock</label><input type="number" name="stock" value="{{ old('stock', $product->stock ?? 0) }}" required></div>
        <div><label>Card colour</label><input type="color" name="color" value="{{ old('color', $product->color) }}" style="width:70px;height:46px;border:0;background:none"></div>
        <div class="full">
            <label>Photo {{ $product->exists ? '(leave empty to keep current)' : '' }}</label>
            @if ($product->image)<img class="bb-thumb" src="{{ asset($product->image) }}" alt="" style="width:80px;height:80px;margin-bottom:10px;display:block">@endif
            <input type="file" name="photo" accept="image/png,image/jpeg,image/webp,image/gif">
        </div>
        <div class="full"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Show in shop</label></div>
    </div>
    <div style="margin-top:22px;display:flex;gap:10px">
        <button class="btn btn-primary">{{ $product->exists ? 'Save changes' : 'Create product' }}</button>
        <a class="btn btn-outline" href="{{ route('dashboard.products') }}">Cancel</a>
    </div>
</form>
@endsection
