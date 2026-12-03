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
            if (!Schema::hasColumn('nodes', 'ram_total')) {
                $table->float('ram_total')->nullable()->after('ram_usage');
            }
            if (!Schema::hasColumn('nodes', 'ram_used')) {
                $table->float('ram_used')->nullable()->after('ram_total');
            }
            if (!Schema::hasColumn('nodes', 'disk_total')) {
                $table->float('disk_total')->nullable()->after('disk_usage');
            }
            if (!Schema::hasColumn('nodes', 'disk_used')) {
                $table->float('disk_used')->nullable()->after('disk_total');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->dropColumn(['ram_total', 'ram_used', 'disk_total', 'disk_used']);
        });
    }
};
