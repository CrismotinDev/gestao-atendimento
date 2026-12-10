<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_list_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_list_id')->constrained('purchase_lists')->cascadeOnDelete();
            $table->string('product_name', 160);
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 10);
            $table->string('category', 80)->nullable();
            $table->decimal('unit_price', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('Pendente');
            $table->foreignId('purchased_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('purchased_at')->nullable();
            $table->timestamps();
            $table->index(['purchase_list_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_list_items');
    }
};
