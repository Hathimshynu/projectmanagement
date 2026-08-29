<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    /**
     * List attachments for a task.
     */
    public function index(Request $request, int $taskId)
    {
        $task = $request->user()
            ->companies()
            ->firstOrFail()
            ->tasks()
            ->findOrFail($taskId);

        return $task->attachments()
            ->with('uploader:id,name')
            ->latest()
            ->paginate(20);
    }

    /**
     * Store a new attachment for a task.
     */
    public function store(Request $request, int $taskId)
    {
        $company = $request->user()->companies()->firstOrFail();

        // Verify task belongs to same company
        $task = $company->tasks()->findOrFail($taskId);

        abort_unless(
            $request->user()->canManage('task', $company->id)
                || $task->assigned_to === $request->user()->id,
            403
        );

        $request->validate([
            'file' => 'required|file|max:10240', // 10MB max
        ]);

        $file = $request->file('file');
        $path = $file->store('attachments/'.$company->id.'/'.$taskId, 'public');

        $attachment = Attachment::create([
            'company_id' => $company->id,
            'task_id' => $task->id,
            'uploaded_by' => $request->user()->id,
            'name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);

        ActivityLog::create([
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'action' => 'attachment.uploaded',
            'entity_type' => Attachment::class,
            'entity_id' => $attachment->id,
            'old_values' => null,
            'new_values' => $attachment->toArray(),
        ]);

        return response()->json([
            'message' => 'Attachment uploaded successfully.',
            'attachment' => $attachment->load('uploader:id,name'),
        ], 201);
    }

    /**
     * Delete an attachment.
     */
    public function destroy(Request $request, int $id)
    {
        $company = $request->user()->companies()->firstOrFail();

        $attachment = Attachment::where('company_id', $company->id)
            ->findOrFail($id);

        abort_unless(
            $request->user()->canManage('task', $company->id)
                || $attachment->uploaded_by === $request->user()->id,
            403
        );

        // Delete from storage
        if (Storage::disk('public')->exists($attachment->path)) {
            Storage::disk('public')->delete($attachment->path);
        }

        $attachment->delete();

        return response()->json([
            'message' => 'Attachment deleted successfully.',
        ]);
    }
}
