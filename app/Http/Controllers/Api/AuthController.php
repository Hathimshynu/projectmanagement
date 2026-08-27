<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) throw ValidationException::withMessages(['email' => ['Invalid credentials.']]);
        return $this->authenticatedResponse($user);
    }

    public function logout(Request $request) { $request->user()->tokens()->delete(); return ['message' => 'Logged out']; }

    public function user(Request $request): array
    {
        $user = $request->user();
        return ['user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'companies' => $user->companies()->get()->map(fn ($company) => ['id' => $company->id, 'name' => $company->name, 'slug' => $company->slug, 'role' => Role::find($company->pivot->role_id)?->name])->values()]];
    }

    public function register(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|unique:users', 'password' => 'required|string|min:8', 'company_name' => 'required|string|max:160']);
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $company = Company::create(['name' => $data['company_name'], 'slug' => str($data['company_name'])->slug().'-'.uniqid()]);
        $role = Role::where('name', 'Owner')->firstOrCreate(['name' => 'Owner']);
        $company->users()->attach($user, ['role_id' => $role->id]);
        return response()->json($this->authenticatedResponse($user), 201);
    }

    private function authenticatedResponse(User $user): array
    {
        $companies = $user->companies()->get()->map(fn ($company) => [
            'id' => $company->id,
            'name' => $company->name,
            'slug' => $company->slug,
            'role' => Role::find($company->pivot->role_id)?->name,
        ])->values();

        return [
            'token' => $user->createToken('api')->plainTextToken,
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'companies' => $companies],
        ];
    }
}
