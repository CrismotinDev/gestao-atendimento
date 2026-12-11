<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $admin = DB::table('users')->whereRaw('LOWER(username) = ?', ['admin'])->first(['id']);

        if ($admin) {
            DB::table('user_permissions')->updateOrInsert(
                ['user_id' => $admin->id, 'permission' => 'tv.view'],
                ['created_at' => now(), 'updated_at' => now()],
            );
        }
    }

    public function down(): void
    {
        $admin = DB::table('users')->whereRaw('LOWER(username) = ?', ['admin'])->first(['id']);

        if ($admin) {
            DB::table('user_permissions')->where(['user_id' => $admin->id, 'permission' => 'tv.view'])->delete();
        }
    }
};
