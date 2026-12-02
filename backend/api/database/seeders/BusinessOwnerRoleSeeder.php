<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BusinessOwnerRoleSeeder extends Seeder
{
    public function run(): void
    {
        $permissionIds = Permission::pluck('id')->all();

        Business::with('users')->chunk(100, function ($businesses) use ($permissionIds) {

            foreach ($businesses as $business) {

                $ownerRole = Role::firstOrCreate(
                    [
                        'business_id' => $business->id,
                        'slug' => 'owner',
                    ],
                    [
                        'name' => 'Owner',
                        'description' => 'Full access to business',
                        'is_system' => true,
                    ]
                );

                $ownerRole->permissions()->sync($permissionIds);

                // Update existing owner memberships
                DB::table('business_users')
                    ->where('business_id', $business->id)
                    ->where('role', 'owner')
                    ->whereNull('role_id')
                    ->update([
                        'role_id' => $ownerRole->id,
                    ]);
            }
        });
    }
}
