<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Invermiraminvesment | Estrategia e inversion inmobiliaria en Mexico</title>
  <meta name="description" content="Consultoria integral para invertir en bienes raices: preventas, activos de renta, residencias vacacionales, retiro, seguros, Afore e Infonavit con atencion directa de Isabel Maldonado.">
  <meta name="keywords" content="inversion inmobiliaria, bienes raices, preventa, renta vacacional, plusvalia, retiro, Infonavit, Afore, seguros, Merida">
  <meta name="author" content="Invermiraminvesment">
  <meta name="robots" content="index,follow,max-image-preview:large">
  <meta name="theme-color" content="#123c38">
  <meta name="format-detection" content="telephone=no">
  <link rel="canonical" href="https://invermiraminvesment.com.mx/">
  <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
  <link rel="apple-touch-icon" href="assets/favicon.svg">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="es_MX">
  <meta property="og:site_name" content="Invermiraminvesment">
  <meta property="og:title" content="Invermiraminvesment | Estrategia e inversion inmobiliaria">
  <meta property="og:description" content="Impulsa tu negocio y protege tu patrimonio con oportunidades inmobiliarias en zonas de alta plusvalia.">
  <meta property="og:url" content="https://invermiraminvesment.com.mx/">
  <meta property="og:image" content="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=80">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="Invermiraminvesment | Inversion inmobiliaria">
  <meta name="twitter:description" content="Consultoria patrimonial, preventas, renta, retiro, seguros e Infonavit con atencion directa por WhatsApp.">
  <meta name="twitter:image" content="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=80">
  <link rel="preconnect" href="https://unpkg.com">
  <link rel="preconnect" href="https://images.unsplash.com">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <link rel="stylesheet" href="assets/tailwind.css?v=20260628-tailwind">
  <link rel="stylesheet" href="assets/site.css?v=<?= filemtime(__DIR__ . '/assets/site.css') ?>">
  <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "RealEstateAgent",
      "name": "Invermiraminvesment",
      "url": "https://invermiraminvesment.com.mx/",
      "description": "Consultoria integral en inversion inmobiliaria, plusvalia, preventa, renta, retiro, seguros, Afore e Infonavit.",
      "areaServed": "Mexico",
      "contactPoint": {
        "@type": "ContactPoint",
        "telephone": "+52-55-4369-3345",
        "contactType": "sales",
        "availableLanguage": "Spanish"
      }
    }
  </script>
