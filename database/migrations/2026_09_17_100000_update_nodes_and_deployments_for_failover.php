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
            if (!Schema::hasColumn('nodes', 'auth_token')) {
                $table->string('auth_token')->nullable()->unique()->after('slug');
            }
            if (!Schema::hasColumn('nodes', 'cpu_usage')) {
                $table->float('cpu_usage')->nullable()->after('status');
            }
            if (!Schema::hasColumn('nodes', 'ram_usage')) {
                $table->float('ram_usage')->nullable()->after('cpu_usage');
            }
            if (!Schema::hasColumn('nodes', 'disk_usage')) {
                $table->float('disk_usage')->nullable()->after('ram_usage');
            }
            if (!Schema::hasColumn('nodes', 'agent_version')) {
                $table->string('agent_version')->nullable()->after('disk_usage');
            }
            if (!Schema::hasColumn('nodes', 'last_heartbeat_at')) {
                $table->timestamp('last_heartbeat_at')->nullable()->after('last_online_at');
            }
        });

        Schema::table('deployment_nodes', function (Blueprint $table) {
            if (!Schema::hasColumn('deployment_nodes', 'artifact_hash')) {
                $table->string('artifact_hash')->nullable()->after('live_url');
            }
            if (!Schema::hasColumn('deployment_nodes', 'deployed_at')) {
                $table->timestamp('deployed_at')->nullable()->after('artifact_hash');
            }
        });

        Schema::table('deployments', function (Blueprint $table) {
            if (!Schema::hasColumn('deployments', 'artifact_hash')) {
                $table->string('artifact_hash')->nullable()->after('live_url');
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
                'auth_token',
                'cpu_usage',
                'ram_usage',
                'disk_usage',
                'agent_version',
                'last_heartbeat_at',
            ]);
        });

        Schema::table('deployment_nodes', function (Blueprint $table) {
            $table->dropColumn(['artifact_hash', 'deployed_at']);
        });

        Schema::table('deployments', function (Blueprint $table) {
            $table->dropColumn(['artifact_hash']);
        });
    }
};
