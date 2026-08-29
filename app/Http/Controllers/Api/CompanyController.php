<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CompanyController extends Controller
{
    /**
     * Get the authenticated user's current company.
     */
    public function show(Request $request)
    {
        $company = $request->user()->companies()->firstOrFail();

        return [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'slug' => $company->slug,
                'description' => $company->description,
                'logo' => $company->logo,
                'website' => $company->website,
                'email' => $company->email,
                'is_active' => $company->is_active,
                'created_at' => $company->created_at,
                'member_count' => $company->users()->count(),
                'project_count' => $company->projects()->count(),
                'task_count' => $company->tasks()->count(),
            ],
        ];
    }

    /**
     * List all companies (for registration / company selection).
     */
    public function listAll(Request $request)
    {
        $companies = Company::query()
            ->where('is_active', true)
            ->select('id', 'name', 'slug', 'description')
            ->orderBy('name')
            ->get();

        return ['data' => $companies];
    }

    /**
     * Create a new company.
     *
     * Only Owner role can create companies.
     * Current authenticated user becomes Owner of the new company.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        // Only users with Owner role in at least one company can create new companies
        if (! $user->roles()->where('name', 'Owner')->exists()) {
            abort(403, 'Only company owners can create new companies.');
        }

        $data = $request->validate([
            'name' => 'required|string|max:160',
            'description' => 'nullable|string|max:500',
            'website' => 'nullable|url|max:255',
            'email' => 'nullable|email|max:191',
        ]);

        $company = DB::transaction(function () use ($data, $user) {
            $company = Company::create([
                'name' => $data['name'],
                'slug' => Str::slug($data['name']).'-'.uniqid(),
                'description' => $data['description'] ?? null,
                'website' => $data['website'] ?? null,
                'email' => $data['email'] ?? null,
            ]);

            $ownerRole = Role::where('name', 'Owner')->firstOrFail();

            $company->users()->attach($user->id, [
                'role_id' => $ownerRole->id,
            ]);

            ActivityLog::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'action' => 'company.created',
                'entity_type' => Company::class,
                'entity_id' => $company->id,
                'old_values' => null,
                'new_values' => $company->toArray(),
            ]);

            return $company;
        });

        return response()->json([
            'message' => 'Company created successfully.',
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'slug' => $company->slug,
                'description' => $company->description,
                'role' => 'Owner',
            ],
        ], 201);
    }

    /**
     * Update company details.
     */
    public function update(Request $request)
    {
        $company = $request->user()->companies()->firstOrFail();

        abort_unless(
            $request->user()->hasRole('Owner', $company->id),
            403,
            'Only the company owner can update company settings.'
        );

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:160',
            'description' => 'nullable|string|max:500',
            'logo' => 'nullable|string|max:500',
            'website' => 'nullable|url|max:255',
            'email' => 'nullable|email|max:191',
        ]);

        $old = $company->toArray();
        $company->update($data);

        ActivityLog::create([
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'action' => 'company.updated',
            'entity_type' => Company::class,
            'entity_id' => $company->id,
            'old_values' => $old,
            'new_values' => $company->toArray(),
        ]);

        return [
            'message' => 'Company updated successfully.',
            'company' => $company->fresh(),
        ];
    }
}
