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
            $table->string('custom_domain')->nullable()->unique()->after('slug');
            $table->string('custom_domain_status')->nullable()->after('custom_domain'); // pending_dns, verified, active, failed
            $table->string('domain_verification_token', 64)->nullable()->after('custom_domain_status');
            $table->timestamp('domain_verified_at')->nullable()->after('domain_verification_token');
            $table->timestamp('domain_last_checked_at')->nullable()->after('domain_verified_at');
            $table->text('domain_verification_error')->nullable()->after('domain_last_checked_at');
            $table->string('ssl_status', 32)->default('pending')->after('domain_verification_error'); // pending, active, failed
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn([
                'custom_domain',
                'custom_domain_status',
                'domain_verification_token',
                'domain_verified_at',
                'domain_last_checked_at',
                'domain_verification_error',
                'ssl_status',
            ]);
        });
    }
};
