<?php

declare(strict_types=1);

$baseUrl = getenv('app_baseURL') ?: 'http://localhost:8080/';
$host = parse_url($baseUrl, PHP_URL_HOST) ?: 'localhost';
$port = parse_url($baseUrl, PHP_URL_PORT);
$authority = $port === null ? $host : $host . ':' . $port;
$probe = curl_init('http://127.0.0.1/health/ready');
curl_setopt_array($probe, [
    CURLOPT_CONNECTTIMEOUT_MS => 1000,
    CURLOPT_TIMEOUT_MS => 5000,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Host: ' . $authority, 'X-Forwarded-Proto: https'],
]);

$body = curl_exec($probe);
$status = curl_getinfo($probe, CURLINFO_RESPONSE_CODE);
curl_close($probe);

exit(is_string($body) && $status === 200 && json_decode($body, true) === ['status' => 'ok'] ? 0 : 1);
