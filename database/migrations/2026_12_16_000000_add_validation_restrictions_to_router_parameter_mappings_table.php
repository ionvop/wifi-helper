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
        Schema::table('router_parameter_mappings', function (Blueprint $table) {
            $table->unsignedTinyInteger('ssid_min_length')->default(1);
            $table->unsignedTinyInteger('ssid_max_length')->default(32);
            $table->string('ssid_pattern')->nullable();
            $table->unsignedTinyInteger('password_min_length')->default(8);
            $table->unsignedTinyInteger('password_max_length')->default(63);
            $table->string('password_pattern')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('router_parameter_mappings', function (Blueprint $table) {
            $table->dropColumn([
                'ssid_min_length',
                'ssid_max_length',
                'ssid_pattern',
                'password_min_length',
                'password_max_length',
                'password_pattern',
            ]);
        });
    }
};
