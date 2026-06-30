<?php
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: 'mysql',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'netdisk',
        'user' => getenv('DB_USER') ?: 'netdisk_user',
        'password' => getenv('DB_PASSWORD') ?: 'netdisk_pass',
        'charset' => 'utf8mb4'
    ],
    'onlyoffice' => [
        'url' => getenv('ONLYOFFICE_URL') ?: 'http://localhost:8081'
    ],
    'app' => [
        'name' => '网盘系统',
        'upload_dir' => __DIR__ . '/../uploads/',
        'max_upload_size' => 100 * 1024 * 1024, // 100MB
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar']
    ],
    'session' => [
        'name' => 'NETDISK_SESSION',
        'lifetime' => 3600 * 24 * 7 // 7 days
    ]
];
