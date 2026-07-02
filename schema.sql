CREATE DATABASE IF NOT EXISTS depas
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE depas;

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(80) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS apartments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  slug VARCHAR(190) NULL UNIQUE,
  property_type ENUM('departamento','penthouse','loft','townhouse') NOT NULL DEFAULT 'departamento',
  operation_type ENUM('venta','preventa') NOT NULL DEFAULT 'venta',
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency VARCHAR(8) NOT NULL DEFAULT 'MXN',
  address VARCHAR(220) NOT NULL,
  city VARCHAR(120) NOT NULL DEFAULT 'Yucatan',
  neighborhood VARCHAR(120) NOT NULL DEFAULT '',
  bedrooms TINYINT UNSIGNED NOT NULL DEFAULT 1,
  bathrooms TINYINT UNSIGNED NOT NULL DEFAULT 1,
  parking_spots TINYINT UNSIGNED NOT NULL DEFAULT 0,
  area_m2 DECIMAL(8,2) NOT NULL DEFAULT 0,
  maintenance_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
  lat DECIMAL(10,7) NOT NULL,
  lng DECIMAL(10,7) NOT NULL,
  status ENUM('disponible','apartado','vendido') NOT NULL DEFAULT 'disponible',
  image_url TEXT NULL,
  virtual_tour_url TEXT NULL,
  description TEXT NULL,
  delivery_date DATE NULL,
  featured TINYINT(1) NOT NULL DEFAULT 0,
  is_pre_sale TINYINT(1) NOT NULL DEFAULT 0,
  published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_status (status),
  INDEX idx_published (published, featured),
  INDEX idx_city (city),
  INDEX idx_location (lat, lng)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS apartment_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  apartment_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_apartment_images_apartment
    FOREIGN KEY (apartment_id) REFERENCES apartments(id)
    ON DELETE CASCADE,
  INDEX idx_apartment_images_apartment (apartment_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS leads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  apartment_id INT UNSIGNED NULL,
  full_name VARCHAR(160) NOT NULL,
  phone VARCHAR(40) NOT NULL,
  email VARCHAR(180) NOT NULL DEFAULT '',
  message TEXT NULL,
  preferred_contact ENUM('whatsapp','llamada','email') NOT NULL DEFAULT 'whatsapp',
  budget DECIMAL(12,2) NOT NULL DEFAULT 0,
  visit_date DATE NULL,
  source VARCHAR(40) NOT NULL DEFAULT 'web',
  status ENUM('nuevo','contactado','calificado','visita','cerrado','perdido') NOT NULL DEFAULT 'nuevo',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_leads_apartment
    FOREIGN KEY (apartment_id) REFERENCES apartments(id)
    ON DELETE SET NULL,
  INDEX idx_leads_status (status),
  INDEX idx_leads_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO apartments
  (title, slug, property_type, operation_type, price, currency, address, city, neighborhood, bedrooms, bathrooms, parking_spots, area_m2, maintenance_fee, lat, lng, status, image_url, virtual_tour_url, description, delivery_date, featured, is_pre_sale, published)
VALUES
  (
    'Departamento modelo en Merida Norte',
    'departamento-modelo-en-merida-norte',
    'departamento',
    'venta',
    1850000,
    'MXN',
    'Zona norte, Merida',
    'Merida, Yucatan',
    'Temozon Norte',
    2,
    2,
    1,
    78,
    1850,
    21.0399220,
    -89.5925850,
    'disponible',
    'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1200&q=80',
    '',
    'Departamento luminoso con distribucion comoda, ideal para vivir o invertir, con amenidades y conectividad inmediata.',
    NULL,
    1,
    0,
    1
  ),
  (
    'Loft cerca de servicios',
    'loft-cerca-de-servicios',
    'loft',
    'venta',
    1290000,
    'MXN',
    'Merida, zona urbana',
    'Merida, Yucatan',
    'Garcia Gineres',
    1,
    1,
    1,
    52,
    1200,
    20.9871160,
    -89.6208450,
    'disponible',
    'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?auto=format&fit=crop&w=1200&q=80',
    '',
    'Loft compacto con ubicacion practica y acceso rapido a avenidas principales.',
    NULL,
    0,
    0,
    1
  ),
  (
    'Penthouse preventa con rooftop',
    'penthouse-preventa-con-rooftop',
    'penthouse',
    'preventa',
    3490000,
    'MXN',
    'Corredor premium de Merida',
    'Merida, Yucatan',
    'Montebello',
    3,
    3,
    2,
    146,
    2800,
    21.0265140,
    -89.5801720,
    'apartado',
    'https://images.unsplash.com/photo-1613977257363-707ba9348227?auto=format&fit=crop&w=1200&q=80',
    '',
    'Proyecto de preventa con rooftop, elevador y amenidades orientadas a inversionistas y familias.',
    '2027-03-01',
    1,
    1,
    1
  )
ON DUPLICATE KEY UPDATE title = VALUES(title);
