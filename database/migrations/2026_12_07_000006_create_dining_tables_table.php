<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dining_tables', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('table_number')->unique();
            $table->unsignedSmallInteger('capacity')->default(4);
            $table->string('status')->default('livre');
            $table->timestamps();
        });

        $now = now();
        $tables = collect(range(1, 50))->map(fn (int $number) => [
            'table_number' => $number,
            'capacity' => 4,
            'status' => 'livre',
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DB::table('dining_tables')->insert($tables);
    }

    public function down(): void
    {
        Schema::dropIfExists('dining_tables');
    }
};
