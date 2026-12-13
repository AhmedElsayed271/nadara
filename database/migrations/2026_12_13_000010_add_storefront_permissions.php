<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $modules = [
            'orders' => ['read', 'update'],
            'payments' => ['read'],
            'refunds' => ['read', 'create'],
        ];

        foreach ($modules as $module => $abilities) {
            foreach ($abilities as $ability) {
                $name = $ability . '-' . $module;

                if (!DB::table('permissions')->where('name', $name)->exists()) {
                    DB::table('permissions')->insert([
                        'name' => $name,
                        'display_name' => $ability . ' ' . $module,
                        'description' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        $role = DB::table('roles')->where('name', 'superadmin')->first();

        if ($role) {
            $permissionIds = DB::table('permissions')
                ->whereIn('name', [
                    'read-orders', 'update-orders',
                    'read-payments',
                    'read-refunds', 'create-refunds',
                ])
                ->pluck('id');

            foreach ($permissionIds as $permissionId) {
                if (!DB::table('permission_role')
                    ->where('permission_id', $permissionId)
                    ->where('role_id', $role->id)
                    ->exists()) {
                    DB::table('permission_role')->insert([
                        'permission_id' => $permissionId,
                        'role_id' => $role->id,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', [
            'read-orders', 'update-orders', 'read-payments', 'read-refunds', 'create-refunds',
        ])->delete();
    }
};
