<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Get dashboard overview for the authenticated user's company.
     */
    public function index(Request $request)
    {
        $company = $request->user()->companies()->firstOrFail();
        $companyId = $company->id;

        // Project stats
        $totalProjects = Project::where('company_id', $companyId)->count();
        $activeProjects = Project::where('company_id', $companyId)->where('status', 'active')->count();
        $completedProjects = Project::where('company_id', $companyId)->where('status', 'completed')->count();

        // Task stats
        $totalTasks = Task::where('company_id', $companyId)->count();
        $todoTasks = Task::where('company_id', $companyId)->where('status', 'todo')->count();
        $inProgressTasks = Task::where('company_id', $companyId)->where('status', 'in_progress')->count();
        $doneTasks = Task::where('company_id', $companyId)->where('status', 'done')->count();
        $overdueTasks = Task::where('company_id', $companyId)
            ->where('status', '!=', 'done')
            ->where('due_date', '<', now())
            ->count();

        // Priority breakdown
        $priorityStats = Task::where('company_id', $companyId)
            ->selectRaw('priority, count(*) as count')
            ->groupBy('priority')
            ->pluck('count', 'priority');

        // Recent projects
        $recentProjects = Project::where('company_id', $companyId)
            ->withCount('tasks')
            ->latest()
            ->limit(5)
            ->get(['id', 'name', 'status', 'created_at']);

        // Recent tasks
        $recentTasks = Task::where('company_id', $companyId)
            ->with(['assignee:id,name', 'project:id,name'])
            ->latest()
            ->limit(10)
            ->get(['id', 'title', 'status', 'priority', 'due_date', 'created_at']);

        // My tasks (if employee or any role)
        $myTasks = Task::where('company_id', $companyId)
            ->where('assigned_to', $request->user()->id)
            ->with(['project:id,name'])
            ->pending()
            ->limit(5)
            ->get(['id', 'title', 'status', 'priority', 'due_date']);

        // Member count
        $memberCount = $company->users()->count();

        return [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'slug' => $company->slug,
            ],
            'stats' => [
                'total_projects' => $totalProjects,
                'active_projects' => $activeProjects,
                'completed_projects' => $completedProjects,
                'total_tasks' => $totalTasks,
                'todo_tasks' => $todoTasks,
                'in_progress_tasks' => $inProgressTasks,
                'done_tasks' => $doneTasks,
                'overdue_tasks' => $overdueTasks,
                'member_count' => $memberCount,
                'priority_stats' => $priorityStats,
            ],
            'recent_projects' => $recentProjects,
            'recent_tasks' => $recentTasks,
            'my_pending_tasks' => $myTasks,
        ];
    }
}
