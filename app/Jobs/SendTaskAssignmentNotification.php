<?php

namespace App\Jobs;

use App\Models\Task;
use App\Notifications\TaskAssignedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendTaskAssignmentNotification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public Task $task)
    {
        $this->task->load('assignee');
        $this->task->assignee?->notify(new TaskAssignedNotification($this->task));
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        //
    }
}
