<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 160);
            $table->string('phone', 30)->nullable();
            $table->string('primary_role', 80);
            $table->json('additional_roles')->nullable();
            $table->decimal('daily_rate', 10, 2)->nullable();
            $table->string('pix_key_type', 30)->nullable();
            $table->string('pix_key', 160)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['active', 'full_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
