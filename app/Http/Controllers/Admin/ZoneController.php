<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use Illuminate\Http\Request;

class ZoneController extends Controller
{
    public function index()
    {
        return view('admin.zones', ['zones' => DeliveryZone::orderBy('fee')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        DeliveryZone::create($this->validated($request));

        return back()->with('status', 'Delivery zone added.');
    }

    public function update(Request $request, DeliveryZone $zone)
    {
        $zone->update($this->validated($request));

        return back()->with('status', 'Zone updated.');
    }

    public function destroy(DeliveryZone $zone)
    {
        $zone->delete();

        return back()->with('status', 'Zone removed.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:120',
            'fee' => 'required|numeric|min:0',
            'eta' => 'required|string|max:40',
        ]) + ['is_active' => $request->boolean('is_active', true)];
    }
}
