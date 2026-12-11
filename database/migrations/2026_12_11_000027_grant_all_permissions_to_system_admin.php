<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $admin = DB::table('users')->whereRaw('LOWER(username) = ?', ['admin'])->first(['id']);

        if (! $admin) return;

        $permissions = [
            'dashboard.view',
            'reception.view',
            'service-desk.view',
            'tables.view',
            'purchases.view',
            'events.view',
            'expenses.view',
            'employees.view',
            'permissions.manage',
        ];

        foreach ($permissions as $permission) {
            DB::table('user_permissions')->updateOrInsert(
                ['user_id' => $admin->id, 'permission' => $permission],
                ['created_at' => now(), 'updated_at' => now()],
            );
        }

        DB::table('users')->where('id', $admin->id)->update([
            'is_system_admin' => true,
            'permissions_configured' => true,
        ]);
    }

    public function down(): void
    {
        $admin = DB::table('users')->whereRaw('LOWER(username) = ?', ['admin'])->first(['id']);

        if ($admin) {
            DB::table('user_permissions')->where('user_id', $admin->id)->delete();
        }
    }
};
