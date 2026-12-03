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
        Schema::table('websites', function (Blueprint $table) {
            $table->index(['slug', 'status'], 'idx_websites_slug_status');
            $table->index(['custom_domain', 'custom_domain_status'], 'idx_websites_domain_status');
            $table->index(['user_id', 'created_at'], 'idx_websites_user_created');
        });

        Schema::table('nodes', function (Blueprint $table) {
            $table->index(['status', 'is_cordoned', 'last_heartbeat_at'], 'idx_nodes_scheduler_scoring');
        });

        Schema::table('deployments', function (Blueprint $table) {
            $table->index(['website_id', 'status', 'created_at'], 'idx_deployments_site_status');
        });

        Schema::table('node_cleanup_tasks', function (Blueprint $table) {
            $table->index(['status', 'node_base_url'], 'idx_cleanup_status_node');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropIndex('idx_websites_slug_status');
            $table->dropIndex('idx_websites_domain_status');
            $table->dropIndex('idx_websites_user_created');
        });

        Schema::table('nodes', function (Blueprint $table) {
            $table->dropIndex('idx_nodes_scheduler_scoring');
        });

        Schema::table('deployments', function (Blueprint $table) {
            $table->dropIndex('idx_deployments_site_status');
        });

        Schema::table('node_cleanup_tasks', function (Blueprint $table) {
            $table->dropIndex('idx_cleanup_status_node');
        });
    }
};
