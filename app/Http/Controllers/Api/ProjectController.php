<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Pagination\LengthAwarePaginator;

class ProjectController extends Controller
{
    private function company(Request $request) { return $request->user()->companies()->firstOrFail(); }
    public function index(Request $request) { $company = $this->company($request); $projects = collect(Cache::remember("projects:data:v2:{$company->id}", 60, fn () => $company->projects()->withCount('tasks')->latest()->get()->toArray())); $perPage = 15; $page = LengthAwarePaginator::resolveCurrentPage(); return new LengthAwarePaginator($projects->forPage($page, $perPage)->values(), $projects->count(), $perPage, $page, ['path' => $request->url(), 'query' => $request->query()]); }
    public function store(Request $request) { $company = $this->company($request); abort_unless($request->user()->canManage('project', $company->id), 403); $data = $request->validate(['name' => 'required|string|max:160', 'description' => 'nullable|string', 'status' => 'nullable|in:active,completed,archived']); $project = $company->projects()->create([...$data, 'created_by' => $request->user()->id]); $this->log($request, 'project.created', $project, null, $project->toArray()); Cache::forget("projects:data:v2:{$company->id}"); return response()->json($project, 201); }
    public function show(Request $request, int $id) { $project = $request->user()->companies()->firstOrFail()->projects()->with(['tasks.assignee'])->findOrFail($id); Gate::forUser($request->user())->authorize('view', $project); return $project; }
    public function update(Request $request, int $id) { $project = $request->user()->companies()->firstOrFail()->projects()->findOrFail($id); Gate::forUser($request->user())->authorize('update', $project); $old = $project->toArray(); $project->update($request->validate(['name' => 'sometimes|string|max:160', 'description' => 'nullable|string', 'status' => 'sometimes|in:active,completed,archived'])); $this->log($request, 'project.updated', $project, $old, $project->toArray()); Cache::forget("projects:data:v2:{$project->company_id}"); return $project; }
    private function log(Request $request, string $action, $entity, ?array $old, ?array $new) { ActivityLog::create(['company_id' => $entity->company_id, 'user_id' => $request->user()->id, 'action' => $action, 'entity_type' => $entity::class, 'entity_id' => $entity->id, 'old_values' => $old, 'new_values' => $new]); }
}
