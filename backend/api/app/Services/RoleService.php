<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Support\Facades\DB;

class RoleService
{
    public function createDefaultRoles(Business $business): void
    {
        $permissions = Permission::pluck('id', 'slug');

        $templates = [
            'owner' => [
                'name' => 'Owner',
                'description' => 'Full business access',
                'permissions' => $permissions->keys()->all(),
            ],

            'manager' => [
                'name' => 'Manager',
                'description' => 'Manage daily business operations',
                'permissions' => [
                    'dashboard.view',
                    'products.view',
                    'products.create',
                    'products.edit',
                    'invoices.view',
                    'invoices.create',
                    'inventory.view',
                    'inventory.manage',
                    'customers.view',
                    'customers.manage',
                    'suppliers.view',
                    'suppliers.manage',
                    'expenses.view',
                    'expenses.manage',
                    'reports.view',
                    'staff.view',
                ],
            ],

            'cashier' => [
                'name' => 'Cashier',
                'description' => 'Manage billing and customers',
                'permissions' => [
                    'dashboard.view',
                    'products.view',
                    'invoices.view',
                    'invoices.create',
                    'customers.view',
                    'customers.manage',
                ],
            ],

            'staff' => [
                'name' => 'Staff',
                'description' => 'Basic business access',
                'permissions' => [
                    'dashboard.view',
                    'products.view',
                    'inventory.view',
                    'customers.view',
                ],
            ],
        ];

        DB::transaction(function () use ($business, $templates, $permissions) {
            foreach ($templates as $slug => $template) {
                $role = Role::firstOrCreate(
                    [
                        'business_id' => $business->id,
                        'slug' => $slug,
                    ],
                    [
                        'name' => $template['name'],
                        'description' => $template['description'],
                        'is_system' => true,
                    ]
                );

                $permissionIds = collect($template['permissions'])
                    ->map(fn($slug) => $permissions->get($slug))
                    ->filter()
                    ->values()
                    ->all();

                $role->permissions()->sync($permissionIds);
            }
        });
    }
}
