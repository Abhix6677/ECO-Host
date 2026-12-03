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
        Schema::create('node_cleanup_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('node_id')->nullable()->constrained('nodes')->nullOnDelete();
            $table->string('node_base_url')->nullable();
            $table->unsignedBigInteger('website_id')->nullable()->index();
            $table->string('site_uuid')->index();
            $table->string('site_slug')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->enum('status', ['pending', 'in_progress', 'completed', 'failed'])->default('pending')->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->json('cleanup_details')->nullable();
            $table->timestamp('cleaned_at')->nullable();
            $table->timestamps();

            $table->index(['node_id', 'status']);
            $table->index(['site_uuid', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('node_cleanup_tasks');
    }
};
