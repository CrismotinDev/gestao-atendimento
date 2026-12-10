<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('event_type', 80);
            $table->string('client_name', 160);
            $table->string('contact_name', 160)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 160)->nullable();
            $table->date('event_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedInteger('adults_expected')->default(0);
            $table->unsignedInteger('children_expected')->default(0);
            $table->unsignedInteger('guests_final')->nullable();
            $table->date('confirmation_deadline')->nullable();
            $table->string('service_mode', 80)->nullable();
            $table->string('space_mode', 80)->nullable();
            $table->string('status', 40)->default('Solicitação recebida');
            $table->date('return_date')->nullable();
            $table->decimal('contracted_amount', 12, 2)->nullable();
            $table->decimal('deposit_amount', 12, 2)->default(0);
            $table->decimal('received_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['event_date', 'status']);
            $table->index(['client_name', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
