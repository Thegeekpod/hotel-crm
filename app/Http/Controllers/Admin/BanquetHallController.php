<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BanquetHall;
use Illuminate\Http\Request;

class BanquetHallController extends Controller
{
    public function index()
    {
        $halls = BanquetHall::orderBy('id', 'desc')->get();
        return view('admin.utilities.banquet.halls', compact('halls'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:banquet_halls,name',
            'capacity_pax' => 'required|integer|min:1|max:50000',
            'base_tariff' => 'required|numeric|min:0',
            'type' => 'nullable|string|max:80',
            'location' => 'nullable|string|max:150',
            'amenities' => 'nullable|string|max:500',
            'status' => 'nullable|in:Available,Occupied,Maintenance',
        ]);

        $hall = BanquetHall::create([
            'name' => trim($validated['name']),
            'code' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $validated['name']), 0, 6)) ?: 'HALL',
            'type' => $validated['type'] ?? 'Banquet Hall',
            'capacity_pax' => (int) $validated['capacity_pax'],
            'base_tariff' => (float) $validated['base_tariff'],
            'location' => $validated['location'] ?? null,
            'amenities' => $validated['amenities'] ?? null,
            'status' => $validated['status'] ?? 'Available',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Banquet Hall created successfully.',
            'data' => $hall,
        ]);
    }

    public function update(Request $request, $id)
    {
        $hall = BanquetHall::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:banquet_halls,name,' . $hall->id,
            'capacity_pax' => 'required|integer|min:1|max:50000',
            'base_tariff' => 'required|numeric|min:0',
            'type' => 'nullable|string|max:80',
            'location' => 'nullable|string|max:150',
            'amenities' => 'nullable|string|max:500',
            'status' => 'nullable|in:Available,Occupied,Maintenance',
        ]);

        $hall->update([
            'name' => trim($validated['name']),
            'type' => $validated['type'] ?? $hall->type,
            'capacity_pax' => (int) $validated['capacity_pax'],
            'base_tariff' => (float) $validated['base_tariff'],
            'location' => $validated['location'] ?? $hall->location,
            'amenities' => $validated['amenities'] ?? $hall->amenities,
            'status' => $validated['status'] ?? $hall->status,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Banquet Hall updated successfully.',
            'data' => $hall,
        ]);
    }

    public function destroy($id)
    {
        $hall = BanquetHall::findOrFail($id);
        if ($hall->status === 'Occupied' || $hall->hallBookings()->where('status', 'Booked')->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete an occupied hall with an active booking.',
            ], 422);
        }

        $hall->delete();

        return response()->json([
            'success' => true,
            'message' => 'Banquet Hall deleted successfully.',
        ]);
    }
}
