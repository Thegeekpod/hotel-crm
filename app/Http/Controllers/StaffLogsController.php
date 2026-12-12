<?php

namespace App\Http\Controllers;

use App\Models\StaffActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class StaffLogsController extends Controller
{
    public function index(Request $request)
    {
        $fromDate = $request->input('from_date', now()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());
        $allDates = $request->boolean('all_dates');
        $staffName = trim((string)$request->input('staff_name', ''));
        $module = trim((string)$request->input('module', ''));
        $search = trim((string)$request->input('search', ''));

        $query = $this->buildFilteredQuery($fromDate, $toDate, $allDates, $staffName, $module, $search);

        $statsQuery = clone $query;
        $totalLogs = (clone $statsQuery)->count();
        $activeStaffCount = (clone $statsQuery)->distinct('staff_name')->count('staff_name');
        $posLogsCount = (clone $statsQuery)->where('module', 'pos')->count();
        $frontOfficeLogsCount = (clone $statsQuery)->where('module', '!=', 'pos')->count();

        $logs = $query->orderByDesc('logged_at')->orderByDesc('id')->paginate(50)->withQueryString();

        $staffNames = StaffActivityLog::select('staff_name')
            ->distinct()
            ->pluck('staff_name')
            ->merge(User::orderBy('name')->pluck('name'))
            ->filter(fn($n) => trim((string)$n) !== '')
            ->unique()
            ->sort()
            ->values();

        return view('logs.index', [
            'logs'                 => $logs,
            'modules'              => StaffActivityLog::MODULES,
            'staffNames'           => $staffNames,
            'fromDate'             => $fromDate,
            'toDate'               => $toDate,
            'allDates'             => $allDates,
            'staffName'            => $staffName,
            'module'               => $module,
            'search'               => $search,
            'totalLogs'            => $totalLogs,
            'activeStaffCount'     => $activeStaffCount,
            'posLogsCount'         => $posLogsCount,
            'frontOfficeLogsCount' => $frontOfficeLogsCount,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $fromDate = $request->input('from_date', now()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());
        $allDates = $request->boolean('all_dates');
        $staffName = trim((string)$request->input('staff_name', ''));
        $module = trim((string)$request->input('module', ''));
        $search = trim((string)$request->input('search', ''));

        $rows = $this->buildFilteredQuery($fromDate, $toDate, $allDates, $staffName, $module, $search)
            ->orderByDesc('logged_at')
            ->orderByDesc('id')
            ->get();

        $filename = 'staff_activity_logs_' . ($allDates ? 'all' : ($fromDate . '_to_' . $toDate)) . '.csv';
        $modules = StaffActivityLog::MODULES;

        return response()->streamDownload(function () use ($rows, $modules) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['SL', 'Date & Time', 'Staff Name', 'Module', 'Action', 'Reference No', 'Room No', 'Guest Name', 'Amount (INR)', 'Details']);

            foreach ($rows as $idx => $row) {
                fputcsv($out, [
                    $idx + 1,
                    $row->logged_at ? $row->logged_at->format('d-m-Y h:i:s A') : '',
                    $row->staff_name,
                    $modules[$row->module] ?? ucfirst(str_replace('_', ' ', $row->module)),
                    $row->action,
                    $row->reference_no ?? '-',
                    $row->room_number ?? '-',
                    $row->guest_name ?? '-',
                    $row->amount !== null ? number_format((float)$row->amount, 2, '.', '') : '-',
                    $row->details ?? '-',
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildFilteredQuery(
        string $fromDate,
        string $toDate,
        bool $allDates,
        string $staffName,
        string $module,
        string $search
    ) {
        $q = StaffActivityLog::query();

        if (!$allDates) {
            if ($fromDate !== '') {
                $q->whereDate('logged_at', '>=', $fromDate);
            }
            if ($toDate !== '') {
                $q->whereDate('logged_at', '<=', $toDate);
            }
        }

        if ($staffName !== '') {
            $q->where('staff_name', $staffName);
        }

        if ($module !== '') {
            $q->where('module', $module);
        }

        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $like = '%' . $search . '%';
                $sub->where('staff_name', 'like', $like)
                    ->orWhere('action', 'like', $like)
                    ->orWhere('reference_no', 'like', $like)
                    ->orWhere('room_number', 'like', $like)
                    ->orWhere('guest_name', 'like', $like)
                    ->orWhere('details', 'like', $like);
            });
        }

        return $q;
    }
}
