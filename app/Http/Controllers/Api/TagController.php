<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TagController extends Controller
{
    /**
     * List tags for the company.
     */
    public function index(Request $request)
    {
        $company = $request->user()->companies()->firstOrFail();

        $query = $company->tags()
            ->withCount('tasks');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->input('search').'%');
        }

        return $query->orderBy('name')
            ->paginate(min($request->integer('per_page', 50), 100));
    }

    /**
     * Create a new tag.
     */
    public function store(Request $request): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();

        abort_unless(
            $request->user()->canManage('project', $company->id),
            403
        );

        $data = $request->validate([
            'name' => 'required|string|max:50',
            'color' => 'nullable|string|max:7',
        ]);

        $tag = $company->tags()->create($data);

        return response()->json($tag, 201);
    }

    /**
     * Update a tag.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();

        abort_unless(
            $request->user()->canManage('project', $company->id),
            403
        );

        $tag = $company->tags()->findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:50',
            'color' => 'nullable|string|max:7',
        ]);

        $tag->update($data);

        return response()->json($tag);
    }

    /**
     * Delete a tag.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();

        abort_unless(
            $request->user()->canManage('project', $company->id),
            403
        );

        $tag = $company->tags()->findOrFail($id);
        $tag->delete();

        return response()->json([
            'message' => 'Tag deleted.',
        ]);
    }

    /**
     * Attach tags to a task.
     */
    public function attachToTask(Request $request, int $taskId): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();
        $task = $company->tasks()->findOrFail($taskId);

        $data = $request->validate([
            'tag_ids' => 'required|array|min:1',
            'tag_ids.*' => 'exists:tags,id',
        ]);

        // Verify all tags belong to the company
        $companyTagIds = $company->tags()->pluck('id');
        $validTagIds = collect($data['tag_ids'])->intersect($companyTagIds);

        $task->tags()->syncWithoutDetaching($validTagIds);

        return response()->json([
            'message' => 'Tags attached.',
            'tags' => $task->fresh('tags'),
        ]);
    }

    /**
     * Detach tags from a task.
     */
    public function detachFromTask(Request $request, int $taskId): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();
        $task = $company->tasks()->findOrFail($taskId);

        $data = $request->validate([
            'tag_ids' => 'required|array|min:1',
            'tag_ids.*' => 'exists:tags,id',
        ]);

        $task->tags()->detach($data['tag_ids']);

        return response()->json([
            'message' => 'Tags detached.',
            'tags' => $task->fresh('tags'),
        ]);
    }
}
