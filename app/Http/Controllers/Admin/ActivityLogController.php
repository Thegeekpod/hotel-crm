<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $module = trim((string)$request->input('module', 'all'));
        $action = trim((string)$request->input('action', 'all'));
        $search = trim((string)$request->input('search', ''));
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = ActivityLog::query()->latest('id');

        if ($module !== '' && $module !== 'all') {
            $query->where('module', $module);
        }
        if ($action !== '' && $action !== 'all') {
            $query->where('action', $action);
        }
        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%")
                  ->orWhere('module', 'like', "%{$search}%")
                  ->orWhere('action', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(50)->withQueryString();
        $modules = ActivityLog::select('module')->distinct()->orderBy('module')->pluck('module');
        $actions = ActivityLog::select('action')->distinct()->orderBy('action')->pluck('action');

        $stats = [
            'total' => ActivityLog::count(),
            'store' => ActivityLog::where('module', 'Store')->count(),
            'pos' => ActivityLog::where('module', 'POS')->count(),
            'today' => ActivityLog::whereDate('created_at', today())->count(),
        ];

        return view('admin.logs.index', compact(
            'logs',
            'modules',
            'actions',
            'module',
            'action',
            'search',
            'startDate',
            'endDate',
            'stats'
        ));
    }
}
