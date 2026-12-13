<?php
$config = [
    'app' => [
        'name' => 'Atlas',
        'url' => 'http://atlas.test',
    ],
    'database' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'name' => 'atlas',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
    'stripe' => [
        // Set these in config/config.local.php (do NOT commit secrets)
        'secret_key' => '',
        'publishable_key' => '',
        'webhook_secret' => '',
        'currency' => 'usd',
    ],
];
$localConfigPath = __DIR__ . '/config.local.php';
if (file_exists($localConfigPath)) {
    $localConfig = require $localConfigPath;
    $config = array_replace_recursive($config, $localConfig);
}
return $config;
