<?php

declare(strict_types=1);

/** @var \App\Core\Router $router */

use App\Controllers\DashboardController;

$router->group(['prefix' => 'dashboard', 'middleware' => ['auth']], static function (\App\Core\Router $r): void {
    $r->get('/', [DashboardController::class, 'index'], 'dashboard.home');

    $r->get('/pdf-qr', [DashboardController::class, 'pdfQr'], 'dashboard.pdf_qr');
    $r->post('/pdf-qr/upload', [DashboardController::class, 'uploadPdfQr'], 'dashboard.pdf_qr.upload', ['csrf']);
    $r->post('/pdf-qr/link', [DashboardController::class, 'createPdfLinkQr'], 'dashboard.pdf_qr.link', ['csrf']);

    $r->get('/qr/studio', [DashboardController::class, 'qrStudio'], 'dashboard.qr.studio');
    $r->post('/qr/create', [DashboardController::class, 'createQr'], 'dashboard.qr.create', ['csrf']);
    $r->get('/qr', [DashboardController::class, 'myQrCodes'], 'dashboard.qr.list');
    $r->get('/qr/{uuid}/edit', [DashboardController::class, 'editQr'], 'dashboard.qr.edit');
    $r->post('/qr/{uuid}/edit', [DashboardController::class, 'updateQr'], 'dashboard.qr.update', ['csrf']);
    $r->get('/qr/{uuid}/export/{format}', [DashboardController::class, 'exportQr'], 'dashboard.qr.export');
    $r->post('/qr/{uuid}/duplicate', [DashboardController::class, 'duplicateQr'], 'dashboard.qr.duplicate', ['csrf']);
    $r->post('/qr/{uuid}/toggle', [DashboardController::class, 'toggleQr'], 'dashboard.qr.toggle', ['csrf']);
    $r->post('/qr/{uuid}/delete', [DashboardController::class, 'deleteQr'], 'dashboard.qr.delete', ['csrf']);

    $r->get('/barcodes', [DashboardController::class, 'barcodeStudio'], 'dashboard.barcode.studio');
    $r->post('/barcodes/create', [DashboardController::class, 'createBarcode'], 'dashboard.barcode.create', ['csrf']);
    $r->post('/barcodes/batch', [DashboardController::class, 'batchBarcodes'], 'dashboard.barcode.batch', ['csrf']);
    $r->get('/barcodes/{uuid}/export/{format}', [DashboardController::class, 'exportBarcode'], 'dashboard.barcode.export');
    $r->post('/barcodes/{uuid}/delete', [DashboardController::class, 'deleteBarcode'], 'dashboard.barcode.delete', ['csrf']);

    $r->get('/files', [DashboardController::class, 'files'], 'dashboard.files');
    $r->get('/analytics', [DashboardController::class, 'analytics'], 'dashboard.analytics');

    $r->get('/billing', [DashboardController::class, 'billing'], 'dashboard.billing');
    $r->post('/billing/pay', [DashboardController::class, 'submitPayment'], 'dashboard.billing.pay', ['csrf']);
    $r->post('/billing/cancel', [DashboardController::class, 'cancelSubscription'], 'dashboard.billing.cancel', ['csrf']);
    $r->get('/invoices/{number}/pdf', [DashboardController::class, 'downloadInvoice'], 'dashboard.invoice.pdf');

    $r->get('/notifications', [DashboardController::class, 'notifications'], 'dashboard.notifications');
    $r->post('/notifications/read', [DashboardController::class, 'markNotificationsRead'], 'dashboard.notifications.read', ['csrf']);
    $r->post('/tickets/create', [DashboardController::class, 'createTicket'], 'dashboard.tickets.create', ['csrf']);

    $r->get('/profile', [DashboardController::class, 'profile'], 'dashboard.profile');
    $r->post('/profile', [DashboardController::class, 'updateProfile'], 'dashboard.profile.update', ['csrf']);
    $r->post('/profile/password', [DashboardController::class, 'changePassword'], 'dashboard.profile.password', ['csrf']);
    $r->post('/profile/delete-request', [DashboardController::class, 'requestAccountDeletion'], 'dashboard.profile.delete_request', ['csrf']);
});
