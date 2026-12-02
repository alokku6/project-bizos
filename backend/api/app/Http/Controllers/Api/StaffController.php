<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    /**
     * List all staff members of the current business.
     */
    public function index(Request $request)
    {
        $business = $request->attributes->get('currentBusiness');

        $staff = DB::table('business_users')
            ->join('users', 'users.id', '=', 'business_users.user_id')
            ->leftJoin('roles', 'roles.id', '=', 'business_users.role_id')
            ->where('business_users.business_id', $business->id)
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'business_users.role_id',
                'roles.name as role_name',
                'roles.slug as role_slug',
                'business_users.status',
                'business_users.joined_at'
            )
            ->orderBy('users.name')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Staff list fetched successfully',
            'data' => $staff,
        ]);
    }

    /**
     * Add an existing registered user to the business.
     */
    public function store(Request $request)
    {
        $business = $request->attributes->get('currentBusiness');

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role' => [
                'required',
                Rule::in(['manager', 'cashier', 'staff']),
            ],
        ]);

        $user = User::where('email', $validated['email'])->first();

        $existingMembership = DB::table('business_users')
            ->where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($existingMembership) {
            return response()->json([
                'success' => false,
                'message' => 'This user is already a member of this business.',
            ], 409);
        }

        $role = Role::where('business_id', $business->id)
            ->where('slug', $validated['role'])
            ->first();

        if (!$role) {
            return response()->json([
                'success' => false,
                'message' => 'Selected role is not configured for this business.',
            ], 422);
        }

        DB::table('business_users')->insert([
            'business_id' => $business->id,
            'user_id' => $user->id,
            'role' => $role->slug,
            'role_id' => $role->id,
            'status' => 'active',
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Staff member added successfully',
            'data' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role->name,
            ],
        ], 201);
    }

    /**
     * Update a staff member's role.
     */
    public function updateRole(Request $request, $staffId)
    {
        $business = $request->attributes->get('currentBusiness');

        $validated = $request->validate([
            'role' => [
                'required',
                Rule::in(['manager', 'cashier', 'staff']),
            ],
        ]);

        $membership = DB::table('business_users')
            ->where('business_id', $business->id)
            ->where('user_id', $staffId)
            ->first();

        if (!$membership) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found.',
            ], 404);
        }

        $currentRole = Role::where('business_id', $business->id)
            ->where('id', $membership->role_id)
            ->first();

        if ($currentRole && $currentRole->slug === 'owner') {
            return response()->json([
                'success' => false,
                'message' => 'Owner role cannot be changed.',
            ], 403);
        }

        $newRole = Role::where('business_id', $business->id)
            ->where('slug', $validated['role'])
            ->first();

        if (!$newRole) {
            return response()->json([
                'success' => false,
                'message' => 'Selected role is not configured for this business.',
            ], 422);
        }

        DB::table('business_users')
            ->where('business_id', $business->id)
            ->where('user_id', $staffId)
            ->update([
                'role' => $newRole->slug,
                'role_id' => $newRole->id,
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Staff role updated successfully',
        ]);
    }

    /**
     * Activate or deactivate a staff member.
     */
    public function updateStatus(Request $request, $staffId)
    {
        $business = $request->attributes->get('currentBusiness');

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['active', 'inactive']),
            ],
        ]);

        $membership = DB::table('business_users')
            ->where('business_id', $business->id)
            ->where('user_id', $staffId)
            ->first();

        if (!$membership) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found.',
            ], 404);
        }

        $currentRole = Role::where('business_id', $business->id)
            ->where('id', $membership->role_id)
            ->first();

        if ($currentRole && $currentRole->slug === 'owner') {
            return response()->json([
                'success' => false,
                'message' => 'Owner status cannot be changed.',
            ], 403);
        }

        DB::table('business_users')
            ->where('business_id', $business->id)
            ->where('user_id', $staffId)
            ->update([
                'status' => $validated['status'],
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Staff status updated successfully',
            'data' => [
                'status' => $validated['status'],
            ],
        ]);
    }
}
