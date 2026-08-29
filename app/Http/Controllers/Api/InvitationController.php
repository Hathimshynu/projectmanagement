<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvitationController extends Controller
{
    /**
     * List invitations for the company.
     */
    public function index(Request $request)
    {
        $company = $request->user()->companies()->firstOrFail();
        abort_unless($request->user()->canManage('users', $company->id), 403);

        $invitations = Invitation::where('company_id', $company->id)
            ->with('inviter:id,name,email')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($inv) => [
                'id' => $inv->id,
                'email' => $inv->email,
                'role' => $inv->role,
                'invited_by' => $inv->inviter->name ?? 'Unknown',
                'status' => $inv->isAccepted() ? 'accepted' : ($inv->isExpired() ? 'expired' : 'pending'),
                'created_at' => $inv->created_at,
                'expires_at' => $inv->expires_at,
            ]);

        return ['data' => $invitations];
    }

    /**
     * Send an invitation to join the company.
     */
    public function store(Request $request)
    {
        $company = $request->user()->companies()->firstOrFail();
        abort_unless($request->user()->canManage('users', $company->id), 403);

        $data = $request->validate([
            'email' => 'required|email',
            'role' => 'required|in:Admin,Manager,Employee',
        ]);

        // Check if user is already a member
        $existingUser = User::where('email', $data['email'])->first();
        if ($existingUser && $company->users()->where('user_id', $existingUser->id)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['This user is already a member of this company.'],
            ]);
        }

        // Check for pending invitation
        $pendingInvitation = Invitation::where('company_id', $company->id)
            ->where('email', $data['email'])
            ->pending()
            ->first();

        if ($pendingInvitation) {
            throw ValidationException::withMessages([
                'email' => ['A pending invitation already exists for this email.'],
            ]);
        }

        $invitation = Invitation::create([
            'company_id' => $company->id,
            'invited_by' => $request->user()->id,
            'email' => $data['email'],
            'token' => Str::random(64),
            'role' => $data['role'],
            'expires_at' => now()->addDays(7),
        ]);

        // Send invitation email (to existing user or new user's email)
        $notifiable = $existingUser ?? new \stdClass;
        $notifiable->email = $data['email'];
        $notifiable->name = $existingUser?->name ?? $data['email'];

        Notification::route('mail', $data['email'])
            ->notify(new InvitationNotification($invitation));

        ActivityLog::create([
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'action' => 'invitation.sent',
            'entity_type' => Invitation::class,
            'entity_id' => $invitation->id,
            'old_values' => null,
            'new_values' => [
                'email' => $data['email'],
                'role' => $data['role'],
            ],
        ]);

        return response()->json([
            'message' => 'Invitation sent successfully.',
            'invitation' => [
                'id' => $invitation->id,
                'email' => $invitation->email,
                'role' => $invitation->role,
                'expires_at' => $invitation->expires_at,
            ],
        ], 201);
    }

    /**
     * Accept an invitation (public — user clicks link from email).
     */
    public function accept(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string',
        ]);

        $invitation = Invitation::where('token', $data['token'])
            ->pending()
            ->firstOrFail();

        if ($invitation->isExpired()) {
            throw ValidationException::withMessages([
                'token' => ['This invitation has expired.'],
            ]);
        }

        $user = $request->user();

        // If not authenticated, require the user to log in or register first
        if (! $user) {
            return [
                'requires_auth' => true,
                'message' => 'Please log in or register to accept this invitation.',
                'invitation_token' => $invitation->token,
            ];
        }

        // Check if the logged-in user's email matches the invitation
        if ($user->email !== $invitation->email) {
            throw ValidationException::withMessages([
                'email' => ['This invitation was sent to '.$invitation->email.'. Please log in with that account.'],
            ]);
        }

        // Check if already a member
        if ($invitation->company->users()->where('user_id', $user->id)->exists()) {
            $invitation->update(['accepted_at' => now()]);

            return ['message' => 'You are already a member of this company.'];
        }

        // Attach user to company
        $role = Role::where('name', $invitation->role)->firstOrFail();

        DB::transaction(function () use ($invitation, $user, $role) {
            $invitation->company->users()->attach($user, ['role_id' => $role->id]);
            $invitation->update(['accepted_at' => now()]);

            ActivityLog::create([
                'company_id' => $invitation->company_id,
                'user_id' => $user->id,
                'action' => 'invitation.accepted',
                'entity_type' => Invitation::class,
                'entity_id' => $invitation->id,
                'old_values' => null,
                'new_values' => [
                    'email' => $user->email,
                    'role' => $invitation->role,
                ],
            ]);
        });

        return ['message' => "You have joined {$invitation->company->name} as {$invitation->role}."];
    }

    /**
     * Revoke / delete a pending invitation.
     */
    public function revoke(Request $request, int $id)
    {
        $company = $request->user()->companies()->firstOrFail();
        abort_unless($request->user()->canManage('users', $company->id), 403);

        $invitation = Invitation::where('company_id', $company->id)
            ->whereKey($id)
            ->firstOrFail();

        abort_if($invitation->isAccepted(), 422, 'Cannot revoke an accepted invitation.');

        $invitation->delete();

        return ['message' => 'Invitation revoked.'];
    }
}
