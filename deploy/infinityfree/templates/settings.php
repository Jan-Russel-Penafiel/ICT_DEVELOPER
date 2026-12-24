<?php

defined('FCPATH') || exit;

$_ENV['CI_ENVIRONMENT'] = 'production';
$_ENV['app.baseURL'] = 'https://ictdepartment.page.gd';
$_ENV['app.indexPage'] = '';
$_ENV['GOOGLE_CLIENT_ID'] = '';
$_ENV['GOOGLE_CLIENT_SECRET'] = '';
$_ENV['GOOGLE_FORMS_CREDENTIALS'] = ''; // Absolute path to a private service account JSON file.
$_ENV['GOOGLE_REDIRECT_URI'] = 'https://ictdepartment.page.gd/auth/google/callback';
$_ENV['database.default.hostname'] = '';
$_ENV['database.default.username'] = '';
$_ENV['database.default.password'] = '';
$_ENV['database.default.database'] = '';

$writablePath = FCPATH . 'portal-private/writable';
foreach (['', 'cache', 'debugbar', 'logs', 'private', 'session', 'uploads'] as $directory) {
    $path = $directory === '' ? $writablePath : $writablePath . DIRECTORY_SEPARATOR . $directory;
    if (! is_dir($path) && ! mkdir($path, 0750, true) && ! is_dir($path)) {
        http_response_code(503);
        exit('Portal writable directory cannot be created.');
    }

    if (! is_writable($path)) {
        http_response_code(503);
        exit('Portal writable directory is not writable.');
    }
}

foreach (['hostname', 'username', 'password', 'database'] as $field) {
    if ($_ENV['database.default.' . $field] === '') {
        http_response_code(503);
        exit('Portal database configuration is incomplete.');
    }
}
