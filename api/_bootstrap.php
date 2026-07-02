<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

ini_set('display_errors', '0');
error_reporting(E_ALL);

set_exception_handler(static function (Throwable $exception): void {
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }

    echo json_encode([
        'ok' => false,
        'error' => 'Error interno del servidor.',
        'detail' => $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
});

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

session_name(APP_SESSION_NAME);
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

function admin_auth_state(): array
{
    $state = $_SESSION['admin_auth'] ?? null;
    if (!is_array($state)) {
        $state = ['attempts' => 0, 'locked_until' => 0];
    }

    return [
        'attempts' => max(0, (int) ($state['attempts'] ?? 0)),
        'locked_until' => max(0, (int) ($state['locked_until'] ?? 0)),
    ];
}

function admin_auth_is_locked(): bool
{
    $state = admin_auth_state();
    return $state['locked_until'] > time();
}

function admin_auth_remaining_seconds(): int
{
    $state = admin_auth_state();
    return max(0, $state['locked_until'] - time());
}

function admin_auth_register_failure(): void
{
    $state = admin_auth_state();
    $attempts = $state['attempts'] + 1;
    $lockedUntil = 0;

    if ($attempts >= ADMIN_MAX_LOGIN_ATTEMPTS) {
        $attempts = ADMIN_MAX_LOGIN_ATTEMPTS;
        $lockedUntil = time() + (ADMIN_LOCK_MINUTES * 60);
    }

    $_SESSION['admin_auth'] = [
        'attempts' => $attempts,
        'locked_until' => $lockedUntil,
    ];
}

function admin_auth_reset(): void
{
    $_SESSION['admin_auth'] = [
        'attempts' => 0,
        'locked_until' => 0,
    ];
}

function admin_lock_message(): string
{
    $minutes = (int) ceil(admin_auth_remaining_seconds() / 60);
    return "Acceso bloqueado temporalmente. Intenta de nuevo en {$minutes} minuto(s).";
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    ensure_apartment_gallery_schema($pdo);

    return $pdo;
}

function ensure_apartment_gallery_schema(PDO $pdo): void
{
    $uploadDir = apartment_upload_dir();
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS apartment_images (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            apartment_id INT UNSIGNED NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            sort_order INT UNSIGNED NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_apartment_images_apartment
              FOREIGN KEY (apartment_id) REFERENCES apartments(id)
              ON DELETE CASCADE,
            INDEX idx_apartment_images_apartment (apartment_id, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function apartment_upload_dir(): string
{
    return __DIR__ . '/../uploads/apartments';
}

function apartment_image_public_path(string $fileName): string
{
    return 'uploads/apartments/' . $fileName;
}

function apartment_gallery_files(array $files): array
{
    if (!isset($files['name']) || !is_array($files['name'])) {
        return [];
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $savedPaths = [];
    $count = count($files['name']);

    for ($index = 0; $index < $count; $index++) {
        $error = (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($error !== UPLOAD_ERR_OK) {
            json_response(['ok' => false, 'error' => 'No se pudieron leer una o mas imagenes.'], 422);
        }

        $tmpName = (string) ($files['tmp_name'][$index] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            json_response(['ok' => false, 'error' => 'Imagen invalida.'], 422);
        }

        $mime = $finfo->file($tmpName) ?: '';
        if (!isset($allowedMimeTypes[$mime])) {
            json_response(['ok' => false, 'error' => 'Solo se permiten imagenes JPG, PNG, WEBP o GIF.'], 422);
        }

        $extension = $allowedMimeTypes[$mime];
        $fileName = sprintf('apt_%s_%s.%s', date('YmdHis'), bin2hex(random_bytes(5)), $extension);
        $target = apartment_upload_dir() . DIRECTORY_SEPARATOR . $fileName;

        if (!move_uploaded_file($tmpName, $target)) {
          json_response(['ok' => false, 'error' => 'No se pudo guardar una imagen.'], 500);
        }

        $savedPaths[] = apartment_image_public_path($fileName);
    }

    return $savedPaths;
}

function apartment_gallery_from_row(array $row): array
{
    $paths = apartment_gallery_for_id((int) ($row['id'] ?? 0));

    if (!$paths) {
        $fallback = trim((string) ($row['image_url'] ?? ''));
        if ($fallback !== '') {
            $decoded = json_decode($fallback, true);
            if (is_array($decoded)) {
                $paths = array_values(array_filter(array_map('trim', $decoded)));
            } else {
                $paths = [$fallback];
            }
        }
    }

    $paths = array_values(array_filter(array_map(static fn($path) => trim((string) $path), $paths)));
    return [
        'images' => $paths,
        'cover_image' => $paths[0] ?? '',
    ];
}

function apartment_gallery_for_id(int $apartmentId): array
{
    if ($apartmentId <= 0) {
        return [];
    }

    if (!has_column('apartment_images', 'file_path')) {
        return [];
    }

    $stmt = db()->prepare('SELECT file_path FROM apartment_images WHERE apartment_id = ? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$apartmentId]);

    return array_values(array_filter(array_map(static fn($row) => trim((string) ($row['file_path'] ?? '')), $stmt->fetchAll())));
}

function apartment_gallery_replace(int $apartmentId, array $paths): void
{
    $paths = array_values(array_filter(array_map(static fn($path) => trim((string) $path), $paths)));
    if ($apartmentId <= 0 || !$paths) {
        return;
    }

    $pdo = db();
    $pdo->prepare('DELETE FROM apartment_images WHERE apartment_id = ?')->execute([$apartmentId]);

    $insert = $pdo->prepare('INSERT INTO apartment_images (apartment_id, file_path, sort_order) VALUES (?, ?, ?)');
    foreach ($paths as $position => $path) {
        $insert->execute([$apartmentId, $path, $position]);
    }

    if (has_column('apartments', 'image_url')) {
        $pdo->prepare('UPDATE apartments SET image_url = ? WHERE id = ?')->execute([$paths[0] ?? '', $apartmentId]);
    }
}

function apartments_attach_gallery(array $apartments): array
{
    return array_map(static function (array $apartment): array {
        return array_merge($apartment, apartment_gallery_from_row($apartment));
    }, $apartments);
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function body_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        json_response(['ok' => false, 'error' => 'JSON invalido.'], 400);
    }

    return $decoded;
}

function require_admin(): int
{
    if (!isset($_SESSION['admin_id'])) {
        json_response(['ok' => false, 'error' => 'No autorizado.'], 401);
    }

    return (int) $_SESSION['admin_id'];
}

function clean_string(mixed $value, int $max = 255): string
{
    $value = trim((string) $value);
    if (mb_strlen($value) > $max) {
        $value = mb_substr($value, 0, $max);
    }
    return $value;
}

function clean_float(mixed $value): float
{
    return (float) str_replace(',', '.', (string) $value);
}

function clean_int(mixed $value): int
{
    return max(0, (int) $value);
}

function clean_email(mixed $value): string
{
    $email = clean_string($value, 180);
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
}

function clean_bool(mixed $value): int
{
    return !empty($value) ? 1 : 0;
}

function clean_date(mixed $value): ?string
{
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : null;
}

function slugify(string $value): string
{
    $value = mb_strtolower(trim($value));
    $value = preg_replace('/[^\p{L}\p{N}]+/u', '-', $value) ?? '';
    $value = trim($value, '-');
    return $value !== '' ? mb_substr($value, 0, 180) : 'propiedad';
}

function table_columns(string $table): array
{
    static $cache = [];

    if (isset($cache[$table])) {
        return $cache[$table];
    }

    $stmt = db()->prepare("
        SELECT COLUMN_NAME
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
    ");
    $stmt->execute([DB_NAME, $table]);

    $cache[$table] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    return $cache[$table];
}

function has_column(string $table, string $column): bool
{
    return in_array($column, table_columns($table), true);
}

function select_expr(string $table, string $column, string $fallback): string
{
    return has_column($table, $column) ? $column : $fallback . ' AS ' . $column;
}

function apartments_public_where(): string
{
    return has_column('apartments', 'published') ? 'published = 1' : '1 = 1';
}

function unique_apartment_slug(string $title, ?int $exceptId = null): string
{
    if (!has_column('apartments', 'slug')) {
        return slugify($title);
    }

    $base = slugify($title);
    $slug = $base;
    $suffix = 2;

    while (true) {
        $sql = 'SELECT id FROM apartments WHERE slug = ?';
        $params = [$slug];

        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }

        $stmt = db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }

        $slug = $base . '-' . $suffix;
        $suffix++;
    }
}

function apartment_from_input(array $input): array
{
    $title = clean_string($input['title'] ?? '', 160);
    $address = clean_string($input['address'] ?? '', 220);
    $lat = clean_float($input['lat'] ?? 0);
    $lng = clean_float($input['lng'] ?? 0);

    if ($title === '' || $address === '' || $lat === 0.0 || $lng === 0.0) {
        json_response([
            'ok' => false,
            'error' => 'Faltan datos: titulo, direccion y punto del mapa son obligatorios.',
        ], 422);
    }

    $status = clean_string($input['status'] ?? 'disponible', 20);
    if (!in_array($status, ['disponible', 'apartado', 'vendido'], true)) {
        $status = 'disponible';
    }

    $propertyType = clean_string($input['property_type'] ?? 'departamento', 40);
    if (!in_array($propertyType, ['departamento', 'penthouse', 'loft', 'townhouse'], true)) {
        $propertyType = 'departamento';
    }

    $operationType = clean_string($input['operation_type'] ?? 'venta', 40);
    if (!in_array($operationType, ['venta', 'preventa'], true)) {
        $operationType = 'venta';
    }

    $id = clean_int($input['id'] ?? 0);

    return [
        'title' => $title,
        'slug' => unique_apartment_slug($title, $id > 0 ? $id : null),
        'price' => clean_float($input['price'] ?? 0),
        'currency' => clean_string($input['currency'] ?? 'MXN', 8) ?: 'MXN',
        'address' => $address,
        'city' => clean_string($input['city'] ?? 'Yucatan', 120) ?: 'Yucatan',
        'neighborhood' => clean_string($input['neighborhood'] ?? '', 120),
        'property_type' => $propertyType,
        'operation_type' => $operationType,
        'bedrooms' => clean_int($input['bedrooms'] ?? 1),
        'bathrooms' => clean_int($input['bathrooms'] ?? 1),
        'parking_spots' => clean_int($input['parking_spots'] ?? 0),
        'area_m2' => clean_float($input['area_m2'] ?? 0),
        'maintenance_fee' => clean_float($input['maintenance_fee'] ?? 0),
        'lat' => $lat,
        'lng' => $lng,
        'status' => $status,
        'image_url' => clean_string($input['image_url'] ?? '', 1000),
        'virtual_tour_url' => clean_string($input['virtual_tour_url'] ?? '', 1000),
        'description' => trim((string) ($input['description'] ?? '')),
        'delivery_date' => clean_date($input['delivery_date'] ?? null),
        'featured' => clean_bool($input['featured'] ?? 0),
        'is_pre_sale' => clean_bool($input['is_pre_sale'] ?? 0),
        'published' => clean_bool($input['published'] ?? 0),
    ];
}

function lead_from_input(array $input): array
{
    $fullName = clean_string($input['full_name'] ?? '', 160);
    $phone = clean_string($input['phone'] ?? '', 40);
    $message = clean_string($input['message'] ?? '', 1200);

    if ($fullName === '' || $phone === '') {
        json_response(['ok' => false, 'error' => 'Nombre y telefono son obligatorios.'], 422);
    }

    $preferred = clean_string($input['preferred_contact'] ?? 'whatsapp', 20);
    if (!in_array($preferred, ['whatsapp', 'llamada', 'email'], true)) {
        $preferred = 'whatsapp';
    }

    $status = clean_string($input['status'] ?? 'nuevo', 20);
    if (!in_array($status, ['nuevo', 'contactado', 'calificado', 'visita', 'cerrado', 'perdido'], true)) {
        $status = 'nuevo';
    }

    return [
        'apartment_id' => clean_int($input['apartment_id'] ?? 0) ?: null,
        'full_name' => $fullName,
        'phone' => $phone,
        'email' => clean_email($input['email'] ?? ''),
        'message' => $message,
        'preferred_contact' => $preferred,
        'budget' => clean_float($input['budget'] ?? 0),
        'visit_date' => clean_date($input['visit_date'] ?? null),
        'source' => clean_string($input['source'] ?? 'web', 40) ?: 'web',
        'status' => $status,
    ];
}
