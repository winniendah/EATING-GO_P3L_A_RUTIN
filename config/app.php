<?php

declare(strict_types=1);

$projectRoot = realpath(dirname(__DIR__));
$documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$appBaseUrl = '';

if ($projectRoot !== false && $documentRoot !== false) {
    $normalizedProjectRoot = str_replace('\\', '/', $projectRoot);
    $normalizedDocumentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
    $documentRootPrefix = $normalizedDocumentRoot . '/';

    if (strncasecmp($normalizedProjectRoot, $documentRootPrefix, strlen($documentRootPrefix)) === 0) {
        $appBaseUrl = substr($normalizedProjectRoot, strlen($normalizedDocumentRoot));
    }
}

if (!defined('APP_BASE_URL')) {
    define('APP_BASE_URL', rtrim($appBaseUrl, '/'));
}

function appUrl(string $path = ''): string
{
    $path = ltrim($path, '/');

    return APP_BASE_URL . '/' . $path;
}

function appImageUrl(?string $path): string
{
    if ($path === null || $path === '') {
        return '';
    }

    if (
        str_starts_with($path, 'http://') ||
        str_starts_with($path, 'https://') ||
        str_starts_with($path, '//') ||
        str_starts_with($path, 'data:')
    ) {
        return $path;
    }

    return appUrl($path);
}
