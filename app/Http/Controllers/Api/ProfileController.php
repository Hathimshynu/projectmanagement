<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * Get authenticated user's profile.
     */
    public function show(Request $request)
    {
        $user = $request->user();

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'phone' => $user->phone,
                'bio' => $user->bio,
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at,
                'companies' => $user->companies()->get()->map(fn ($company) => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'slug' => $company->slug,
                    'role' => $company->pivot->role ? $company->pivot->role->name : null,
                ])->values(),
            ],
        ];
    }

    /**
     * Update authenticated user's profile.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:120',
            'avatar' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:30',
            'bio' => 'nullable|string|max:1000',
        ]);

        $user = $request->user();
        $user->update($data);

        return [
            'message' => 'Profile updated successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'phone' => $user->phone,
                'bio' => $user->bio,
            ],
        ];
    }

    /**
     * Update authenticated user's password.
     */
    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect.',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        return [
            'message' => 'Password updated successfully.',
        ];
    }
}
