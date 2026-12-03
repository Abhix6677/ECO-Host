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
            $table->string('framework', 64)->nullable()->after('project_type');
            $table->string('entry_point', 120)->nullable()->after('docroot');
            $table->string('node_version', 10)->default('20')->nullable()->after('php_version');
            $table->string('python_version', 10)->default('3.11')->nullable()->after('node_version');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn([
                'framework',
                'entry_point',
                'node_version',
                'python_version',
            ]);
        });
    }
};
