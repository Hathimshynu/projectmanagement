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
    public function show(Request $request)
    {
        return $request->user()
            ->companies()
            ->firstOrFail();
    }

    /**
     * Create a new company.
     *
     * Current authenticated user becomes Owner.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:160',
        ]);

        $user = $request->user();

        $company = DB::transaction(function () use ($data, $user) {

            $company = Company::create([
                'name' => $data['name'],
                'slug' => Str::slug($data['name']) . '-' . uniqid(),
            ]);

            $ownerRole = Role::where('name', 'Owner')
                ->firstOrFail();

            $company->users()->attach(
                $user->id,
                [
                    'role_id' => $ownerRole->id,
                ]
            );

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
                'role' => 'Owner',
            ],
        ], 201);
    }

    public function update(Request $request)
    {
        $company = $request->user()
            ->companies()
            ->firstOrFail();

        abort_unless(
            $request->user()->hasRole(
                'Owner',
                $company->id
            ),
            403
        );

        $data = $request->validate([
            'name' => 'required|string|max:160',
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

        return $company;
    }
}