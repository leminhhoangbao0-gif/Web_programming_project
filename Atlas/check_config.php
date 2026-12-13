<?php

$config = require __DIR__ . '/config/config.php';

var_dump(file_exists(__DIR__ . '/config/config.local.php'));

var_dump(array_key_exists('database', $config));

var_dump(strlen((string)($config['database']['password'] ?? '')));