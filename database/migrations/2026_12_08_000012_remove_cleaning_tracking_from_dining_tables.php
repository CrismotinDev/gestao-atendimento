<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('dining_tables')
            ->whereIn('status', ['aguardando-limpeza', 'em-limpeza', 'limpeza-concluida'])
            ->update(['status' => 'ocupada']);

        Schema::table('dining_tables', function (Blueprint $table) {
            $table->dropForeign(['cleaned_by']);
            $table->dropForeign(['cleaning_started_by']);
            $table->dropColumn([
                'customer_left_at',
                'cleaning_started_at',
                'cleaned_at',
                'cleaned_by',
                'cleaning_started_by',
                'cleaning_duration_seconds',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('dining_tables', function (Blueprint $table) {
            $table->dateTime('customer_left_at')->nullable();
            $table->dateTime('cleaning_started_at')->nullable();
            $table->dateTime('cleaned_at')->nullable();
            $table->foreignId('cleaned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cleaning_started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('cleaning_duration_seconds')->nullable();
        });
    }
};
