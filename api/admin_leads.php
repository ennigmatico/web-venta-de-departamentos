<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

require_admin();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = db()->query("
        SELECT
          l.id, l.apartment_id, l.full_name, l.phone, l.email, l.message, l.preferred_contact,
          l.budget, l.visit_date, l.source, l.status, l.created_at, l.updated_at,
          a.title AS apartment_title, a.city AS apartment_city
        FROM leads l
        LEFT JOIN apartments a ON a.id = l.apartment_id
        ORDER BY l.created_at DESC
    ");
    json_response(['ok' => true, 'leads' => $stmt->fetchAll()]);
}

if ($method === 'PATCH') {
    $input = body_json();
    $id = clean_int($input['id'] ?? 0);
    if ($id <= 0) {
        json_response(['ok' => false, 'error' => 'ID invalido.'], 422);
    }

    $status = clean_string($input['status'] ?? '', 20);
    if (!in_array($status, ['nuevo', 'contactado', 'calificado', 'visita', 'cerrado', 'perdido'], true)) {
        json_response(['ok' => false, 'error' => 'Estado de lead invalido.'], 422);
    }

    $stmt = db()->prepare('UPDATE leads SET status = ? WHERE id = ?');
    $stmt->execute([$status, $id]);

    json_response(['ok' => true]);
}

json_response(['ok' => false, 'error' => 'Metodo no permitido.'], 405);
