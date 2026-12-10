<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->string('description', 180);
            $table->string('expense_type', 30);
            $table->decimal('amount', 12, 2);
            $table->date('expense_date');
            $table->date('due_date')->nullable();
            $table->date('paid_at')->nullable();
            $table->string('event', 160)->nullable();
            $table->string('supplier', 160)->nullable();
            $table->string('payment_method', 40)->nullable();
            $table->string('status', 20)->default('Pendente');
            $table->text('notes')->nullable();
            $table->string('receipt_path')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['expense_date', 'status']);
            $table->index(['expense_type', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
