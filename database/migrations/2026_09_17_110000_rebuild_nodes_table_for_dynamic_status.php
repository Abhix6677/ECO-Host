<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys=OFF;');
            DB::statement('CREATE TABLE IF NOT EXISTS nodes_temp (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                name VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                base_url VARCHAR(255) NOT NULL,
                status VARCHAR(255) NOT NULL DEFAULT "available",
                last_online_at DATETIME,
                last_heartbeat_at DATETIME,
                auth_token VARCHAR(255),
                cpu_usage FLOAT DEFAULT 0,
                ram_usage FLOAT DEFAULT 0,
                disk_usage FLOAT DEFAULT 0,
                agent_version VARCHAR(255),
                sshx_url VARCHAR(255),
                created_at DATETIME,
                updated_at DATETIME
            );');

            DB::statement('INSERT INTO nodes_temp (id, name, slug, base_url, status, last_online_at, last_heartbeat_at, auth_token, cpu_usage, ram_usage, disk_usage, agent_version, sshx_url, created_at, updated_at)
                SELECT id, name, slug, base_url, status, last_online_at, last_heartbeat_at, auth_token, cpu_usage, ram_usage, disk_usage, agent_version, sshx_url, created_at, updated_at FROM nodes;');

            DB::statement('DROP TABLE nodes;');
            DB::statement('ALTER TABLE nodes_temp RENAME TO nodes;');
            DB::statement('CREATE UNIQUE INDEX nodes_slug_unique ON nodes (slug);');
            DB::statement('PRAGMA foreign_keys=ON;');
        }
    }

    public function down(): void
    {
    }
};
