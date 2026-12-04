<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // UTR / transaction reference the customer submits after
            // paying by direct UPI. The admin matches it against the
            // bank statement before marking the invoice paid; it never
            // pays anything by itself.
            $table->string('utr_reference')->nullable()->after('payment_reference');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('utr_reference');
        });
    }
};
