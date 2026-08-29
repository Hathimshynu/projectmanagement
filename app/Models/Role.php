<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description'];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_users')
            ->withPivot('company_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public static function defaultRoles(): array
    {
        return [
            ['name' => 'Owner', 'description' => 'Full access to all company features and settings.'],
            ['name' => 'Admin', 'description' => 'Can manage users, projects, and tasks.'],
            ['name' => 'Manager', 'description' => 'Can manage projects and tasks.'],
            ['name' => 'Employee', 'description' => 'Can view assigned tasks and add comments.'],
        ];
    }
}
