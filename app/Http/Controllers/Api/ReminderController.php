<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reminder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    /**
     * List reminders for a task.
     */
    public function index(Request $request, int $taskId)
    {
        $company = $request->user()->companies()->firstOrFail();
        $task = $company->tasks()->findOrFail($taskId);

        $query = $task->reminders()
            ->with('user:id,name')
            ->orderBy('remind_at', 'desc');

        if ($request->filled('is_sent')) {
            $query->where('is_sent', $request->boolean('is_sent'));
        }

        return $query->paginate(
            min($request->integer('per_page', 20), 100)
        );
    }

    /**
     * Create a reminder for a task.
     */
    public function store(Request $request, int $taskId): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();
        $task = $company->tasks()->findOrFail($taskId);

        $data = $request->validate([
            'remind_at' => 'required|date|after:now',
            'message' => 'nullable|string|max:500',
            'user_id' => 'nullable|exists:users,id',
        ]);

        // Default to the authenticated user
        $data['user_id'] = $data['user_id'] ?? $request->user()->id;

        // Verify user belongs to the company
        if ($data['user_id'] !== $request->user()->id) {
            abort_unless(
                $company->users()->whereKey($data['user_id'])->exists(),
                422,
                'User does not belong to this company.'
            );
        }

        $reminder = Reminder::create([
            'company_id' => $company->id,
            'task_id' => $task->id,
            'user_id' => $data['user_id'],
            'remind_at' => $data['remind_at'],
            'message' => $data['message'],
        ]);

        return response()->json(
            $reminder->load(['task:id,title', 'user:id,name']),
            201
        );
    }

    /**
     * Update a reminder.
     */
    public function update(Request $request, int $taskId, int $reminderId): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();
        $task = $company->tasks()->findOrFail($taskId);

        $reminder = $task->reminders()->findOrFail($reminderId);

        abort_unless(
            $reminder->user_id === $request->user()->id
            || $request->user()->canManage('task', $company->id),
            403
        );

        $data = $request->validate([
            'remind_at' => 'sometimes|required|date|after:now',
            'message' => 'nullable|string|max:500',
        ]);

        $reminder->update($data);

        return response()->json(
            $reminder->fresh(['task:id,title', 'user:id,name'])
        );
    }

    /**
     * Delete a reminder.
     */
    public function destroy(Request $request, int $taskId, int $reminderId): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();
        $task = $company->tasks()->findOrFail($taskId);

        $reminder = $task->reminders()->findOrFail($reminderId);

        abort_unless(
            $reminder->user_id === $request->user()->id
            || $request->user()->canManage('task', $company->id),
            403
        );

        $reminder->delete();

        return response()->json([
            'message' => 'Reminder deleted.',
        ]);
    }

    /**
     * List upcoming reminders for the authenticated user.
     */
    public function upcoming(Request $request)
    {
        $company = $request->user()->companies()->firstOrFail();

        $reminders = Reminder::where('company_id', $company->id)
            ->where('user_id', $request->user()->id)
            ->where('is_sent', false)
            ->where('remind_at', '>=', now())
            ->with('task:id,title,project_id')
            ->orderBy('remind_at')
            ->limit(20)
            ->get();

        return $reminders;
    }
}
