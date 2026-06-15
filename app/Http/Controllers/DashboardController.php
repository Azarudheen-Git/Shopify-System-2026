<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Display the main Dashboard landing page with all historical imports
     */
    public function index(): View
    {
        // Fetch all batch uploads sorted by newest first
        $imports = DB::table('uploads')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('dashboard.index', compact('imports'));
    }

    /**
     * Fetch granular row status details and validation errors for a specific file
     * Used by the interactive Font Awesome Log Viewer Modal popup
     */
    public function getLogs(int $uploadId): JsonResponse
    {
        $logs = DB::table('import_logs')
            ->where('upload_id', $uploadId)
            ->orderBy('id', 'asc')
            ->get();

        return response()->json($logs);
    }

    /**
     * Live AJAX Telemetry endpoint for background polling updates
     * Updates your dashboard summary cards and table rows automatically every 3 seconds
     */
    public function getStatsUpdates(): JsonResponse
    {
        $uploads = DB::table('uploads')
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Check if any batch is currently busy running (pending or processing) in the queue
        $isQueueBusy = DB::table('uploads')
            ->whereIn('status', ['pending', 'processing'])
            ->exists();

        return response()->json([
            'is_busy' => $isQueueBusy,
            'counts' => [
                'total_batches' => $uploads->count(),
                'total_rows'    => $uploads->sum('total_records'),
                'total_success' => $uploads->sum('success_count'),
                'total_failed'  => $uploads->sum('failed_count'),
            ],
            // Renders the sub-view table HTML payload directly to JavaScript
            'table_html' => view('dashboard._table_rows', ['imports' => $uploads])->render()
        ]);
    }
}
