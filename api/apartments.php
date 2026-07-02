<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$conditions = [apartments_public_where()];
$params = [];

$search = clean_string($_GET['q'] ?? '', 120);
if ($search !== '') {
    $searchParts = ['title LIKE :search', 'city LIKE :search', 'address LIKE :search'];
    if (has_column('apartments', 'neighborhood')) {
        $searchParts[] = 'neighborhood LIKE :search';
    }
    $conditions[] = '(' . implode(' OR ', $searchParts) . ')';
    $params['search'] = '%' . $search . '%';
}

$city = clean_string($_GET['city'] ?? '', 120);
if ($city !== '') {
    $conditions[] = 'city = :city';
    $params['city'] = $city;
}

$bedrooms = clean_int($_GET['bedrooms'] ?? 0);
if ($bedrooms > 0) {
    $conditions[] = 'bedrooms >= :bedrooms';
    $params['bedrooms'] = $bedrooms;
}

$minPrice = clean_float($_GET['min_price'] ?? 0);
if ($minPrice > 0) {
    $conditions[] = 'price >= :min_price';
    $params['min_price'] = $minPrice;
}

$maxPrice = clean_float($_GET['max_price'] ?? 0);
if ($maxPrice > 0) {
    $conditions[] = 'price <= :max_price';
    $params['max_price'] = $maxPrice;
}

$featured = clean_int($_GET['featured'] ?? 0);
if ($featured === 1 && has_column('apartments', 'featured')) {
    $conditions[] = 'featured = 1';
}

$orderFeatured = has_column('apartments', 'featured') ? 'featured DESC,' : '';
$orderPublished = has_column('apartments', 'published') ? 'published DESC,' : '';

$sql = "
    SELECT
      id,
      title,
      " . select_expr('apartments', 'slug', "''") . ",
      " . select_expr('apartments', 'property_type', "'departamento'") . ",
      " . select_expr('apartments', 'operation_type', "'venta'") . ",
      price,
      currency,
      address,
      city,
      " . select_expr('apartments', 'neighborhood', "''") . ",
      bedrooms,
      bathrooms,
      " . select_expr('apartments', 'parking_spots', '0') . ",
      area_m2,
      " . select_expr('apartments', 'maintenance_fee', '0') . ",
      lat,
      lng,
      status,
      image_url,
      " . select_expr('apartments', 'virtual_tour_url', "''") . ",
      description,
      " . select_expr('apartments', 'delivery_date', 'NULL') . ",
      " . select_expr('apartments', 'featured', '0') . ",
      " . select_expr('apartments', 'is_pre_sale', '0') . ",
      " . select_expr('apartments', 'published', '1') . ",
      created_at
    FROM apartments
    WHERE " . implode(' AND ', $conditions) . "
    ORDER BY {$orderFeatured} {$orderPublished} created_at DESC
";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$apartments = apartments_attach_gallery($stmt->fetchAll());

$summary = db()->query("
    SELECT
      COUNT(*) AS total,
      COALESCE(MIN(price), 0) AS min_price,
      COALESCE(MAX(price), 0) AS max_price,
      " . (has_column('apartments', 'featured')
        ? "COUNT(CASE WHEN featured = 1 THEN 1 END)"
        : "0") . " AS featured_count
    FROM apartments
    WHERE " . apartments_public_where() . "
")->fetch();

$cities = db()->query("
    SELECT city
    FROM apartments
    WHERE " . apartments_public_where() . "
    GROUP BY city
    ORDER BY city ASC
")->fetchAll(PDO::FETCH_COLUMN);

json_response([
    'ok' => true,
    'apartments' => $apartments,
    'summary' => [
        'total' => (int) ($summary['total'] ?? 0),
        'min_price' => (float) ($summary['min_price'] ?? 0),
        'max_price' => (float) ($summary['max_price'] ?? 0),
        'featured_count' => (int) ($summary['featured_count'] ?? 0),
        'cities' => $cities,
    ],
]);
