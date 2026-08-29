<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TaskComment;
use Illuminate\Http\Request;

class TaskCommentController extends Controller
{
    /**
     * List comments for a task.
     */
    public function index(Request $request, int $taskId)
    {
        $task = $request->user()
            ->companies()
            ->firstOrFail()
            ->tasks()
            ->findOrFail($taskId);

        return $task->comments()
            ->with('user:id,name')
            ->latest()
            ->paginate(20);
    }

    /**
     * Create a new comment on a task.
     */
    public function store(Request $request, int $taskId)
    {
        $task = $request->user()
            ->companies()
            ->firstOrFail()
            ->tasks()
            ->findOrFail($taskId);

        abort_unless(
            $request->user()->canManage('comment', $task->company_id)
                || $task->assigned_to === $request->user()->id
                || $task->created_by === $request->user()->id,
            403
        );

        $data = $request->validate([
            'body' => 'required|string|max:5000',
        ]);

        $comment = $task->comments()->create([
            'company_id' => $task->company_id,
            'user_id' => $request->user()->id,
            ...$data,
        ]);

        ActivityLog::create([
            'company_id' => $task->company_id,
            'user_id' => $request->user()->id,
            'action' => 'comment.created',
            'entity_type' => TaskComment::class,
            'entity_id' => $comment->id,
            'old_values' => null,
            'new_values' => $comment->toArray(),
        ]);

        return response()->json(
            $comment->load('user:id,name'),
            201
        );
    }

    /**
     * Delete a comment.
     */
    public function destroy(Request $request, int $taskId, int $commentId)
    {
        $task = $request->user()
            ->companies()
            ->firstOrFail()
            ->tasks()
            ->findOrFail($taskId);

        $comment = $task->comments()->findOrFail($commentId);

        // Only comment author or managers can delete
        abort_unless(
            $comment->user_id === $request->user()->id
                || $request->user()->canManage('task', $task->company_id),
            403
        );

        $old = $comment->toArray();
        $comment->delete();

        ActivityLog::create([
            'company_id' => $task->company_id,
            'user_id' => $request->user()->id,
            'action' => 'comment.deleted',
            'entity_type' => TaskComment::class,
            'entity_id' => $commentId,
            'old_values' => $old,
            'new_values' => null,
        ]);

        return response()->json([
            'message' => 'Comment deleted successfully.',
        ]);
    }
}
