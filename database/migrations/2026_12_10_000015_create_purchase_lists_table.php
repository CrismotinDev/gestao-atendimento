<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('name', 160);
            $table->date('planned_date')->nullable();
            $table->string('event', 160)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('Aberta');
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'planned_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_lists');
    }
};
