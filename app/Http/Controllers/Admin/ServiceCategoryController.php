<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HotelService;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ServiceCategoryController extends Controller
{
    /**
     * Display a listing of service categories.
     */
    public function index(Request $request)
    {
        $query = ServiceCategory::withCount('services');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $items = $query->orderBy('name')->get();

        $stats = [
            'total' => ServiceCategory::count(),
            'active' => ServiceCategory::where('status', 'Active')->count(),
            'inactive' => ServiceCategory::where('status', 'Inactive')->count(),
            'services_count' => HotelService::count(),
        ];

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'items' => $items,
                'stats' => $stats,
            ]);
        }

        return view('admin.services.category', compact('items', 'stats'));
    }

    /**
     * Store a newly created service category.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:service_categories,name',
            'description' => 'nullable|string|max:500',
            'status' => 'required|in:Active,Inactive',
        ]);

        $validated['name'] = trim($validated['name']);
        $category = ServiceCategory::create($validated);
        $category->loadCount('services');

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Service category created successfully.',
                'category' => $category,
            ]);
        }

        return redirect()->route('admin.services.categories.index')->with('success', 'Service category created successfully.');
    }

    /**
     * Update the specified service category and sync linked services.
     */
    public function update(Request $request, $id)
    {
        $category = ServiceCategory::findOrFail($id);
        $oldName = $category->name;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('service_categories', 'name')->ignore($category->id)],
            'description' => 'nullable|string|max:500',
            'status' => 'required|in:Active,Inactive',
        ]);

        $validated['name'] = trim($validated['name']);

        DB::transaction(function () use ($category, $validated, $oldName) {
            $category->update($validated);

            if ($oldName !== $validated['name']) {
                HotelService::where('service_category_id', $category->id)
                    ->orWhere('category', $oldName)
                    ->update([
                        'service_category_id' => $category->id,
                        'category' => $validated['name'],
                    ]);
            }
        });

        $category->loadCount('services');

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Service category updated successfully.',
                'category' => $category,
            ]);
        }

        return redirect()->route('admin.services.categories.index')->with('success', 'Service category updated successfully.');
    }

    /**
     * Remove the specified service category.
     */
    public function destroy(Request $request, $id)
    {
        $category = ServiceCategory::findOrFail($id);

        if ($category->services()->exists()) {
            $msg = 'Cannot delete category because it has linked hotel services. Reassign or remove those services first.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->route('admin.services.categories.index')->with('error', $msg);
        }

        $category->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Service category deleted successfully.',
            ]);
        }

        return redirect()->route('admin.services.categories.index')->with('success', 'Service category deleted successfully.');
    }

    /**
     * Bulk delete service categories (skips categories with linked services).
     */
    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:service_categories,id',
        ]);

        $categories = ServiceCategory::withCount('services')->whereIn('id', $validated['ids'])->get();
        $deletableIds = $categories->where('services_count', 0)->pluck('id')->all();
        $skipped = $categories->count() - count($deletableIds);

        $count = count($deletableIds) > 0
            ? ServiceCategory::whereIn('id', $deletableIds)->delete()
            : 0;

        $message = "Successfully deleted {$count} category(ies).";
        if ($skipped > 0) {
            $message .= " {$skipped} category(ies) with linked services were skipped.";
        }

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    /**
     * Quick status toggle (Active / Inactive).
     */
    public function toggleStatus(Request $request, $id)
    {
        $category = ServiceCategory::findOrFail($id);
        $category->status = ($category->status === 'Active') ? 'Inactive' : 'Active';
        $category->save();

        return response()->json([
            'success' => true,
            'status' => $category->status,
            'message' => "Category status switched to {$category->status}.",
        ]);
    }
}
