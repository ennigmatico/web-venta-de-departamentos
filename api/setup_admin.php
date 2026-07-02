<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Metodo no permitido.'], 405);
}

json_response(['ok' => false, 'error' => 'La creacion de cuentas admin esta deshabilitada.'], 403);
