<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'phone',
        'bio',
    ];

    #[Hidden(['password', 'remember_token'])]
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_users')
            ->withPivot('role_id')
            ->withTimestamps();
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'company_users')
            ->withPivot('company_id');
    }

    public function assignedTasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'tasks', 'assigned_to');
    }

    /*
    |--------------------------------------------------------------------------
    | Role Helpers
    |--------------------------------------------------------------------------
    */

    public function hasRole(string $role, int $companyId): bool
    {
        return $this->roles()
            ->where('name', $role)
            ->wherePivot('company_id', $companyId)
            ->exists();
    }

    public function canManage(string $ability, int $companyId): bool
    {
        $roles = $this->roles()
            ->wherePivot('company_id', $companyId)
            ->pluck('name');

        return $roles->contains('Owner')
            || $roles->contains('Admin')
            || ($roles->contains('Manager') && in_array($ability, ['project', 'task', 'report', 'users']))
            || ($roles->contains('Employee') && in_array($ability, ['task.update', 'comment']));
    }

    public function getRoleForCompany(int $companyId): ?string
    {
        return $this->roles()
            ->wherePivot('company_id', $companyId)
            ->value('name');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function ownsCompany(int $companyId): bool
    {
        return $this->hasRole('Owner', $companyId);
    }

    public function memberOfCompany(int $companyId): bool
    {
        return $this->companies()->whereKey($companyId)->exists();
    }
}
