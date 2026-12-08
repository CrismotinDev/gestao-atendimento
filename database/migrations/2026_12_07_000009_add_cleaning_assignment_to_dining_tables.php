<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dining_tables', function (Blueprint $table) {
            $table->foreignId('cleaning_started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('cleaning_duration_seconds')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('dining_tables', function (Blueprint $table) {
            $table->dropForeign(['cleaning_started_by']);
            $table->dropColumn(['cleaning_started_by', 'cleaning_duration_seconds']);
        });
    }
};
