<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Metodo no permitido.'], 405);
}

if (admin_auth_is_locked()) {
    json_response(['ok' => false, 'error' => admin_lock_message()], 423);
}

$input = body_json();
$password = (string) ($input['password'] ?? '');

if ($password === '') {
    json_response(['ok' => false, 'error' => 'La contrasena es obligatoria.'], 422);
}

if (!password_verify($password, ADMIN_ACCESS_PASSWORD_HASH)) {
    admin_auth_register_failure();
    if (admin_auth_is_locked()) {
        json_response(['ok' => false, 'error' => admin_lock_message()], 423);
    }
    json_response(['ok' => false, 'error' => 'Acceso incorrecto.'], 401);
}

admin_auth_reset();
session_regenerate_id(true);
$_SESSION['admin_id'] = 1;
$_SESSION['admin_username'] = 'admin';

json_response([
    'ok' => true,
    'admin' => [
        'id' => 1,
        'username' => 'admin',
    ],
]);
