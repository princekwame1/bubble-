@extends('layouts.admin')
@section('title', 'Accra Delivery Zones')

@section('content')
<div class="page-head">
    <h1 class="section-title">Accra Delivery Zones</h1>
</div>

<form class="card card-pad inline-form" method="POST" action="{{ route('dashboard.zones.store') }}" style="margin-bottom:16px">
    @csrf
    <input type="text" name="name" placeholder="Zone, e.g. Haatso / Agbogba" required style="flex:2">
    <input type="number" step="0.01" name="fee" placeholder="Fee (GH₵)" required style="flex:1">
    <input type="text" name="eta" placeholder="ETA" value="Same day" required style="flex:1">
    <button class="btn btn-primary">Add zone</button>
</form>

<div class="card bb-table-wrap">
    <table class="bb-table">
        <thead><tr><th>Zone</th><th>Fee (GH₵)</th><th>ETA</th><th>Active</th><th></th></tr></thead>
        <tbody>
            @foreach ($zones as $z)
                <tr class="zone-row">
                    <form method="POST" action="{{ route('dashboard.zones.update', $z) }}" id="z{{ $z->id }}">@csrf @method('PUT')</form>
                    <td><input form="z{{ $z->id }}" type="text" name="name" value="{{ $z->name }}" required></td>
                    <td style="width:130px"><input form="z{{ $z->id }}" type="number" step="0.01" name="fee" value="{{ $z->fee }}" required></td>
                    <td style="width:150px"><input form="z{{ $z->id }}" type="text" name="eta" value="{{ $z->eta }}" required></td>
                    <td><input form="z{{ $z->id }}" type="checkbox" name="is_active" value="1" @checked($z->is_active)></td>
                    <td style="text-align:right;white-space:nowrap">
                        <button form="z{{ $z->id }}" class="btn btn-sm btn-outline">Save</button>
                        <form method="POST" action="{{ route('dashboard.zones.destroy', $z) }}" style="display:inline" data-confirm="Remove {{ $z->name }}?">@csrf @method('DELETE')<button class="btn-ghost-danger">Remove</button></form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
