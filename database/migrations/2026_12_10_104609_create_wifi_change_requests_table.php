<?php

use App\Enums\WifiRequestStatus;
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
        Schema::create('wifi_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('genieacs_task_id')->nullable()->unique();
            $table->string('requested_ssid')->nullable();
            $table->string('status')->default(WifiRequestStatus::Pending->value);
            $table->text('error_message')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->string('idempotency_key')->nullable()->unique();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('router_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wifi_change_requests');
    }
};
