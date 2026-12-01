<?php

namespace App\Http\Controllers\Admin\Utilities;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\PrivilegeMember;
use Illuminate\Http\Request;

class PrivilegeController extends Controller
{
    public function index(Request $request)
    {
        $query = PrivilegeMember::with('guest')->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('privilege_number', 'like', "%{$search}%")
                  ->orWhere('guest_name', 'like', "%{$search}%")
                  ->orWhere('guest_phone', 'like', "%{$search}%")
                  ->orWhere('room_discount_value', 'like', "%{$search}%")
                  ->orWhere('food_discount_value', 'like', "%{$search}%")
                  ->orWhere('status', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        $items = $query->get();

        // Get past guests for quick selection in modal
        $recentGuests = Guest::select('id', 'guest_name', 'mobile', 'email', 'city')
            ->whereNotNull('guest_name')
            ->where('guest_name', '!=', '')
            ->orderBy('id', 'desc')
            ->take(100)
            ->get()
            ->unique(function ($g) {
                return ($g->mobile ?: '') . '_' . strtolower(trim($g->guest_name));
            })
            ->values();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $items,
                'count' => $items->count(),
            ]);
        }

        return view('admin.utilities.frontoffice.privilege', compact('items', 'recentGuests'));
    }

    public function searchGuests(Request $request)
    {
        $q = trim($request->input('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $guests = Guest::select('id', 'guest_name', 'mobile', 'email', 'city')
            ->where(function ($query) use ($q) {
                $query->where('guest_name', 'like', "%{$q}%")
                      ->orWhere('mobile', 'like', "%{$q}%")
                      ->orWhere('email', 'like', "%{$q}%");
            })
            ->orderBy('id', 'desc')
            ->take(20)
            ->get()
            ->unique(function ($g) {
                return ($g->mobile ?: '') . '_' . strtolower(trim($g->guest_name));
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $guests,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'guest_id' => 'nullable|integer',
            'guest_phone' => 'nullable|string|max:30',
            'guest_name' => 'required|string|max:255',
            'privilege_number' => 'required|string|max:100|unique:privilege_members,privilege_number',
            'room_discount_type' => 'required|string|in:percentage,amount',
            'room_discount_value' => 'nullable|numeric|min:0',
            'food_discount_type' => 'required|string|in:percentage,amount',
            'food_discount_value' => 'nullable|numeric|min:0',
            'status' => 'required|string|in:Active,Inactive',
        ]);

        // Find existing guest or create a new guest profile directly (no prior stay required)
        $guest = null;

        if (!empty($validated['guest_id'])) {
            $guest = Guest::find($validated['guest_id']);
        }

        if (!$guest && !empty($validated['guest_phone']) && $validated['guest_phone'] !== 'N/A') {
            $cleanPhone = preg_replace('/[^0-9]/', '', $validated['guest_phone']);
            $guest = Guest::where('mobile', $validated['guest_phone'])
                ->orWhere(function ($q) use ($cleanPhone) {
                    if (strlen($cleanPhone) >= 7) {
                        $q->where('mobile', 'like', "%{$cleanPhone}%");
                    }
                })
                ->latest()
                ->first();
        }

        if (!$guest && !empty($validated['guest_name'])) {
            $guest = Guest::where('guest_name', 'like', "%{$validated['guest_name']}%")->latest()->first();
        }

        if (!$guest) {
            $guest = Guest::create([
                'guest_name' => $validated['guest_name'],
                'mobile' => (!empty($validated['guest_phone']) && $validated['guest_phone'] !== 'N/A') ? $validated['guest_phone'] : null,
                'has_privilege_card' => true,
                'privilege_card_no' => $validated['privilege_number'],
            ]);
        }

        $validated['guest_id'] = $guest->id;
        
        // If user edited guest_phone and guest had no mobile, save it on guest
        if (!empty($validated['guest_phone']) && $validated['guest_phone'] !== 'N/A') {
            if (empty($guest->mobile)) {
                $guest->mobile = $validated['guest_phone'];
                $guest->save();
            }
        } else {
            $validated['guest_phone'] = $guest->mobile ?: 'N/A';
        }

        if ($validated['room_discount_type'] === 'percentage' && ($validated['room_discount_value'] ?? 0) > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Room discount percentage cannot exceed 100%.',
            ], 422);
        }

        if ($validated['food_discount_type'] === 'percentage' && ($validated['food_discount_value'] ?? 0) > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Food discount percentage cannot exceed 100%.',
            ], 422);
        }

        $validated['room_discount_value'] = isset($validated['room_discount_value']) ? (float)$validated['room_discount_value'] : 0.00;
        $validated['food_discount_value'] = isset($validated['food_discount_value']) ? (float)$validated['food_discount_value'] : 0.00;

        $item = PrivilegeMember::create($validated);

        // Update Guest record
        $guest->update([
            'has_privilege_card' => true,
            'privilege_card_no' => $item->privilege_number,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Privilege Card assigned successfully.',
            'data' => $item->load('guest'),
        ]);
    }

    public function update(Request $request, $id)
    {
        $item = PrivilegeMember::find($id);
        if (!$item) {
            return response()->json(['success' => false, 'message' => 'Privilege Card not found.'], 404);
        }

        $validated = $request->validate([
            'guest_id' => 'nullable|integer',
            'guest_phone' => 'nullable|string|max:30',
            'guest_name' => 'required|string|max:255',
            'privilege_number' => 'required|string|max:100|unique:privilege_members,privilege_number,' . $id,
            'room_discount_type' => 'required|string|in:percentage,amount',
            'room_discount_value' => 'nullable|numeric|min:0',
            'food_discount_type' => 'required|string|in:percentage,amount',
            'food_discount_value' => 'nullable|numeric|min:0',
            'status' => 'required|string|in:Active,Inactive',
        ]);

        if (!empty($validated['guest_id'])) {
            $guest = Guest::find($validated['guest_id']);
            if ($guest && !empty($validated['guest_phone']) && $validated['guest_phone'] !== 'N/A' && empty($guest->mobile)) {
                $guest->mobile = $validated['guest_phone'];
                $guest->save();
            }
        }

        if (empty($validated['guest_phone'])) {
            $validated['guest_phone'] = $item->guest_phone ?: 'N/A';
        }

        if ($validated['room_discount_type'] === 'percentage' && ($validated['room_discount_value'] ?? 0) > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Room discount percentage cannot exceed 100%.',
            ], 422);
        }

        if ($validated['food_discount_type'] === 'percentage' && ($validated['food_discount_value'] ?? 0) > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Food discount percentage cannot exceed 100%.',
            ], 422);
        }

        $validated['room_discount_value'] = isset($validated['room_discount_value']) ? (float)$validated['room_discount_value'] : 0.00;
        $validated['food_discount_value'] = isset($validated['food_discount_value']) ? (float)$validated['food_discount_value'] : 0.00;

        $item->update($validated);

        if ($item->guest) {
            $item->guest->update([
                'has_privilege_card' => ($item->status === 'Active'),
                'privilege_card_no' => $item->privilege_number,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Privilege Card updated successfully.',
            'data' => $item->fresh()->load('guest'),
        ]);
    }

    public function destroy($id)
    {
        $item = PrivilegeMember::find($id);
        if (!$item) {
            return response()->json(['success' => false, 'message' => 'Privilege Card not found.'], 404);
        }

        if ($item->guest) {
            $item->guest->update([
                'has_privilege_card' => false,
                'privilege_card_no' => null,
            ]);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Privilege Card deleted successfully.',
        ]);
    }

    public function bulkDestroy(Request $request)
    {
        $ids = $request->input('ids', []);
        if (empty($ids) || !is_array($ids)) {
            return response()->json(['success' => false, 'message' => 'No items selected.'], 400);
        }

        $members = PrivilegeMember::whereIn('id', $ids)->get();
        foreach ($members as $m) {
            if ($m->guest) {
                $m->guest->update([
                    'has_privilege_card' => false,
                    'privilege_card_no' => null,
                ]);
            }
            $m->delete();
        }

        return response()->json([
            'success' => true,
            'message' => count($ids) . ' privilege card(s) deleted successfully.',
        ]);
    }
}
