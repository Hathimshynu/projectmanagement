<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    private function company(Request $request)
    {
        return $request->user()->companies()->firstOrFail();
    }

    public function index(Request $request)
    {
        $company = $this->company($request);
        abort_unless($request->user()->canManage('users', $company->id), 403);

        $viewerRole = Role::query()
            ->join('company_users', 'roles.id', '=', 'company_users.role_id')
            ->where('company_users.company_id', $company->id)
            ->where('company_users.user_id', $request->user()->id)
            ->value('roles.name');

        $visibleRoles = match ($viewerRole) {
            'Owner' => ['Admin', 'Manager', 'Employee'],
            'Admin' => ['Employee'],
            default => [],
        };

        $users = User::query()
            ->join('company_users', 'users.id', '=', 'company_users.user_id')
            ->join('roles', 'roles.id', '=', 'company_users.role_id')
            ->where('company_users.company_id', $company->id)
            ->whereIn('roles.name', $visibleRoles)
            ->orderBy('users.name')
            ->get(['users.id', 'users.name', 'users.email', 'roles.name as role'])
            ->map(fn ($user) => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ])->values();

        return ['data' => $users];
    }

    public function store(Request $request)
    {
        $company = $this->company($request);
        abort_unless($request->user()->canManage('users', $company->id), 403);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:Admin,Manager,Employee',
        ]);
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password'])]);
        $role = Role::where('name', $data['role'])->firstOrFail();
        $company->users()->attach($user, ['role_id' => $role->id]);
        ActivityLog::create(['company_id' => $company->id, 'user_id' => $request->user()->id, 'action' => 'user.created', 'entity_type' => User::class, 'entity_id' => $user->id, 'new_values' => ['name' => $user->name, 'email' => $user->email, 'role' => $role->name]]);

        return response()->json(['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $role->name], 201);
    }

    public function destroy(Request $request, int $id)
    {
        $company = $this->company($request);
        abort_unless($request->user()->canManage('users', $company->id), 403);
        $user = $company->users()->whereKey($id)->firstOrFail();
        abort_if($user->id === $request->user()->id, 422, 'You cannot remove your own account.');
        $company->users()->detach($user);

        return response()->noContent();
    }
}
