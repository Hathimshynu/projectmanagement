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

    /**
     * List users in the company.
     */
    public function index(Request $request)
    {
        $company = $this->company($request);
        abort_unless($request->user()->canManage('users', $company->id), 403);

        $viewerRole = $request->user()->getRoleForCompany($company->id);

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
            ->get(['users.id', 'users.name', 'users.email', 'users.avatar', 'roles.name as role'])
            ->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'role' => $user->role,
            ])
            ->values();

        return ['data' => $users];
    }

    /**
     * Add a new user to the company.
     */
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

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $role = Role::where('name', $data['role'])->firstOrFail();

        $company->users()->attach($user, ['role_id' => $role->id]);

        ActivityLog::create([
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'action' => 'user.created',
            'entity_type' => User::class,
            'entity_id' => $user->id,
            'old_values' => null,
            'new_values' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role->name,
            ],
        ]);

        return response()->json([
            'message' => 'User added successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role->name,
            ],
        ], 201);
    }

    /**
     * Remove a user from the company.
     */
    public function destroy(Request $request, int $id)
    {
        $company = $this->company($request);
        abort_unless($request->user()->canManage('users', $company->id), 403);

        $user = $company->users()->whereKey($id)->firstOrFail();
        abort_if($user->id === $request->user()->id, 422, 'You cannot remove your own account.');

        $old = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ];

        $company->users()->detach($user);

        ActivityLog::create([
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'action' => 'user.removed',
            'entity_type' => User::class,
            'entity_id' => $user->id,
            'old_values' => $old,
            'new_values' => null,
        ]);

        return response()->json([
            'message' => 'User removed successfully.',
        ]);
    }
}
