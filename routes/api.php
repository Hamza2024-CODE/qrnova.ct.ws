<?php

declare(strict_types=1);

/** @var \App\Core\Router $router */

use App\Controllers\ApiController;

// Public API v1
$router->get('/api/v1/health', [ApiController::class, 'health'], 'api.health');
$router->post('/api/v1/auth/register', [ApiController::class, 'register'], 'api.auth.register');
$router->post('/api/v1/auth/login', [ApiController::class, 'login'], 'api.auth.login');

// Authenticated API v1 (Bearer Token in `api_tokens`)
$router->group(['prefix' => 'api/v1', 'middleware' => ['api_auth']], static function (\App\Core\Router $r): void {
    $r->post('/auth/logout', [ApiController::class, 'logout'], 'api.auth.logout');
    $r->get('/me', [ApiController::class, 'me'], 'api.me');
    $r->post('/me/profile', [ApiController::class, 'updateProfile'], 'api.me.profile');

    $r->get('/qr', [ApiController::class, 'listQr'], 'api.qr.list');
    $r->post('/qr', [ApiController::class, 'createQr'], 'api.qr.create');
    $r->post('/qr/{uuid}/toggle', [ApiController::class, 'toggleQr'], 'api.qr.toggle');
    $r->post('/qr/{uuid}/delete', [ApiController::class, 'deleteQr'], 'api.qr.delete');

    $r->post('/pdf-qr/upload', [ApiController::class, 'uploadPdfQr'], 'api.pdf_qr.upload');

    $r->get('/barcodes', [ApiController::class, 'listBarcodes'], 'api.barcodes.list');
    $r->post('/barcodes', [ApiController::class, 'createBarcode'], 'api.barcodes.create');
    $r->post('/barcodes/{uuid}/delete', [ApiController::class, 'deleteBarcode'], 'api.barcodes.delete');

    $r->get('/billing', [ApiController::class, 'billing'], 'api.billing');
    $r->post('/billing/pay', [ApiController::class, 'submitPayment'], 'api.billing.pay');

    $r->get('/notifications', [ApiController::class, 'notifications'], 'api.notifications');
    $r->post('/tickets', [ApiController::class, 'createTicket'], 'api.tickets.create');

    // Admin API v1
    $r->get('/admin/overview', [ApiController::class, 'adminOverview'], 'api.admin.overview');
    $r->get('/admin/payments', [ApiController::class, 'adminPayments'], 'api.admin.payments');
    $r->post('/admin/payments/{id}/approve', [ApiController::class, 'adminApprovePayment'], 'api.admin.payments.approve');
    $r->post('/admin/payments/{id}/reject', [ApiController::class, 'adminRejectPayment'], 'api.admin.payments.reject');
    $r->get('/admin/users', [ApiController::class, 'adminUsers'], 'api.admin.users');
    $r->post('/admin/users/{id}/status', [ApiController::class, 'adminUpdateUserStatus'], 'api.admin.users.status');
});
