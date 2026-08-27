<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class TaskCommentController extends Controller
{
    public function index(Request $request, int $taskId) { $task = $request->user()->companies()->firstOrFail()->tasks()->findOrFail($taskId); return $task->comments()->with('user:id,name')->latest()->paginate(20); }
    public function store(Request $request, int $taskId) { $task = $request->user()->companies()->firstOrFail()->tasks()->findOrFail($taskId); abort_unless($request->user()->canManage('comment', $task->company_id) || $task->assigned_to === $request->user()->id, 403); $data = $request->validate(['body' => 'required|string|max:5000']); $comment = $task->comments()->create(['company_id' => $task->company_id, 'user_id' => $request->user()->id, ...$data]); ActivityLog::create(['company_id' => $task->company_id, 'user_id' => $request->user()->id, 'action' => 'comment.created', 'entity_type' => $comment::class, 'entity_id' => $comment->id, 'new_values' => $comment->toArray()]); return response()->json($comment->load('user:id,name'), 201); }
}
