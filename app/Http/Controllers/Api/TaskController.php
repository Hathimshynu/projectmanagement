<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendTaskAssignmentNotification;
use App\Models\ActivityLog;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    /**
     * List tasks.
     */
    public function index(Request $request, ?int $projectId = null)
    {
        $company = $request->user()->companies()->firstOrFail();

        $query = $company->tasks()
            ->with([
                'assignee:id,name',
                'project:id,name',
                'tags:id,name,color',
            ]);

        // Employees only see their assigned tasks.
        if (! $request->user()->canManage('task', $company->id)) {
            $query->where('assigned_to', $request->user()->id);
        }

        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        // Search
        if ($search = $request->string('search')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filters
        foreach ([
            'status',
            'priority',
            'assigned_to',
            'project_id',
        ] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        // Tag filter
        if ($request->filled('tag_id')) {
            $query->whereHas('tags', function ($q) use ($request) {
                $q->where('tags.id', $request->input('tag_id'));
            });
        }

        // Prevent arbitrary sort columns.
        $allowedSorts = [
            'created_at',
            'title',
            'priority',
            'status',
            'due_date',
        ];

        $sort = $request->input('sort', 'created_at');

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'created_at';
        }

        $direction = $request->input('direction', 'desc') === 'asc'
            ? 'asc'
            : 'desc';

        return $query
            ->orderBy($sort, $direction)
            ->paginate(
                min($request->integer('per_page', 20), 100)
            );
    }

    /**
     * Show one task.
     */
    public function show(Request $request, int $id)
    {
        $task = $request->user()
            ->companies()
            ->firstOrFail()
            ->tasks()
            ->with([
                'project',
                'assignee',
                'comments.user',
                'tags',
                'timeLogs.user:id,name',
                'reminders',
            ])
            ->findOrFail($id);

        Gate::forUser($request->user())
            ->authorize('view', $task);

        return $task;
    }

    /**
     * Create task.
     */
    public function store(Request $request, int $projectId)
    {
        $company = $request->user()
            ->companies()
            ->firstOrFail();

        abort_unless(
            $request->user()->canManage('task', $company->id),
            403
        );

        // Important: project must belong to current company.
        $project = $company->projects()
            ->findOrFail($projectId);

        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|exists:users,id',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'status' => 'nullable|in:todo,in_progress,done',
            'due_date' => 'nullable|date',
        ]);

        // Important tenant check for assignee.
        if (! empty($data['assigned_to'])) {
            abort_unless(
                $company->users()
                    ->whereKey($data['assigned_to'])
                    ->exists(),
                422,
                'Selected employee does not belong to this company.'
            );
        }

        $task = $project->tasks()->create([
            ...$data,
            'company_id' => $company->id,
            'created_by' => $request->user()->id,
        ]);

        $this->log(
            $request,
            'task.created',
            $task
        );

        // Async notification.
        if ($task->assigned_to) {
            SendTaskAssignmentNotification::dispatch($task);
        }

        return response()->json(
            $task->load([
                'assignee:id,name',
                'project:id,name',
            ]),
            201
        );
    }

    /**
     * Update task.
     */
    public function update(Request $request, int $id)
    {
        $company = $request->user()
            ->companies()
            ->firstOrFail();

        // Tenant isolation.
        $task = $company->tasks()
            ->findOrFail($id);

        Gate::forUser($request->user())
            ->authorize('update', $task);

        $old = $task->toArray();

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:200',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|exists:users,id',
            'priority' => 'sometimes|in:low,medium,high,urgent',
            'status' => 'sometimes|in:todo,in_progress,done',
            'due_date' => 'nullable|date',
        ]);

        // Tenant check when changing assignee.
        if (
            array_key_exists('assigned_to', $data)
            && $data['assigned_to']
        ) {
            abort_unless(
                $company->users()
                    ->whereKey($data['assigned_to'])
                    ->exists(),
                422,
                'Selected employee does not belong to this company.'
            );
        }

        $task->update($data);

        $this->log(
            $request,
            'task.updated',
            $task,
            $old
        );

        // Notify only when assignment changed.
        if (
            $task->wasChanged('assigned_to')
            && $task->assigned_to
        ) {
            SendTaskAssignmentNotification::dispatch($task);
        }

        return $task->load([
            'assignee:id,name',
            'project:id,name',
        ]);
    }

    /**
     * Delete task.
     */
    public function destroy(Request $request, int $id)
    {
        $company = $request->user()
            ->companies()
            ->firstOrFail();

        // Tenant isolation.
        $task = $company->tasks()
            ->findOrFail($id);

        Gate::forUser($request->user())
            ->authorize('delete', $task);

        $old = $task->toArray();

        $task->delete();

        ActivityLog::create([
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'action' => 'task.deleted',
            'entity_type' => Task::class,
            'entity_id' => $id,
            'old_values' => $old,
            'new_values' => null,
        ]);

        return response()->json([
            'message' => 'Task deleted successfully.',
        ]);
    }

    private function log(
        Request $request,
        string $action,
        Task $task,
        ?array $old = null
    ) {
        ActivityLog::create([
            'company_id' => $task->company_id,
            'user_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => Task::class,
            'entity_id' => $task->id,
            'old_values' => $old,
            'new_values' => $task->toArray(),
        ]);
    }
}
