<?php
/**
 * includes/db.php
 * Database connection (PDO + MySQL). Creates the variable $pdo.
 * Local WampServer works with the defaults below.
 * On the live server, create includes/db.config.php to override them
 * (that file is kept out of GitHub).
 */
$config = array(
    'host'     => 'localhost',
    'dbname'   => 'stleos-kyegobe',
    'username' => 'root',
    'password' => '',
);

$hostName = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : '';
$isLocal  = strpos($hostName, 'localhost') === 0 || strpos($hostName, '127.0.0.1') === 0;
$liveFile = _DIR_ . '/db.config.php';
if (!$isLocal && is_file($liveFile)) {
    $config = array_merge($config, require $liveFile);
}

try {
    $pdo = new PDO(
        "mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4",
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    die('Database connection failed.');
}