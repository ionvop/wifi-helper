<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('router_parameter_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('manufacturer');
            $table->string('model');
            $table->string('firmware_version')->nullable();
            $table->string('data_model');
            $table->string('ssid_parameter');
            $table->string('password_parameter');
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->index(['manufacturer', 'model', 'firmware_version', 'enabled'], 'router_mapping_lookup_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('router_parameter_mappings');
    }
};
