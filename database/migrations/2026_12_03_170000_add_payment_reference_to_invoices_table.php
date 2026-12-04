<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * payment_reference: the gateway's proof of payment (Razorpay
     * payment id, e.g. pay_...), set only when a signature-verified
     * Razorpay payment or webhook marks the invoice paid. Manual
     * admin confirmations leave it null.
     * razorpay_link_id: the Razorpay payment-link id (plink_...) created
     * for this invoice, so the webhook can match the payment back to
     * the invoice even if the link reference is ever missing.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('payment_reference')->nullable()->after('paid_at');
            $table->string('razorpay_link_id')->nullable()->after('payment_reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['payment_reference', 'razorpay_link_id']);
        });
    }
};
