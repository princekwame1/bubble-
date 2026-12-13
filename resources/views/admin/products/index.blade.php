@extends('layouts.admin')
@section('title', 'Products')

@section('content')
<div class="page-head">
    <h1 class="section-title">Products</h1>
    <a class="btn btn-primary" href="{{ route('dashboard.products.create') }}">+ New product</a>
</div>

<div class="card bb-table-wrap">
    <table class="bb-table">
        <thead><tr><th></th><th>Product</th><th>Price</th><th>Stock</th><th>Sold</th><th>Status</th><th></th></tr></thead>
        <tbody>
            @foreach ($products as $p)
                <tr>
                    <td style="width:60px"><img class="bb-thumb" src="{{ asset($p->image) }}" alt="" style="box-shadow: inset 0 0 0 3px {{ $p->color }}"></td>
                    <td><a href="{{ route('dashboard.products.edit', $p) }}">{{ $p->name }}</a>@if ($p->badge) <span class="st st-confirmed" style="margin-left:6px">{{ $p->badge }}</span>@endif<div class="muted">{{ $p->tagline }}</div></td>
                    <td class="num-cell">{{ cedi($p->price) }}</td>
                    <td class="num-cell">{!! $p->stock < 10 ? '<span class="st st-cancelled">'.$p->stock.' left</span>' : $p->stock !!}</td>
                    <td class="num-cell">{{ (int) $p->sold }}</td>
                    <td>{!! $p->is_active ? '<span class="st st-delivered">Live</span>' : '<span class="st st-pending">Hidden</span>' !!}</td>
                    <td style="text-align:right;white-space:nowrap">
                        <a class="btn btn-sm btn-outline" href="{{ route('dashboard.products.edit', $p) }}">Edit</a>
                        <form method="POST" action="{{ route('dashboard.products.destroy', $p) }}" style="display:inline" data-confirm="Delete {{ $p->name }}?">@csrf @method('DELETE')<button class="btn-ghost-danger">Delete</button></form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
