<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

$cookieSecure = (($_SERVER['HTTPS'] ?? '') !== '') || (($_SERVER['SERVER_PORT'] ?? '') === '443');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $cookieSecure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Csrf.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/UserRepository.php';
require_once __DIR__ . '/CustomerRepository.php';
require_once __DIR__ . '/NoteRepository.php';
require_once __DIR__ . '/ChatRepository.php';
require_once __DIR__ . '/DashboardRepository.php';
require_once __DIR__ . '/layout.php';
