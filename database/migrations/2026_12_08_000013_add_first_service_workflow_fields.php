<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('first_service_queue', function (Blueprint $table) {
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('exception_justification')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->index(['status', 'seated_at'], 'first_service_workflow_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('first_service_queue', function (Blueprint $table) {
            $table->dropForeign(['assigned_to']);
            $table->dropIndex('first_service_workflow_status_index');
            $table->dropColumn([
                'assigned_to',
                'started_at',
                'completed_at',
                'cancelled_at',
                'exception_justification',
                'cancellation_reason',
            ]);
        });
    }
};
