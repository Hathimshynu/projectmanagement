<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Notifications\PasswordResetNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['Invalid credentials.']]);
        }

        return $this->authenticatedResponse($user);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return ['message' => 'Logged out'];
    }

    public function user(Request $request): array
    {
        $user = $request->user();

        return ['user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'companies' => $user->companies()->get()->map(fn ($company) => ['id' => $company->id, 'name' => $company->name, 'slug' => $company->slug, 'role' => Role::find($company->pivot->role_id)?->name])->values()]];
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:8',
            // Owner flow: create a new company
            'company_name' => 'required_without:company_id|string|max:160',
            // Non-owner flow: join an existing company
            'company_id' => 'required_without:company_name|exists:companies,id',
            'role' => 'required_with:company_id|in:Admin,Manager,Employee',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        if (! empty($data['company_name'])) {
            // Owner flow: create company and assign Owner role
            $company = Company::create([
                'name' => $data['company_name'],
                'slug' => Str::slug($data['company_name']).'-'.uniqid(),
            ]);
            $role = Role::where('name', 'Owner')->firstOrCreate(['name' => 'Owner']);
            $company->users()->attach($user, ['role_id' => $role->id]);
        } else {
            // Non-owner flow: join existing company with specified role
            $company = Company::findOrFail($data['company_id']);
            $role = Role::where('name', $data['role'])->firstOrFail();
            $company->users()->attach($user, ['role_id' => $role->id]);
        }

        return response()->json($this->authenticatedResponse($user), 201);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->input('email'))->first();

        if ($user) {
            $token = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => Hash::make($token),
                    'created_at' => Carbon::now(),
                ]
            );

            $user->notify(new PasswordResetNotification($token));
        }

        // Always return success to prevent email enumeration
        return ['message' => 'If an account with that email exists, a password reset link has been sent.'];
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $resetRecord = DB::table('password_reset_tokens')
            ->where('email', $data['email'])
            ->first();

        if (! $resetRecord || ! Hash::check($data['token'], $resetRecord->token)) {
            throw ValidationException::withMessages([
                'email' => ['The provided reset token is invalid or has expired.'],
            ]);
        }

        if (Carbon::parse($resetRecord->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')
                ->where('email', $data['email'])
                ->delete();

            throw ValidationException::withMessages([
                'email' => ['The reset token has expired. Please request a new one.'],
            ]);
        }

        $user = User::where('email', $data['email'])->firstOrFail();

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_reset_tokens')
            ->where('email', $data['email'])
            ->delete();

        return ['message' => 'Password has been reset successfully. You can now log in.'];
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
