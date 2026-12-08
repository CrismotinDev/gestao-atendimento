<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->index(['reservation_date', 'table_id', 'status'], 'reservations_table_availability_index');
            $table->index(['reservation_date', 'reservation_time'], 'reservations_schedule_index');
        });

        Schema::table('waiting_guests', function (Blueprint $table) {
            $table->index(['status', 'arrived_at'], 'waiting_guests_queue_index');
        });

        Schema::table('first_service_queue', function (Blueprint $table) {
            $table->index(['status', 'seated_at'], 'first_service_queue_pending_index');
        });

        Schema::table('dining_tables', function (Blueprint $table) {
            $table->index('status', 'dining_tables_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex('reservations_table_availability_index');
            $table->dropIndex('reservations_schedule_index');
        });

        Schema::table('waiting_guests', function (Blueprint $table) {
            $table->dropIndex('waiting_guests_queue_index');
        });

        Schema::table('first_service_queue', function (Blueprint $table) {
            $table->dropIndex('first_service_queue_pending_index');
        });

        Schema::table('dining_tables', function (Blueprint $table) {
            $table->dropIndex('dining_tables_status_index');
        });
    }
};
