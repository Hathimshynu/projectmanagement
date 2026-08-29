<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /**
     * List activity logs for the company.
     */
    public function index(Request $request)
    {
        $company = $request->user()->companies()->firstOrFail();

        $query = ActivityLog::where('company_id', $company->id)
            ->with('user:id,name');

        // Filter by entity type
        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->input('entity_type'));
        }

        // Filter by action
        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }

        // Filter by user
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        // Date range filter
        if ($request->filled('from_date')) {
            $query->where('created_at', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->where('created_at', '<=', $request->input('to_date'));
        }

        $activities = $query->latest('created_at')
            ->paginate(min($request->integer('per_page', 20), 100));

        return $activities;
    }
}
