<?php

namespace App\Http\Controllers;

use App\Exports\JorfLogsExport;
use App\Services\JorfLogService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class JorfLogReportController extends Controller
{
    public function __construct(protected JorfLogService $service)
    {
    }

    /**
     * Inertia page — same pattern ng TicketReport:
     * page shell lang, tapos JSX na ang magfe-fetch ng data.
     */
    public function index()
    {
        return Inertia::render('JorfLogReport', [
            'initialReport'   => null,
            'reportDataUrl'   => route('api.reports.jorf-logs', absolute: false),
            'reportExportUrl' => route('api.reports.jorf-logs.export', absolute: false),
        ]);
    }

    /**
     * JSON data endpoint — kinukuha ng JSX via fetch.
     */
    public function data(Request $request)
    {
        $filters = $this->validatedFilters($request);

        return response()->json([
            'data' => $this->service->report($filters),
        ]);
    }

    /**
     * Excel download — same filters ng nasa screen.
     */
    public function export(Request $request)
    {
        $filters = $this->validatedFilters($request);

        $filename = 'jorf_logs_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new JorfLogsExport($filters), $filename);
    }

    protected function validatedFilters(Request $request): array
    {
        return $request->validate([
            'period'    => ['nullable', 'in:today,this_week,this_month,last_30_days,all_time,custom'],
            'from'      => ['nullable', 'date'],
            'to'        => ['nullable', 'date', 'after_or_equal:from'],
            'group_by'  => ['nullable', 'in:day,week,month'],
            'module'       => ['nullable', 'string', 'max:255'],
            'action'       => ['nullable', 'string', 'max:255'],
            'action_by'    => ['nullable', 'string', 'max:50'],
            'department'   => ['nullable', 'string', 'max:150'],
            'request_type' => ['nullable', 'string', 'max:150'],
            'keyword'      => ['nullable', 'string', 'max:255'],
        ]);
    }
}
