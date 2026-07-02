<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

require_admin();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = db()->query("
        SELECT id, title, slug, property_type, operation_type, price, currency, address, city, neighborhood,
               bedrooms, bathrooms, parking_spots, area_m2, maintenance_fee, lat, lng, status, image_url,
               virtual_tour_url, description, delivery_date, featured, is_pre_sale, published, created_at, updated_at
        FROM apartments
        ORDER BY updated_at DESC
    ");
    json_response(['ok' => true, 'apartments' => apartments_attach_gallery($stmt->fetchAll())]);
}

if ($method === 'POST' || $method === 'PUT') {
    $input = body_json();
    $id = clean_int($input['id'] ?? 0);
    $data = apartment_from_input($input);
    $uploadedImages = apartment_gallery_files($_FILES['images'] ?? []);

    if ($id > 0) {
        if ($data['image_url'] === '') {
            $current = db()->prepare('SELECT image_url FROM apartments WHERE id = ?');
            $current->execute([$id]);
            $data['image_url'] = (string) ($current->fetchColumn() ?: '');
        }

        $data['id'] = $id;
        $stmt = db()->prepare("
            UPDATE apartments SET
              title = :title,
              slug = :slug,
              property_type = :property_type,
              operation_type = :operation_type,
              price = :price,
              currency = :currency,
              address = :address,
              city = :city,
              neighborhood = :neighborhood,
              bedrooms = :bedrooms,
              bathrooms = :bathrooms,
              parking_spots = :parking_spots,
              area_m2 = :area_m2,
              maintenance_fee = :maintenance_fee,
              lat = :lat,
              lng = :lng,
              status = :status,
              image_url = :image_url,
              virtual_tour_url = :virtual_tour_url,
              description = :description,
              delivery_date = :delivery_date,
              featured = :featured,
              is_pre_sale = :is_pre_sale,
              published = :published
            WHERE id = :id
        ");
        $stmt->execute($data);

        if ($uploadedImages) {
            apartment_gallery_replace($id, $uploadedImages);
        }

        json_response(['ok' => true, 'id' => $id]);
    }

    $stmt = db()->prepare("
        INSERT INTO apartments
          (title, slug, property_type, operation_type, price, currency, address, city, neighborhood, bedrooms,
           bathrooms, parking_spots, area_m2, maintenance_fee, lat, lng, status, image_url, virtual_tour_url,
           description, delivery_date, featured, is_pre_sale, published)
        VALUES
          (:title, :slug, :property_type, :operation_type, :price, :currency, :address, :city, :neighborhood, :bedrooms,
           :bathrooms, :parking_spots, :area_m2, :maintenance_fee, :lat, :lng, :status, :image_url, :virtual_tour_url,
           :description, :delivery_date, :featured, :is_pre_sale, :published)
    ");
    $stmt->execute($data);
    $newId = (int) db()->lastInsertId();

    if ($uploadedImages) {
        apartment_gallery_replace($newId, $uploadedImages);
    }

    json_response(['ok' => true, 'id' => $newId], 201);
}

if ($method === 'DELETE') {
    $id = clean_int($_GET['id'] ?? 0);
    if ($id <= 0) {
        json_response(['ok' => false, 'error' => 'ID invalido.'], 422);
    }

    $stmt = db()->prepare('DELETE FROM apartments WHERE id = ?');
    $stmt->execute([$id]);
    json_response(['ok' => true]);
}

json_response(['ok' => false, 'error' => 'Metodo no permitido.'], 405);
