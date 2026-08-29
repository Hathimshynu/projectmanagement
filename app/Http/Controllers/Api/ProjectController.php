<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    private function company(Request $request)
    {
        return $request->user()->companies()->firstOrFail();
    }

    /**
     * List all projects for the company.
     */
    public function index(Request $request)
    {
        $company = $this->company($request);

        $query = $company->projects()->withCount('tasks');

        // Search
        if ($search = $request->string('search')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Sort
        $allowedSorts = ['created_at', 'name', 'status', 'start_date', 'end_date'];
        $sort = $request->input('sort', 'created_at');
        $direction = $request->input('direction', 'desc') === 'asc' ? 'asc' : 'desc';

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'created_at';
        }

        $projects = $query->orderBy($sort, $direction)->paginate(
            min($request->integer('per_page', 15), 50)
        );

        return $projects;
    }

    /**
     * Create a new project.
     */
    public function store(Request $request)
    {
        $company = $this->company($request);

        abort_unless($request->user()->canManage('project', $company->id), 403);

        $data = $request->validate([
            'name' => 'required|string|max:160',
            'description' => 'nullable|string|max:2000',
            'status' => 'nullable|in:active,completed,archived',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'budget' => 'nullable|integer|min:0',
        ]);

        $project = $company->projects()->create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        $this->log($request, 'project.created', $project, null, $project->toArray());

        return response()->json($project, 201);
    }

    /**
     * Show a single project with tasks.
     */
    public function show(Request $request, int $id)
    {
        $project = $request->user()
            ->companies()
            ->firstOrFail()
            ->projects()
            ->with([
                'tasks.assignee:id,name',
                'tasks.project:id,name',
                'creator:id,name',
            ])
            ->withCount('tasks')
            ->findOrFail($id);

        Gate::forUser($request->user())->authorize('view', $project);

        return $project;
    }

    /**
     * Update a project.
     */
    public function update(Request $request, int $id)
    {
        $project = $request->user()
            ->companies()
            ->firstOrFail()
            ->projects()
            ->findOrFail($id);

        Gate::forUser($request->user())->authorize('update', $project);

        $old = $project->toArray();

        $project->update($request->validate([
            'name' => 'sometimes|required|string|max:160',
            'description' => 'nullable|string|max:2000',
            'status' => 'sometimes|in:active,completed,archived',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'budget' => 'nullable|integer|min:0',
            'progress' => 'nullable|numeric|min:0|max:100',
        ]));

        $this->log($request, 'project.updated', $project, $old, $project->toArray());

        Cache::forget("projects:data:v2:{$project->company_id}");

        return $project->fresh();
    }

    /**
     * Delete a project and its tasks.
     */
    public function destroy(Request $request, int $id)
    {
        $project = $request->user()
            ->companies()
            ->firstOrFail()
            ->projects()
            ->findOrFail($id);

        Gate::forUser($request->user())->authorize('delete', $project);

        $old = $project->toArray();

        $project->delete();

        ActivityLog::create([
            'company_id' => $project->company_id,
            'user_id' => $request->user()->id,
            'action' => 'project.deleted',
            'entity_type' => Project::class,
            'entity_id' => $id,
            'old_values' => $old,
            'new_values' => null,
        ]);

        Cache::forget("projects:data:v2:{$project->company_id}");

        return response()->json([
            'message' => 'Project deleted successfully.',
        ]);
    }

    private function log(Request $request, string $action, $entity, ?array $old, ?array $new)
    {
        ActivityLog::create([
            'company_id' => $entity->company_id,
            'user_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => $entity::class,
            'entity_id' => $entity->id,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}
