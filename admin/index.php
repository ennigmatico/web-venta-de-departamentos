<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/_bootstrap.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$isLogged = isset($_SESSION['admin_id']);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin | Depas Yucatan</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <link rel="stylesheet" href="../assets/site.css?v=<?= filemtime(__DIR__ . '/../assets/site.css') ?>">
</head>
<body class="admin-body">
  <main class="admin-app" id="adminApp"<?= $isLogged ? '' : ' hidden' ?>>
    <aside class="admin-sidebar">
      <a class="brand" href="../">
        <span class="brand-mark"></span>
        <span>Depas Admin</span>
      </a>
      <p>Inventario, visibilidad comercial, mapa y seguimiento de prospectos en un solo panel.</p>
      <button class="button ghost-light full" id="logoutButton" type="button">Cerrar sesion</button>
    </aside>

    <section class="admin-workspace">
      <div class="admin-head">
        <div>
          <p class="eyebrow dark">Panel interno</p>
          <h1>Operacion comercial inmobiliaria</h1>
        </div>
        <a class="button soft" href="../" target="_blank">Ver sitio publico</a>
      </div>

      <section class="kpi-grid" id="kpiGrid">
        <article class="kpi-card"><span>Publicadas</span><strong id="kpiPublished">0</strong></article>
        <article class="kpi-card"><span>Destacadas</span><strong id="kpiFeatured">0</strong></article>
        <article class="kpi-card"><span>Leads nuevos</span><strong id="kpiLeads">0</strong></article>
        <article class="kpi-card"><span>Visitas pendientes</span><strong id="kpiVisits">0</strong></article>
      </section>

      <div class="admin-layout">
        <div class="admin-map-wrap">
          <div id="adminMap" class="admin-map"></div>
          <p class="map-note">Haz clic para capturar coordenadas y mantener el portafolio georreferenciado.</p>
        </div>

        <form id="apartmentForm" class="property-form">
          <input type="hidden" name="id">

          <div class="form-row two">
            <label>Titulo
              <input name="title" placeholder="Penthouse en Montebello" required>
            </label>
            <label>Tipo
              <select name="property_type">
                <option value="departamento">Departamento</option>
                <option value="penthouse">Penthouse</option>
                <option value="loft">Loft</option>
                <option value="townhouse">Townhouse</option>
              </select>
            </label>
          </div>

          <div class="form-row two">
            <label>Operacion
              <select name="operation_type">
                <option value="venta">Venta</option>
                <option value="preventa">Preventa</option>
              </select>
            </label>
            <label>Estado comercial
              <select name="status">
                <option value="disponible">Disponible</option>
                <option value="apartado">Apartado</option>
                <option value="vendido">Vendido</option>
              </select>
            </label>
          </div>

          <div class="form-row two">
            <label>Precio
              <input name="price" type="number" min="0" step="1000" placeholder="1850000">
            </label>
            <label>Moneda
              <input name="currency" value="MXN" maxlength="8">
            </label>
          </div>

          <div class="form-row two">
            <label>Ciudad / plaza
              <input name="city" value="Merida, Yucatan">
            </label>
            <label>Colonia / zona
              <input name="neighborhood" placeholder="Temozon Norte">
            </label>
          </div>

          <label>Direccion o referencia
            <input name="address" placeholder="Zona norte, cerca de..." required>
          </label>

          <div class="form-row four">
            <label>Recamaras
              <input name="bedrooms" type="number" min="0" value="2">
            </label>
            <label>Banos
              <input name="bathrooms" type="number" min="0" value="1">
            </label>
            <label>Estacionamientos
              <input name="parking_spots" type="number" min="0" value="1">
            </label>
            <label>m2
              <input name="area_m2" type="number" min="0" step="0.5" value="0">
            </label>
          </div>

          <div class="form-row two">
            <label>Mantenimiento
              <input name="maintenance_fee" type="number" min="0" step="100" value="0">
            </label>
            <label>Entrega / visita clave
              <input name="delivery_date" type="date">
            </label>
          </div>

          <div class="form-row two">
            <label>Latitud
              <input name="lat" type="number" step="0.0000001" required>
            </label>
            <label>Longitud
              <input name="lng" type="number" step="0.0000001" required>
            </label>
          </div>

          <label>Imagenes del dispositivo
            <input id="apartmentImages" name="images[]" type="file" accept="image/*" multiple>
          </label>
          <p class="field-hint">Selecciona una o varias imagenes. Se guardan localmente y se muestran como galeria.</p>
          <div id="imagePreview" class="image-preview-grid" aria-live="polite"></div>

          <label>Tour virtual URL
            <input name="virtual_tour_url" placeholder="https://...">
          </label>

          <label>Descripcion comercial
            <textarea name="description" rows="4" placeholder="Ventajas, amenidades, perfil de comprador, referencias de zona."></textarea>
          </label>

          <div class="form-row three">
            <label class="checkline">
              <input name="featured" type="checkbox" value="1">
              Destacada
            </label>
            <label class="checkline">
              <input name="is_pre_sale" type="checkbox" value="1">
              Preventa
            </label>
            <label class="checkline">
              <input name="published" type="checkbox" value="1" checked>
              Publicada
            </label>
          </div>

          <div class="form-actions">
            <button class="button primary" type="submit">Guardar propiedad</button>
            <button class="button soft" id="resetFormButton" type="button">Limpiar</button>
          </div>
          <p class="form-message" id="adminMessage"></p>
        </form>
      </div>

      <section class="admin-list">
        <div class="section-heading compact">
          <p class="eyebrow dark">Portafolio</p>
          <h2>Propiedades guardadas</h2>
        </div>
        <div id="adminList" class="admin-table"></div>
      </section>

      <section class="admin-list">
        <div class="section-heading compact">
          <p class="eyebrow dark">Prospectos</p>
          <h2>Bandeja de leads</h2>
        </div>
        <div id="leadsList" class="admin-table"></div>
      </section>
    </section>
  </main>

  <section class="admin-login-wall" id="loginWall"<?= $isLogged ? ' hidden' : '' ?>>
    <div class="property-form" style="max-width: 440px; width: min(100%, 440px);">
      <p class="eyebrow dark">Acceso admin</p>
      <h1>Entrar al panel</h1>
      <p>Usa la clave maestra para abrir la administracion.</p>
      <form id="adminLoginForm">
        <label>Contrasena
          <input name="password" type="password" autocomplete="current-password" required>
        </label>
        <div class="form-actions">
          <button class="button primary" type="submit">Entrar</button>
          <a class="button soft" href="../">Ver sitio publico</a>
        </div>
        <p class="form-message" id="adminLoginMessage"></p>
      </form>
    </div>
  </section>

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="../assets/admin.js?v=<?= filemtime(__DIR__ . '/../assets/admin.js') ?>"></script>
</body>
</html>
