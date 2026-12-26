<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->char('province_code', 2)->nullable();
            $table->char('city_code', 4)->nullable();
            $table->char('district_code', 6)->nullable();
            $table->char('village_code', 10)->nullable();
            $table->string('postal_code', 5)->nullable();
            $table->char('provinsi_kode', 2)->nullable();
            $table->char('kota_kode', 4)->nullable();
            $table->char('kecamatan_kode', 6)->nullable();
            $table->json('addresses')->nullable();
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id');
            $table->char('province_code', 2)->nullable();
            $table->char('city_code', 4)->nullable();
            $table->char('district_code', 6)->nullable();
            $table->char('village_code', 10)->nullable();
        });
    }
};
