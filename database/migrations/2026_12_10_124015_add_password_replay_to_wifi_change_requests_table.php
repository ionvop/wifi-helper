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
        Schema::table('wifi_change_requests', function (Blueprint $table) {
            $table->text('wifi_password_encrypted')->nullable()->after('error_message');
            $table->timestamp('wifi_password_expires_at')->nullable()->after('wifi_password_encrypted');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wifi_change_requests', function (Blueprint $table) {
            $table->dropColumn(['wifi_password_encrypted', 'wifi_password_expires_at']);
        });
    }
};
