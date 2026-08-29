<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TimeLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimeTrackingController extends Controller
{
    /**
     * List time logs for a task.
     */
    public function index(Request $request, int $taskId)
    {
        $company = $request->user()->companies()->firstOrFail();

        $task = $company->tasks()->findOrFail($taskId);

        $query = $task->timeLogs()
            ->with('user:id,name')
            ->orderBy('started_at', 'desc');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        return $query->paginate(
            min($request->integer('per_page', 20), 100)
        );
    }

    /**
     * Start a time log (timer).
     */
    public function store(Request $request, int $taskId): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();
        $task = $company->tasks()->findOrFail($taskId);

        // Check if user already has a running timer for this company
        $runningTimer = TimeLog::where('company_id', $company->id)
            ->where('user_id', $request->user()->id)
            ->whereNull('ended_at')
            ->first();

        if ($runningTimer) {
            // Auto-stop the running timer
            $runningTimer->stop();

            ActivityLog::create([
                'company_id' => $company->id,
                'user_id' => $request->user()->id,
                'action' => 'time_log.stopped',
                'entity_type' => TimeLog::class,
                'entity_id' => $runningTimer->id,
            ]);
        }

        $data = $request->validate([
            'description' => 'nullable|string|max:500',
        ]);

        $timeLog = TimeLog::create([
            'company_id' => $company->id,
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'description' => $data['description'] ?? null,
            'started_at' => now(),
        ]);

        ActivityLog::create([
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'action' => 'time_log.started',
            'entity_type' => TimeLog::class,
            'entity_id' => $timeLog->id,
        ]);

        return response()->json($timeLog->load('user:id,name'), 201);
    }

    /**
     * Stop a running time log.
     */
    public function stop(Request $request, int $id): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();

        $timeLog = TimeLog::where('company_id', $company->id)
            ->where('id', $id)
            ->firstOrFail();

        abort_unless($timeLog->user_id === $request->user()->id, 403);
        abort_unless($timeLog->isRunning(), 422, 'This timer is already stopped.');

        $timeLog->stop();

        ActivityLog::create([
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'action' => 'time_log.stopped',
            'entity_type' => TimeLog::class,
            'entity_id' => $timeLog->id,
        ]);

        return response()->json($timeLog->fresh('user:id,name'));
    }

    /**
     * Update a time log (manual edit).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();

        $timeLog = TimeLog::where('company_id', $company->id)
            ->where('id', $id)
            ->firstOrFail();

        abort_unless(
            $request->user()->canManage('task', $company->id)
            || $timeLog->user_id === $request->user()->id,
            403
        );

        $data = $request->validate([
            'description' => 'nullable|string|max:500',
            'started_at' => 'sometimes|date',
            'ended_at' => 'sometimes|nullable|date|after:started_at',
        ]);

        $timeLog->update($data);

        if ($timeLog->wasChanged(['started_at', 'ended_at']) && $timeLog->ended_at) {
            $timeLog->duration_minutes = $timeLog->calculateDuration();
            $timeLog->save();
        }

        return response()->json($timeLog->fresh('user:id,name'));
    }

    /**
     * Delete a time log.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();

        $timeLog = TimeLog::where('company_id', $company->id)
            ->where('id', $id)
            ->firstOrFail();

        abort_unless(
            $request->user()->canManage('task', $company->id)
            || $timeLog->user_id === $request->user()->id,
            403
        );

        abort_unless(! $timeLog->isRunning(), 422, 'Stop the timer before deleting.');

        $timeLog->delete();

        return response()->json([
            'message' => 'Time log deleted.',
        ]);
    }

    /**
     * Get currently running timer for the authenticated user.
     */
    public function running(Request $request): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();

        $running = TimeLog::where('company_id', $company->id)
            ->where('user_id', $request->user()->id)
            ->whereNull('ended_at')
            ->with('task:id,title')
            ->first();

        return response()->json([
            'running' => $running,
        ]);
    }
}
