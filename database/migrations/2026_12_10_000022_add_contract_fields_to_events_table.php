<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->string('tenant_cpf', 20)->nullable()->after('client_name');
            $table->decimal('price_per_person', 12, 2)->nullable()->after('contracted_amount');
            $table->unsignedInteger('minimum_guests')->nullable()->after('price_per_person');
            $table->text('menu_description')->nullable()->after('minimum_guests');
            $table->string('payment_method', 120)->nullable()->after('menu_description');
            $table->string('beverage_mode', 120)->nullable()->after('payment_method');
            $table->decimal('cork_fee', 12, 2)->nullable()->after('beverage_mode');
            $table->decimal('additional_hour_fee', 12, 2)->nullable()->after('cork_fee');
            $table->decimal('generator_fee', 12, 2)->nullable()->after('additional_hour_fee');
            $table->string('contract_city', 100)->default('Colombo/PR')->after('generator_fee');
            $table->date('contract_date')->nullable()->after('contract_city');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn([
                'tenant_cpf', 'price_per_person', 'minimum_guests', 'menu_description', 'payment_method',
                'beverage_mode', 'cork_fee', 'additional_hour_fee', 'generator_fee', 'contract_city', 'contract_date',
            ]);
        });
    }
};
