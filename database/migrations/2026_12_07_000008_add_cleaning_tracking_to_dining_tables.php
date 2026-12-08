<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dining_tables', function (Blueprint $table) {
            $table->dateTime('customer_left_at')->nullable();
            $table->dateTime('cleaning_started_at')->nullable();
            $table->dateTime('cleaned_at')->nullable();
            $table->foreignId('cleaned_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('dining_tables', function (Blueprint $table) {
            $table->dropForeign(['cleaned_by']);
            $table->dropColumn([
                'customer_left_at',
                'cleaning_started_at',
                'cleaned_at',
                'cleaned_by',
            ]);
        });
    }
};
