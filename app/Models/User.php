<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    public function companies() { return $this->belongsToMany(Company::class, 'company_users')->withPivot('role_id')->withTimestamps(); }
    public function roles() { return $this->belongsToMany(Role::class, 'company_users')->withPivot('company_id'); }
    public function hasRole(string $role, int $companyId): bool { return $this->roles()->where('name', $role)->wherePivot('company_id', $companyId)->exists(); }
    public function canManage(string $ability, int $companyId): bool
    {
        $roles = $this->roles()->wherePivot('company_id', $companyId)->pluck('name');
        return $roles->contains('Owner') || ($roles->contains('Admin')) || ($roles->contains('Manager') && in_array($ability, ['project', 'task', 'report'])) || ($roles->contains('Employee') && in_array($ability, ['task.update', 'comment']));
    }
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
