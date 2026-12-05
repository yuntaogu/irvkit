<?php
// config/app.php
return [
    'pagination' => ['limit' => 20, 'max' => 100],
    'rate_limit' => ['enabled' => false, 'burst' => 60, 'period' => 60],
    'search' => ['driver' => 'mysql'], // later: meili, elastic
    'uploads' => [
        // The absolute dir of the server file system.
        'avatar_dir'   => dirname(__DIR__) . '/storage/avatars/',
        'public_base'  => '/avatar/',
        'max_size'     => 5 * 1024 * 1024, // 5MB
        'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
        // For multi devices, different sizes.
        'sizes'        => [512, 256, 128, 64],
        // Convert into webp （也可以保留原始扩展）
        'force_webp'   => true,
    ],
    'paths' => [
        'error_log' => __DIR__ . '/../../storage/logs/php_errors.log', 
    ],
];
