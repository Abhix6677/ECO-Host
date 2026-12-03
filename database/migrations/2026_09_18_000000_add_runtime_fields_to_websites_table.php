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
            $table->string('project_type', 32)->default('static')->after('name');
            $table->string('docroot', 100)->nullable()->after('project_type');
            $table->string('php_version', 10)->default('8.2')->nullable()->after('docroot');
            $table->text('env_vars')->nullable()->after('php_version');
            $table->integer('assigned_port')->nullable()->after('env_vars');
            $table->string('start_command')->nullable()->after('assigned_port');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn([
                'project_type',
                'docroot',
                'php_version',
                'env_vars',
                'assigned_port',
                'start_command',
            ]);
        });
    }
};
