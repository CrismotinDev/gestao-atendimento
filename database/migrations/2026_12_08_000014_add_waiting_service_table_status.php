<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('dining_tables')
            ->where('status', 'ocupada')
            ->whereExists(function ($query): void {
                $query
                    ->select(DB::raw('1'))
                    ->from('first_service_queue')
                    ->whereColumn('first_service_queue.table_number', 'dining_tables.table_number')
                    ->where('first_service_queue.status', 'Aguardando atendimento');
            })
            ->update(['status' => 'aguardando-atendimento']);
    }

    public function down(): void
    {
        DB::table('dining_tables')
            ->where('status', 'aguardando-atendimento')
            ->update(['status' => 'ocupada']);
    }
};
