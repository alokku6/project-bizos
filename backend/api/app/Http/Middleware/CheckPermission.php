<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {

        $business = $request->attributes->get('currentBusiness');

        if (!$business || !$request->user()) {
            return response()->json([
                'success' => false,
                'message' => 'Business context is missing.',
            ], 400);
        }

        // Get the user's active membership and assigned role
        $membership = DB::table('business_users')
            ->where('business_id', $business->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->first();

        if (!$membership || !$membership->role_id) {
            return response()->json([
                'success' => false,
                'message' => 'No active role assigned.',
            ], 403);
        }

        // Check whether the role has the requested permission
        $hasPermission = DB::table('role_permissions')
            ->join(
                'permissions',
                'permissions.id',
                '=',
                'role_permissions.permission_id'
            )
            ->join(
                'roles',
                'roles.id',
                '=',
                'role_permissions.role_id'
            )
            ->where('roles.id', $membership->role_id)
            ->where('roles.business_id', $business->id)
            ->where('permissions.slug', $permission)
            ->exists();

        if (!$hasPermission) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to perform this action.',
                'required_permission' => $permission,
            ], 403);
        }

        return $next($request);
    }
}
