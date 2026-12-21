<?php

declare(strict_types=1);

/** @var \App\Core\Router $router */

use App\Controllers\AdminController;
use App\Controllers\AuthController;

$router->get('/admin/login', [AuthController::class, 'showAdminLogin'], 'admin.login');
$router->post('/admin/login', [AuthController::class, 'adminLogin'], 'admin.login.submit', ['csrf']);
$router->get('/admin/mfa/verify', [AuthController::class, 'showMfaVerify'], 'admin.mfa.verify');
$router->post('/admin/mfa/verify', [AuthController::class, 'verifyMfaLogin'], 'admin.mfa.verify.submit', ['csrf']);

$router->group(['prefix' => 'admin', 'middleware' => ['admin_auth']], static function (\App\Core\Router $r): void {
    $r->get('/', [AdminController::class, 'index'], 'admin.home');

    $r->get('/users', [AdminController::class, 'users'], 'admin.users', ['permission:users.view']);
    $r->post('/users/{id}/status', [AdminController::class, 'updateUserStatus'], 'admin.users.status', ['csrf', 'permission:users.suspend']);
    $r->post('/users/{id}/role', [AdminController::class, 'updateUserRole'], 'admin.users.role', ['csrf', 'permission:users.update']);

    $r->get('/payments', [AdminController::class, 'payments'], 'admin.payments', ['permission:payments.view']);
    $r->post('/payments/{id}/approve', [AdminController::class, 'approvePayment'], 'admin.payments.approve', ['csrf', 'permission:payments.approve']);
    $r->post('/payments/{id}/reject', [AdminController::class, 'rejectPayment'], 'admin.payments.reject', ['csrf', 'permission:payments.reject']);

    $r->post('/plans/{id}/update', [AdminController::class, 'updatePlan'], 'admin.plans.update', ['csrf', 'permission:plans.manage']);
    $r->post('/tickets/{id}/reply', [AdminController::class, 'replyTicket'], 'admin.tickets.reply', ['csrf', 'permission:users.view']);
    $r->get('/catalog', [AdminController::class, 'catalog'], 'admin.catalog', ['permission:qr.view']);

    $r->get('/settings', [AdminController::class, 'settings'], 'admin.settings', ['permission:settings.manage']);
    $r->post('/settings', [AdminController::class, 'saveSettings'], 'admin.settings.save', ['csrf', 'permission:settings.manage']);
    $r->post('/maintenance/run', [AdminController::class, 'runMaintenance'], 'admin.maintenance.run', ['csrf', 'permission:settings.manage']);
    $r->post('/mfa/setup', [AdminController::class, 'setupMfa'], 'admin.mfa.setup', ['csrf', 'permission:settings.manage']);

    $r->get('/export/{type}.csv', [AdminController::class, 'exportCsv'], 'admin.export.csv', ['permission:analytics.view']);
    $r->get('/export/report.pdf', [AdminController::class, 'exportReportPdf'], 'admin.export.pdf', ['permission:analytics.view']);
});
