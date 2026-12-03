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
        Schema::create('failover_event_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('from_node_id')->nullable()->constrained('nodes')->onDelete('set null');
            $table->foreignId('to_node_id')->nullable()->constrained('nodes')->onDelete('set null');
            $table->string('event_type')->default('failover'); // failover, recovery, demotion, drain
            $table->text('reason');
            $table->string('status')->default('completed'); // initiated, completed, failed
            $table->integer('downtime_ms')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('failover_event_logs');
    }
};
