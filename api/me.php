<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if (!isset($_SESSION['admin_id'])) {
    json_response([
        'ok' => true,
        'logged' => false,
        'needs_setup' => false,
        'locked' => admin_auth_is_locked(),
        'remaining_seconds' => admin_auth_remaining_seconds(),
    ]);
}

json_response([
    'ok' => true,
    'logged' => true,
    'needs_setup' => false,
    'locked' => false,
    'remaining_seconds' => 0,
    'admin' => [
        'id' => (int) $_SESSION['admin_id'],
        'username' => $_SESSION['admin_username'] ?? 'admin',
    ],
]);
