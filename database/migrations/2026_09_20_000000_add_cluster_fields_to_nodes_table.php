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
        Schema::table('nodes', function (Blueprint $table) {
            if (!Schema::hasColumn('nodes', 'os_type')) {
                $table->string('os_type')->default('linux')->after('agent_version');
            }
            if (!Schema::hasColumn('nodes', 'architecture')) {
                $table->string('architecture')->default('x86_64')->after('os_type');
            }
            if (!Schema::hasColumn('nodes', 'cpu_cores')) {
                $table->integer('cpu_cores')->default(1)->after('architecture');
            }
            if (!Schema::hasColumn('nodes', 'network_latency_ms')) {
                $table->float('network_latency_ms')->nullable()->after('cpu_cores');
            }
            if (!Schema::hasColumn('nodes', 'supported_runtimes')) {
                $table->json('supported_runtimes')->nullable()->after('network_latency_ms');
            }
            if (!Schema::hasColumn('nodes', 'max_concurrent_jobs')) {
                $table->integer('max_concurrent_jobs')->default(4)->after('supported_runtimes');
            }
            if (!Schema::hasColumn('nodes', 'active_jobs_count')) {
                $table->integer('active_jobs_count')->default(0)->after('max_concurrent_jobs');
            }
            if (!Schema::hasColumn('nodes', 'is_cordoned')) {
                $table->boolean('is_cordoned')->default(false)->after('active_jobs_count');
            }
            if (!Schema::hasColumn('nodes', 'agent_mode')) {
                $table->string('agent_mode')->default('standard')->after('is_cordoned');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->dropColumn([
                'os_type',
                'architecture',
                'cpu_cores',
                'network_latency_ms',
                'supported_runtimes',
                'max_concurrent_jobs',
                'active_jobs_count',
                'is_cordoned',
                'agent_mode',
            ]);
        });
    }
};
