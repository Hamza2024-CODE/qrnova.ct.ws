<?php

declare(strict_types=1);

return [
    'roles' => [
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'support_agent' => 'Support Agent',
        'premium_user' => 'Premium User',
        'free_user' => 'Free User',
    ],

    'permissions' => [
        'users.view',
        'users.create',
        'users.update',
        'users.suspend',
        'users.delete',
        'plans.view',
        'plans.manage',
        'subscriptions.view',
        'subscriptions.manage',
        'payments.view',
        'payments.review',
        'payments.approve',
        'payments.reject',
        'qr.create',
        'qr.view',
        'qr.update',
        'qr.delete',
        'barcode.create',
        'barcode.view',
        'barcode.delete',
        'analytics.view',
        'settings.manage',
        'audit.view',
        'storage.metadata.view',
        'storage.upload',
    ],

    'role_permissions' => [
        'super_admin' => ['*'],
        'admin' => [
            'users.view', 'users.update', 'users.suspend',
            'plans.view', 'plans.manage',
            'subscriptions.view', 'subscriptions.manage',
            'payments.view', 'payments.review', 'payments.approve', 'payments.reject',
            'qr.view', 'barcode.view', 'analytics.view', 'audit.view', 'storage.metadata.view',
        ],
        'support_agent' => [
            'users.view', 'subscriptions.view', 'payments.view', 'qr.view', 'storage.metadata.view',
        ],
        'premium_user' => [
            'qr.create', 'qr.view', 'qr.update', 'qr.delete',
            'barcode.create', 'barcode.view', 'barcode.delete',
            'analytics.view', 'subscriptions.view', 'payments.view', 'storage.metadata.view',
        ],
        'free_user' => [
            'qr.create', 'qr.view', 'qr.update', 'qr.delete',
            'barcode.create', 'barcode.view', 'barcode.delete',
            'subscriptions.view', 'payments.view', 'storage.metadata.view',
        ],
    ],
];
