<?php

namespace App\Services;

use App\Models\Invoice;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;

/**
 * Direct UPI payments to EcoHost's own UPI ID — no gateway, no
 * third-party account in the middle. Builds the UPI intent URL the
 * customer opens in any UPI app, and renders its QR code locally
 * (endroid/qr-code over GD) — no external QR API ever sees the payee.
 *
 * This service never moves money and never marks anything paid: the
 * customer submits the UTR after paying, and only an admin (or a
 * signature-verified Razorpay capture) activates the order, both
 * through BillingService::markInvoicePaid.
 */
class UpiService
{
    public function configured(): bool
    {
        return (bool) config('services.upi.id');
    }

    public function payeeId(): ?string
    {
        return config('services.upi.id') ?: null;
    }

    public function payeeName(): string
    {
        return (string) (config('services.upi.payee_name') ?: 'EcoHost');
    }

    /**
     * UPI intent URL for one invoice, e.g.
     * upi://pay?pa=<id>&pn=EcoHost&am=39.00&cu=INR&tn=INV-2026-00001
     * Returns null when UPI is not configured.
     */
    public function intentUrl(Invoice $invoice): ?string
    {
        if (! $this->configured()) {
            return null;
        }

        $query = http_build_query([
            'pa' => $this->payeeId(),
            'pn' => $this->payeeName(),
            'am' => number_format((float) $invoice->amount, 2, '.', ''),
            'cu' => 'INR',
            'tn' => $invoice->number,
        ], '', '&', PHP_QUERY_RFC3986);

        return 'upi://pay?'.$query;
    }

    /**
     * PNG bytes for the invoice's UPI QR code, rendered locally.
     * Returns null when UPI is not configured.
     */
    public function qrPng(Invoice $invoice): ?string
    {
        $url = $this->intentUrl($invoice);

        if ($url === null) {
            return null;
        }

        // endroid/qr-code 6.x: Builder takes its options as named
        // constructor arguments (no fluent ->data()/->size() setters).
        $result = (new Builder(
            writer: new PngWriter(),
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 280,
            margin: 10,
        ))->build();

        return $result->getString();
    }
}
