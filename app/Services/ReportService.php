<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BaseService;
use App\Helpers\PdfBuilder;

/**
 * Generates branded PDF invoices and analytics summary reports in pure PHP.
 */
final class ReportService extends BaseService
{
    /**
     * @param array<string, mixed> $invoice
     */
    public function buildInvoicePdf(array $invoice): string
    {
        $pdf = new PdfBuilder();
        $pdf->setFillColorHex('#1455A0')
            ->rect(0, 0, 595.28, 92)
            ->setFillColorHex('#FFFFFF')
            ->text('QRNova', 46, 28, 24, true)
            ->text('INVOICE / FACTURE', 400, 34, 14, true);

        $pdf->setFillColorHex('#0F172A')
            ->text('Invoice Number: ' . (string) ($invoice['invoice_number'] ?? ''), 46, 120, 12, true)
            ->text('Issue Date (UTC): ' . (string) ($invoice['issued_at'] ?? gmdate('Y-m-d H:i:s')), 46, 142, 10, false)
            ->text('Status: ' . strtoupper((string) ($invoice['payment_status'] ?? 'VERIFIED')), 46, 160, 10, true)
            ->line(46, 188, 549, 188, 1.0, '#E2E8F0')
            ->text('Billed To:', 46, 206, 11, true)
            ->text((string) ($invoice['user_name'] ?? ''), 46, 224, 11, false)
            ->text((string) ($invoice['user_email'] ?? ''), 46, 242, 10, false)
            ->text('Transaction Reference: ' . (string) ($invoice['transaction_reference'] ?? ''), 46, 266, 10, false)
            ->text('Method: ' . strtoupper((string) ($invoice['method'] ?? 'BARIDIMOB')), 46, 284, 10, false)
            ->line(46, 314, 549, 314, 1.0, '#E2E8F0')
            ->setFillColorHex('#EFF6FF')
            ->rect(46, 326, 503, 30)
            ->setFillColorHex('#0F172A')
            ->text('Subscription Plan', 58, 335, 11, true)
            ->text('Billing Period', 260, 335, 11, true)
            ->text('Amount (DZD)', 455, 335, 11, true)
            ->text((string) ($invoice['plan_name'] ?? ''), 58, 372, 11, false)
            ->text(substr((string) ($invoice['billing_period_start'] ?? ''), 0, 10) . ' to ' . substr((string) ($invoice['billing_period_end'] ?? ''), 0, 10), 260, 372, 10, false)
            ->text(number_format((float) ($invoice['amount'] ?? 0), 2) . ' ' . (string) ($invoice['currency'] ?? 'DZD'), 445, 372, 11, true)
            ->line(46, 405, 549, 405, 1.0, '#E2E8F0')
            ->setFillColorHex('#1455A0')
            ->text('TOTAL PAID: ' . number_format((float) ($invoice['amount'] ?? 0), 2) . ' ' . (string) ($invoice['currency'] ?? 'DZD'), 320, 424, 13, true)
            ->setFillColorHex('#64748B')
            ->text('Thank you for choosing QRNova. This document was generated electronically after verified payment.', 46, 760, 9, false);

        return $pdf->output();
    }

    /**
     * @param array<string, int|float|string> $metrics
     */
    public function buildPlatformReportPdf(array $metrics): string
    {
        $pdf = new PdfBuilder();
        $pdf->setFillColorHex('#1455A0')
            ->rect(0, 0, 595.28, 84)
            ->setFillColorHex('#FFFFFF')
            ->text('QRNova — Platform Analytics Report', 46, 30, 18, true);

        $y = 120.0;
        $pdf->setFillColorHex('#64748B')->text('Generated (UTC): ' . gmdate('Y-m-d H:i:s'), 46, $y, 10, false);
        $y += 30;
        $pdf->line(46, $y, 549, $y, 1.0, '#E2E8F0');
        $y += 18;

        foreach ($metrics as $label => $value) {
            $pdf->setFillColorHex('#0F172A')
                ->text((string) $label, 52, $y, 11, true)
                ->text((string) $value, 360, $y, 11, false);
            $y += 26;
            $pdf->line(46, $y - 6, 549, $y - 6, 0.5, '#E2E8F0');
        }

        $pdf->setFillColorHex('#64748B')
            ->text('All metrics are calculated strictly from QRNova database records.', 46, 770, 9, false);

        return $pdf->output();
    }
}
