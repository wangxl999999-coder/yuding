<?php
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'court_booking',
        'username' => 'root',
        'password' => 'root',
        'charset' => 'utf8mb4',
    ],
    'wechat' => [
        'app_id' => 'your_app_id',
        'app_secret' => 'your_app_secret',
        'mch_id' => 'your_mch_id',
        'mch_key' => 'your_mch_key',
        'notify_url' => 'https://yourdomain.com/api/index.php?action=pay.notify',
    ],
    'jwt_secret' => 'your_jwt_secret_key_change_this',
    'jwt_expire' => 86400 * 7,
];
