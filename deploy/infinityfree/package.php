<?php

if (PHP_SAPI !== 'cli') {
    exit;
}

chdir(dirname(__DIR__, 2));
$stage = 'deploy/infinityfree/local/dependencies';
$upload = __DIR__ . '/htdocs';
$settings = $upload . '/portal-private/settings.php';
$source = __DIR__ . '/settings.php';
$template = __DIR__ . '/templates/settings.php';
$previous = __DIR__ . '/local/settings.sha256';
if (! is_file($source)) {
    throw new RuntimeException('Create private settings.php from templates/settings.php before packaging.');
}
define('FCPATH', $upload . DIRECTORY_SEPARATOR);
require $source;
if (! filter_var($_ENV['app.baseURL'], FILTER_VALIDATE_URL)
    || parse_url($_ENV['app.baseURL'], PHP_URL_SCHEME) !== 'https') {
    throw new RuntimeException('Set an HTTPS base URL in settings.php.');
}
if (is_file($settings) && ! in_array(hash_file('sha256', $settings), [
    hash_file('sha256', $source),
    hash_file('sha256', $template),
    is_file($previous) ? trim(file_get_contents($previous)) : '',
], true)) {
    throw new RuntimeException('Back up and move the configured htdocs folder before rebuilding.');
}
if (! is_dir($stage) && ! mkdir($stage, 0750, true)) {
    throw new RuntimeException('Cannot create the build directory.');
}
foreach (['composer.json', 'composer.lock'] as $file) {
    if (! copy($file, "$stage/$file")) {
        throw new RuntimeException("Cannot stage $file.");
    }
}
passthru("composer install --working-dir=$stage --no-dev --prefer-dist --no-interaction --optimize-autoloader", $status);
if ($status !== 0) {
    exit($status);
}

$output = __DIR__ . '/infinityfree.zip';
$zip = new ZipArchive();
if ($zip->open($output, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    throw new RuntimeException('Cannot open archive.');
}

function deploymentConfig(string $name, string $php): string
{
    if ($name === 'Config/App.php') {
        foreach (['baseURL', 'indexPage'] as $field) {
            $php = preg_replace_callback(
                '~public string \$' . $field . ' = [^;]+;~',
                static fn () => 'public string $' . $field . ' = ' . var_export($_ENV['app.' . $field], true) . ';',
                $php, 1, $count
            );
            if ($count !== 1) {
                throw new RuntimeException("Cannot configure App.php field $field.");
            }
        }
        return $php;
    }

    // BaseConfig fills the default group from database.default.* in settings.php.
    $php = preg_replace(
        "~^        '(hostname|username|password|database)'\\s*=>[^\\r\\n]*~m",
        "        '$1' => '', // Loaded from portal-private/settings.php",
        $php, 4, $count
    );
    if ($count !== 4) {
        throw new RuntimeException('Cannot configure the default database group.');
    }
    return $php;
}

function packageTree(ZipArchive $zip, string $source, string $target, array $extensions = []): void
{
    $root = realpath($source);
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        $name = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        if ($file->isLink() || preg_match('~(^|/)\.~', $name)) {
            continue;
        }
        if ($extensions && ! in_array($file->getExtension(), $extensions, true)) {
            continue;
        }
        if ($source === 'app' && in_array($name, ['Config/App.php', 'Config/Database.php'], true)) {
            $added = $zip->addFromString("$target/$name", deploymentConfig($name, file_get_contents($file->getPathname())));
        } else {
            $added = $zip->addFile($file->getPathname(), "$target/$name");
        }
        if (! $added) {
            throw new RuntimeException("Cannot package $name.");
        }
    }
}

packageTree($zip, 'app', 'portal-private/app', ['php', 'html', 'css', 'js']);
packageTree($zip, "$stage/vendor", 'portal-private/vendor');
packageTree($zip, 'public/assets', 'assets', ['css', 'js', 'txt', 'md']);
$zip->addFile('public/assets/.htaccess', 'assets/.htaccess');
foreach (['favicon.ico', 'robots.txt', 'ccslogo.png', 'ict.png', 'ict.jpg', 'sksu.png'] as $file) {
    $zip->addFile("public/$file", $file);
}
foreach (['cache', 'debugbar', 'logs', 'private', 'session', 'uploads'] as $directory) {
    $zip->addFromString("portal-private/writable/$directory/index.html", '');
}
$zip->addFromString('portal-private/writable/index.html', '');
$zip->addFile(__DIR__ . '/templates/.htaccess', '.htaccess');
$zip->addFromString('portal-private/.htaccess', "Require all denied\n");
$zip->addFile($source, 'portal-private/settings.php');
$index = str_replace(
    "require FCPATH . '../app/Config/Paths.php';",
    "require FCPATH . 'portal-private/settings.php';\nrequire FCPATH . 'portal-private/app/Config/Paths.php';",
    file_get_contents('public/index.php'),
    $count
);
if ($count !== 1 || ! $zip->addFromString('index.php', $index) || ! $zip->close()) {
    throw new RuntimeException('Failed to build the front controller or archive.');
}
if ($zip->open($output, ZipArchive::CHECKCONS) !== true || ! $zip->extractTo($upload) || ! $zip->close()) {
    throw new RuntimeException('Failed to extract the deployment archive.');
}
if (file_put_contents($previous, hash_file('sha256', $settings), LOCK_EX) === false) {
    throw new RuntimeException('Failed to record the packaged settings checksum.');
}
echo "Created $output and $upload\n";
