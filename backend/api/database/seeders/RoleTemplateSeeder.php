<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            'manager' => [
                'name' => 'Manager',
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
                'permissions' => [
                    'dashboard.view',
                    'products.view',
                    'inventory.view',
                    'customers.view',
                ],
            ],
        ];

        $permissionMap = Permission::pluck('id', 'slug');

        Business::chunk(100, function ($businesses) use ($templates, $permissionMap) {

            foreach ($businesses as $business) {

                foreach ($templates as $slug => $template) {

                    DB::transaction(function () use (
                        $business,
                        $slug,
                        $template,
                        $permissionMap
                    ) {
                        $role = Role::firstOrCreate(
                            [
                                'business_id' => $business->id,
                                'slug' => $slug,
                            ],
                            [
                                'name' => $template['name'],
                                'description' => $template['name'] . ' default role',
                                'is_system' => true,
                            ]
                        );

                        $permissionIds = collect($template['permissions'])
                            ->map(fn($permission) => $permissionMap[$permission] ?? null)
                            ->filter()
                            ->values()
                            ->all();

                        $role->permissions()->sync($permissionIds);
                    });
                }
            }
        });
    }
}
