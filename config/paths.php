<?php

const APP_NAME = 'Sokoni';

// URL web du projet, avec « / » final : '/duka/' en local.
// Déduite de DOCUMENT_ROOT, pour fonctionner partout sans modification.
if (!defined('BASE_URL')) {
    $appRoot = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $docRoot = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $basePath = ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) ? substr($appRoot, strlen($docRoot)) : '';

    define('BASE_URL', rtrim($basePath, '/') . '/');
    unset($appRoot, $docRoot, $basePath);
}
