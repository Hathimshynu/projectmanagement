<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeLog;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * Project overview report.
     */
    public function project(Request $request, int $projectId)
    {
        $company = $request->user()->companies()->firstOrFail();
        $project = $company->projects()->findOrFail($projectId);

        $tasks = $project->tasks();
        $totalTasks = (clone $tasks)->count();
        $completedTasks = (clone $tasks)->where('status', 'done')->count();
        $inProgressTasks = (clone $tasks)->where('status', 'in_progress')->count();
        $overdueTasks = (clone $tasks)
            ->where('status', '!=', 'done')
            ->where('due_date', '<', now())
            ->count();

        // Time stats for project tasks
        $timeStats = TimeLog::where('company_id', $company->id)
            ->whereIn('task_id', $project->tasks()->pluck('id'))
            ->selectRaw('
                COALESCE(SUM(duration_minutes), 0) as total_minutes,
                COUNT(*) as total_entries,
                COUNT(DISTINCT user_id) as contributors
            ')
            ->first();

        // Time by user
        $timeByUser = TimeLog::where('time_logs.company_id', $company->id)
            ->whereIn('time_logs.task_id', $project->tasks()->pluck('id'))
            ->join('users', 'time_logs.user_id', '=', 'users.id')
            ->selectRaw('
                users.id as user_id,
                users.name as user_name,
                COALESCE(SUM(time_logs.duration_minutes), 0) as total_minutes
            ')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_minutes')
            ->get();

        // Time by priority
        $timeByPriority = TimeLog::where('time_logs.company_id', $company->id)
            ->whereIn('time_logs.task_id', $project->tasks()->pluck('id'))
            ->join('tasks', 'time_logs.task_id', '=', 'tasks.id')
            ->selectRaw('
                tasks.priority,
                COALESCE(SUM(time_logs.duration_minutes), 0) as total_minutes
            ')
            ->groupBy('tasks.priority')
            ->get();

        return [
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
                'status' => $project->status,
                'start_date' => $project->start_date,
                'end_date' => $project->end_date,
                'progress' => $project->progress,
            ],
            'tasks' => [
                'total' => $totalTasks,
                'completed' => $completedTasks,
                'in_progress' => $inProgressTasks,
                'overdue' => $overdueTasks,
                'completion_rate' => $totalTasks > 0
                    ? round(($completedTasks / $totalTasks) * 100, 2)
                    : 0,
            ],
            'time' => [
                'total_minutes' => $timeStats->total_minutes,
                'total_hours' => round($timeStats->total_minutes / 60, 2),
                'total_entries' => $timeStats->total_entries,
                'contributors' => $timeStats->contributors,
                'by_user' => $timeByUser,
                'by_priority' => $timeByPriority,
            ],
        ];
    }

    /**
     * Company-wide time summary report.
     */
    public function timeSummary(Request $request)
    {
        $company = $request->user()->companies()->firstOrFail();

        $dateFrom = $request->input('from', now()->subDays(30)->toDateString());
        $dateTo = $request->input('to', now()->toDateString());

        // Overall time stats
        $timeStats = TimeLog::where('company_id', $company->id)
            ->whereBetween('started_at', [$dateFrom, now()->endOfDay()->subSeconds(1)->addDay()])
            ->selectRaw('
                COALESCE(SUM(duration_minutes), 0) as total_minutes,
                COUNT(*) as total_entries,
                COUNT(DISTINCT user_id) as active_users,
                COUNT(DISTINCT task_id) as tasks_tracked
            ')
            ->first();

        // Time by user
        $timeByUser = TimeLog::where('time_logs.company_id', $company->id)
            ->whereBetween('time_logs.started_at', [$dateFrom, now()->endOfDay()->subSeconds(1)->addDay()])
            ->join('users', 'time_logs.user_id', '=', 'users.id')
            ->selectRaw('
                users.id as user_id,
                users.name as user_name,
                COALESCE(SUM(time_logs.duration_minutes), 0) as total_minutes,
                COUNT(time_logs.id) as entries
            ')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_minutes')
            ->get();

        // Time by project
        $timeByProject = TimeLog::where('time_logs.company_id', $company->id)
            ->whereBetween('time_logs.started_at', [$dateFrom, now()->endOfDay()->subSeconds(1)->addDay()])
            ->join('tasks', 'time_logs.task_id', '=', 'tasks.id')
            ->join('projects', 'tasks.project_id', '=', 'projects.id')
            ->selectRaw('
                projects.id as project_id,
                projects.name as project_name,
                COALESCE(SUM(time_logs.duration_minutes), 0) as total_minutes,
                COUNT(time_logs.id) as entries
            ')
            ->groupBy('projects.id', 'projects.name')
            ->orderByDesc('total_minutes')
            ->get();

        // Daily breakdown
        $dailyBreakdown = TimeLog::where('company_id', $company->id)
            ->whereBetween('started_at', [$dateFrom, now()->endOfDay()->subSeconds(1)->addDay()])
            ->selectRaw('
                DATE(started_at) as date,
                COALESCE(SUM(duration_minutes), 0) as total_minutes
            ')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'period' => [
                'from' => $dateFrom,
                'to' => $dateTo,
            ],
            'summary' => [
                'total_minutes' => $timeStats->total_minutes,
                'total_hours' => round($timeStats->total_minutes / 60, 2),
                'total_entries' => $timeStats->total_entries,
                'active_users' => $timeStats->active_users,
                'tasks_tracked' => $timeStats->tasks_tracked,
            ],
            'by_user' => $timeByUser,
            'by_project' => $timeByProject,
            'daily_breakdown' => $dailyBreakdown,
        ];
    }

    /**
     * User workload report.
     */
    public function userWorkload(Request $request, ?int $userId = null)
    {
        $company = $request->user()->companies()->firstOrFail();
        $userId = $userId ?? $request->user()->id;

        // Validate the user belongs to the company
        $company->users()->whereKey($userId)->firstOrFail();

        $assignedTasks = Task::where('company_id', $company->id)
            ->where('assigned_to', $userId);

        $totalAssigned = (clone $assignedTasks)->count();
        $todoTasks = (clone $assignedTasks)->where('status', 'todo')->count();
        $inProgressTasks = (clone $assignedTasks)->where('status', 'in_progress')->count();
        $completedTasks = (clone $assignedTasks)->where('status', 'done')->count();
        $overdueTasks = (clone $assignedTasks)
            ->where('status', '!=', 'done')
            ->where('due_date', '<', now())
            ->count();

        // Time logged by user
        $timeStats = TimeLog::where('company_id', $company->id)
            ->where('user_id', $userId)
            ->selectRaw('
                COALESCE(SUM(duration_minutes), 0) as total_minutes,
                COUNT(*) as total_entries
            ')
            ->first();

        // Time logged this week
        $thisWeek = TimeLog::where('company_id', $company->id)
            ->where('user_id', $userId)
            ->where('started_at', '>=', now()->startOfWeek())
            ->selectRaw('COALESCE(SUM(duration_minutes), 0) as minutes')
            ->value('minutes');

        // Time logged today
        $today = TimeLog::where('company_id', $company->id)
            ->where('user_id', $userId)
            ->whereDate('started_at', today())
            ->selectRaw('COALESCE(SUM(duration_minutes), 0) as minutes')
            ->value('minutes');

        // Priority breakdown
        $priorityBreakdown = (clone $assignedTasks)
            ->where('status', '!=', 'done')
            ->selectRaw('priority, count(*) as count')
            ->groupBy('priority')
            ->pluck('count', 'priority');

        // Upcoming deadlines (next 7 days)
        $upcomingDeadlines = (clone $assignedTasks)
            ->where('status', '!=', 'done')
            ->where('due_date', '>=', now())
            ->where('due_date', '<=', now()->addDays(7))
            ->orderBy('due_date')
            ->limit(5)
            ->get(['id', 'title', 'priority', 'status', 'due_date']);

        return [
            'user_id' => $userId,
            'tasks' => [
                'total' => $totalAssigned,
                'todo' => $todoTasks,
                'in_progress' => $inProgressTasks,
                'completed' => $completedTasks,
                'overdue' => $overdueTasks,
            ],
            'time' => [
                'total_minutes' => $timeStats->total_minutes,
                'total_hours' => round($timeStats->total_minutes / 60, 2),
                'this_week_minutes' => $thisWeek,
                'this_week_hours' => round($thisWeek / 60, 2),
                'today_minutes' => $today,
                'today_hours' => round($today / 60, 2),
                'total_entries' => $timeStats->total_entries,
            ],
            'priority_breakdown' => $priorityBreakdown,
            'upcoming_deadlines' => $upcomingDeadlines,
        ];
    }
}
