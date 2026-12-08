<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('first_service_queue', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('table_number');
            $table->unsignedSmallInteger('people');
            $table->dateTime('seated_at');
            $table->string('status')->default('Aguardando atendimento');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('first_service_queue');
    }
};