</head>
<body>
  <header class="topbar" aria-label="Navegacion principal">
    <a class="brand" href="./" aria-label="Invermiraminvesment inicio">
      <span class="brand-mark"></span>
      <span>Invermiraminvesment</span>
    </a>
    <nav>
      <a href="#vision">Vision</a>
      <a href="#mapa">Mapa</a>
      <a href="#catalogo">Portafolio</a>
      <a href="#proceso">Estrategia</a>
      <a class="nav-cta" href="#contacto">WhatsApp</a>
    </nav>
  </header>

  <main>
    <section class="map-hero" id="mapa">
      <div class="map-hero-copy">
        <p class="eyebrow">Inversion con ubicacion real</p>
        <h1>Impulsamos tu negocio, aseguramos tu patrimonio y construimos futuro.</h1>
        <p class="lead dark-lead">Consultoria integral en inversion inmobiliaria: estrategia en zonas de alta plusvalia, preventas, ventas, residencias vacacionales, propiedades de renta o retiro, afores, seguro e Infonavit.</p>

        <div class="hero-actions">
          <a class="button primary" href="#catalogo">Explorar oportunidades</a>
          <a class="button soft" href="https://wa.me/525543693345?text=Vengo%20de%20la%20web%20en%20mapa%2C%20busco%20mas%20informacion." target="_blank" rel="noreferrer">Hablar con Isabel</a>
        </div>

        <div class="hero-panel hero-panel-inline">
          <div class="hero-metric solid">
            <strong id="heroTotal">0</strong>
            <span>oportunidades publicadas</span>
          </div>
          <div class="hero-metric solid">
            <strong id="heroFeatured">0</strong>
            <span>rutas destacadas</span>
          </div>
          <div class="hero-metric solid">
            <strong id="heroRange">-</strong>
            <span>tickets visibles</span>
          </div>
        </div>
      </div>

      <div class="map-hero-stage">
        <figure class="brand-visual">
          <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=80" alt="Residencia moderna para inversion inmobiliaria patrimonial">
          <figcaption>
            <span>Patrimonio inmobiliario</span>
            <strong>Compra con vision, renta con estrategia y protege tu futuro.</strong>
          </figcaption>
        </figure>
        <div class="map-hero-card">
          <div class="map-stage-head">
            <div>
              <p class="eyebrow dark">Mapa de alta plusvalia</p>
              <h2>Estrategia visual para decidir mejor</h2>
            </div>
            <p id="resultsSummary" class="map-stage-summary">Cargando propiedades...</p>
          </div>
          <div id="publicMap" class="map map-priority" role="img" aria-label="Mapa principal de inversion inmobiliaria"></div>
        </div>
      </div>
    </section>

    <section class="trust-strip" id="vision" aria-label="Diferenciales Invermiraminvesment">
      <article>
        <span class="feature-icon location-icon" aria-hidden="true"></span>
        <strong>Zonas de alta plusvalia</strong>
        <span>Detectamos ubicaciones con mejor proyeccion patrimonial.</span>
      </article>
      <article>
        <span class="feature-icon shield-icon" aria-hidden="true"></span>
        <strong>Proteccion financiera</strong>
        <span>Integramos compra, renta, retiro, Afore, seguro e Infonavit.</span>
      </article>
      <article>
        <span class="feature-icon chat-icon" aria-hidden="true"></span>
        <strong>Contacto directo</strong>
        <span>La salida comercial se concentra en WhatsApp con Isabel Maldonado.</span>
      </article>
    </section>

    <section class="section" id="catalogo">
      <div class="section-heading">
        <div>
          <p class="eyebrow dark">Portafolio de inversion</p>
          <h2>Preventas, ventas, residencias vacacionales y activos de renta en una sola lectura.</h2>
        </div>
      </div>

      <form id="filterForm" class="filter-panel">
        <label>Buscar
          <input name="q" placeholder="Ej. preventa, Montebello, retiro, vacacional">
        </label>
        <label>Ciudad
          <select name="city" id="cityFilter">
            <option value="">Todas</option>
          </select>
        </label>
        <label>Desde
          <input name="min_price" type="number" min="0" step="50000" placeholder="1200000">
        </label>
        <label>Hasta
          <input name="max_price" type="number" min="0" step="50000" placeholder="4000000">
        </label>
        <label>Recamaras
          <select name="bedrooms">
            <option value="">Cualquiera</option>
            <option value="1">1+</option>
            <option value="2">2+</option>
            <option value="3">3+</option>
          </select>
        </label>
        <label class="checkline filter-check">
          <input name="featured" type="checkbox" value="1">
          Solo premium
        </label>
        <div class="filter-actions">
          <button class="button primary" type="submit">Aplicar filtros</button>
          <button class="button soft" id="clearFiltersButton" type="button">Limpiar</button>
        </div>
      </form>

      <div id="apartmentsGrid" class="listing-grid" aria-live="polite"></div>
    </section>

    <section class="section process-section" id="proceso">
      <div class="section-heading">
        <div>
          <p class="eyebrow dark">Consultoria integral</p>
          <h2>Estrategias que te protegen, financian y construyen futuro.</h2>
        </div>
      </div>
      <div class="process-grid">
        <article><span class="step-icon map-icon" aria-hidden="true"></span><strong>1. Lectura territorial</strong><p>Mapeamos la zona correcta antes de hablar de compra.</p></article>
        <article><span class="step-icon chart-icon" aria-hidden="true"></span><strong>2. Perfil financiero</strong><p>Analizamos retiro, renta, plusvalia y capacidad de financiamiento.</p></article>
        <article><span class="step-icon home-icon" aria-hidden="true"></span><strong>3. Ruta patrimonial</strong><p>Conectamos preventa, venta o activo vacacional segun objetivo.</p></article>
        <article><span class="step-icon check-icon" aria-hidden="true"></span><strong>4. Cierre guiado</strong><p>Isabel Maldonado toma el contacto y aterriza la siguiente accion.</p></article>
      </div>
    </section>

    <section class="closing whatsapp-cta" id="contacto">
      <div>
        <p class="eyebrow dark">WhatsApp directo</p>
        <h2>Habla con Isabel Maldonado y recibe mas informacion desde el mapa.</h2>
        <p class="closing-copy">Canal unico de contacto: sin formularios, sin pasos extra, con mensaje listo para salir desde la web.</p>
      </div>
      <div class="whatsapp-panel">
        <div class="whatsapp-chip">+52 55 4369 3345</div>
        <h3>Mensaje sugerido</h3>
        <p class="whatsapp-script">Vengo de la web en mapa, busco mas informacion.</p>
        <a class="button dark full" id="whatsappLink" href="https://wa.me/525543693345?text=Vengo%20de%20la%20web%20en%20mapa%2C%20busco%20mas%20informacion." target="_blank" rel="noreferrer">Escribir a WhatsApp</a>
      </div>
    </section>
  </main>

  <dialog id="propertyDialog" class="admin-dialog property-dialog" aria-labelledby="propertyDialogTitle">
    <button class="dialog-close" id="closePropertyDialog" type="button" aria-label="Cerrar">X</button>
    <div id="propertyDialogBody"></div>
  </dialog>

  <dialog id="imageDialog" class="admin-dialog image-dialog" aria-labelledby="imageDialogTitle">
    <button class="dialog-close" id="closeImageDialog" type="button" aria-label="Cerrar">X</button>
    <div class="image-dialog-body">
      <img id="imageDialogImg" alt="">
      <h2 id="imageDialogTitle"></h2>
    </div>
  </dialog>

  <dialog id="adminDialog" class="admin-dialog" aria-labelledby="adminDialogTitle">
    <button class="dialog-close" id="closeAdminDialog" type="button" aria-label="Cerrar">X</button>
    <div class="dialog-grid">
      <div>
        <p class="eyebrow dark">Acceso interno</p>
        <h2 id="adminDialogTitle">Panel de administracion</h2>
        <p class="dialog-help">Acceso privado con una sola contrasena maestra y bloqueo automatico por intentos fallidos.</p>
      </div>
      <form id="loginForm" class="auth-form">
        <label>
          Contrasena
          <input name="password" type="password" autocomplete="current-password" required>
        </label>
        <button class="button primary full" type="submit">Ingresar</button>
        <p class="form-message" id="loginMessage"></p>
      </form>
    </div>
  </dialog>

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="assets/public.js"></script>
</body>
</html>
