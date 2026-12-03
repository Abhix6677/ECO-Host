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
        Schema::create('website_health_probes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->onDelete('cascade');
            $table->string('target_url');
            $table->integer('status_code')->nullable();
            $table->integer('latency_ms')->nullable();
            $table->boolean('is_healthy')->default(false);
            $table->boolean('ssl_verified')->default(true);
            $table->text('error_message')->nullable();
            $table->json('response_headers')->nullable();
            $table->timestamp('checked_at')->useCurrent();
            $table->timestamps();

            $table->index(['website_id', 'checked_at']);
        });

        Schema::table('websites', function (Blueprint $table) {
            if (!Schema::hasColumn('websites', 'last_health_status')) {
                $table->string('last_health_status')->default('unknown')->after('live_url');
                $table->integer('last_latency_ms')->nullable()->after('last_health_status');
                $table->timestamp('last_probed_at')->nullable()->after('last_latency_ms');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('website_health_probes');

        Schema::table('websites', function (Blueprint $table) {
            if (Schema::hasColumn('websites', 'last_health_status')) {
                $table->dropColumn(['last_health_status', 'last_latency_ms', 'last_probed_at']);
            }
        });
    }
};
