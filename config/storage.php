<?php

declare(strict_types=1);

use App\Core\Env;

/**
 * Storage & Hosting Capability Policy.
 *
 * IMPORTANT: InfinityFree Terms of Service strictly prohibit file hosting,
 * file sharing, and file distribution services. Public user-file hosting
 * MUST remain disabled under the `infinityfree` deployment profile.
 */
$deploymentProfile = (string) Env::get('DEPLOYMENT_PROFILE', 'infinityfree');
$isInfinityFree = ($deploymentProfile === 'infinityfree');

return [
    'deployment_profile' => $deploymentProfile,
    'driver' => $isInfinityFree
        ? 'infinityfree_disabled'
        : (string) Env::get('STORAGE_DRIVER', 'infinityfree_disabled'),

    'capabilities' => [
        'allow_user_uploads' => $isInfinityFree
            ? false
            : Env::bool('STORAGE_ALLOW_USER_UPLOADS', false),
        'allow_public_distribution' => $isInfinityFree
            ? false
            : Env::bool('STORAGE_ALLOW_PUBLIC_DISTRIBUTION', false),
        'allow_metadata_only' => true,
        'allow_external_storage_links' => true,
        'cron_supported' => !$isInfinityFree && Env::bool('CRON_SUPPORTED', false),
    ],

    'drivers' => [
        'infinityfree_disabled' => [
            'class' => \App\Services\Storage\DisabledInfinityFreeStorage::class,
            'description' => 'Disables user-file upload, storage, and public distribution to comply with InfinityFree hosting rules.',
        ],
        'local_development' => [
            'class' => \App\Services\Storage\LocalDevelopmentStorage::class,
            'root' => dirname(__DIR__) . '/storage/private_uploads',
            'description' => 'Private local-only storage adapter for development and automated testing.',
        ],
        'approved_production' => [
            'class' => \App\Services\Storage\ApprovedProductionStorage::class,
            'root' => (string) Env::get('APPROVED_STORAGE_ROOT', ''),
            'description' => 'Placeholder adapter for a compliant hosting environment configured explicitly.',
        ],
    ],

    'limits' => [
        'max_file_size_bytes' => Env::int('STORAGE_MAX_FILE_SIZE_BYTES', 52428800), // 50 MB on approved hosts only
        'free_plan_quota_bytes' => 104857600, // 100 MB policy metadata
        'free_plan_retention_days' => 15,
    ],
];
