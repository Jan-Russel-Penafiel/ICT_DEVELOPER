<?php

if (PHP_SAPI !== 'cli') {
    exit;
}

define('FCPATH', __DIR__ . '/htdocs/');
$_SERVER['SCRIPT_NAME'] = '/index.php';
$private = FCPATH . 'portal-private/';
require $private . 'settings.php';
define('ENVIRONMENT', 'production');
require $private . 'app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';
CodeIgniter\Boot::bootConsole($paths);

$app = new Config\App();
$root = $_ENV['app.baseURL'];
if (str_ends_with($root, '/') || rtrim($app->baseURL, '/') !== $root || $app->indexPage !== ''
    || site_url('login') !== $root . '/login'
    || site_url('auth/google/callback') !== $_ENV['GOOGLE_REDIRECT_URI']) {
    throw new RuntimeException('Packaged URLs do not match the production settings.');
}

$database = new Config\Database();
foreach (['hostname', 'username', 'password', 'database'] as $field) {
    if ($database->default[$field] !== $_ENV['database.default.' . $field]) {
        throw new RuntimeException("Packaged database field $field does not match settings.php.");
    }
}

echo "Verified production URLs and database settings without connecting to MySQL.\n";
