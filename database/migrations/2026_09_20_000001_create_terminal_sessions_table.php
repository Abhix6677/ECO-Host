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
        Schema::create('terminal_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('active_node_id')->nullable()->constrained('nodes')->nullOnDelete();
            $table->string('mode')->default('normal'); // 'normal', 'distributed', 'hybrid'
            $table->string('working_directory')->default('~');
            $table->json('environment_variables')->nullable();
            $table->json('history')->nullable();
            $table->string('status')->default('active'); // 'active', 'closed', 'paused'
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('terminal_sessions');
    }
};
