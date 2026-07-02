<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Metodo no permitido.'], 405);
}

$data = lead_from_input(body_json());

if ($data['apartment_id'] !== null) {
    $stmt = db()->prepare('SELECT id FROM apartments WHERE id = ? AND published = 1 LIMIT 1');
    $stmt->execute([$data['apartment_id']]);
    if (!$stmt->fetch()) {
        json_response(['ok' => false, 'error' => 'La propiedad seleccionada ya no esta disponible.'], 422);
    }
}

$stmt = db()->prepare("
    INSERT INTO leads
      (apartment_id, full_name, phone, email, message, preferred_contact, budget, visit_date, source, status)
    VALUES
      (:apartment_id, :full_name, :phone, :email, :message, :preferred_contact, :budget, :visit_date, :source, :status)
");
$stmt->execute($data);

json_response([
    'ok' => true,
    'message' => 'Solicitud enviada. El equipo comercial ya puede darle seguimiento.',
], 201);
