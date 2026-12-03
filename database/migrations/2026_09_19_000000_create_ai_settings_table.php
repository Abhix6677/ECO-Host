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
        Schema::create('ai_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->default('openai_compatible');
            $table->string('base_url')->default('https://api.openai.com/v1');
            $table->text('api_key')->nullable();
            $table->string('model')->default('gpt-4o-mini');
            $table->boolean('is_enabled')->default(true);
            $table->integer('timeout')->default(30);
            $table->float('temperature')->default(0.1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_settings');
    }
};
