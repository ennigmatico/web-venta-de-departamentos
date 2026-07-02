const state = {
  apartments: [],
  map: null,
  markers: [],
  markerById: new Map(),
  clickCount: 0,
  clickTimer: null,
  summary: null,
};

const money = new Intl.NumberFormat('es-MX', {
  style: 'currency',
  currency: 'MXN',
  maximumFractionDigits: 0,
});

const defaultImage = 'https://images.unsplash.com/photo-1600607687644-c7171b42498b?auto=format&fit=crop&w=1200&q=80';
const whatsappBase = 'https://wa.me/525543693345';

document.addEventListener('DOMContentLoaded', () => {
  bootPublicMap();
  wireHiddenAdminAccess();
  wireAdminDialog();
  wireFilters();
  wirePropertyDialog();
  wireImageDialog();
  loadApartments();
});

function bootPublicMap() {
  state.map = L.map('publicMap', {
    scrollWheelZoom: true,
  }).setView([20.96737, -89.59259], 12);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap',
  }).addTo(state.map);
}

async function loadApartments() {
  const grid = document.getElementById('apartmentsGrid');
  grid.innerHTML = '<p>Cargando propiedades...</p>';

  try {
    const params = new URLSearchParams(serializedFilters());
    const res = await fetch(`api/apartments.php?${params.toString()}`);
    const data = await res.json();
    if (!data.ok) {
      throw new Error(data.error || 'No se pudo cargar el inventario.');
    }

    state.apartments = data.apartments || [];
    state.summary = data.summary || null;
    renderSummary();
    renderApartments();
    renderMarkers();
    populateFilters();
  } catch (error) {
    grid.innerHTML = `<p>No se pudieron cargar las propiedades: ${escapeHtml(error.message)}</p>`;
  }
}

function wireFilters() {
  const form = document.getElementById('filterForm');
  const clearButton = document.getElementById('clearFiltersButton');

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    loadApartments();
  });

  clearButton.addEventListener('click', () => {
    form.reset();
    loadApartments();
  });
}

function serializedFilters() {
  const form = document.getElementById('filterForm');
  const formData = new FormData(form);
  const payload = {};

  formData.forEach((value, key) => {
    if (value !== '') {
      payload[key] = value;
    }
  });

  if (!form.elements.featured.checked) {
    delete payload.featured;
  }

  return payload;
}

function populateFilters() {
  if (!state.summary) return;

  const select = document.getElementById('cityFilter');
  const current = select.value;
  const options = ['<option value="">Todas</option>']
    .concat((state.summary.cities || []).map((city) => `<option value="${escapeAttr(city)}">${escapeHtml(city)}</option>`))
    .join('');

  select.innerHTML = options;
  select.value = current;
}

function renderSummary() {
  const total = Number(state.summary?.total || 0);
  const featured = Number(state.summary?.featured_count || 0);
  const minPrice = Number(state.summary?.min_price || 0);
  const maxPrice = Number(state.summary?.max_price || 0);

  document.getElementById('heroTotal').textContent = String(total);
  document.getElementById('heroFeatured').textContent = String(featured);
  document.getElementById('heroRange').textContent = total ? `${money.format(minPrice)} - ${money.format(maxPrice)}` : '-';
  document.getElementById('resultsSummary').textContent = total
    ? `${state.apartments.length} oportunidad(es) visibles en el mapa con los filtros actuales.`
    : 'Todavia no hay oportunidades publicadas.';
}

function renderApartments() {
  const grid = document.getElementById('apartmentsGrid');

  if (!state.apartments.length) {
    grid.innerHTML = '<p>No hay propiedades para esos filtros. Ajusta ticket, ciudad o recamaras.</p>';
    return;
  }

  grid.innerHTML = state.apartments.map((apt) => {
    const price = money.format(Number(apt.price || 0));
    const images = apartmentImages(apt);
    const delivery = apt.delivery_date ? `Entrega ${escapeHtml(apt.delivery_date)}` : '';
    const operation = Number(apt.is_pre_sale) === 1 || apt.operation_type === 'preventa'
      ? 'Preventa con lectura de plusvalia y salida patrimonial.'
      : 'Activo listo para compra, renta o resguardo patrimonial.';
    const excerpt = buildExcerpt(apt.description || '');
    const profile = buildPropertyProfile(apt);

    return `
      <article class="property">
        ${renderPropertyGallery(apt, images)}
        <div class="property-body">
          <div class="property-topline">
            <span class="status ${escapeAttr(apt.status)}">${escapeHtml(apt.status)}</span>
            ${Number(apt.featured) === 1 ? '<span class="pill">Alta plusvalia</span>' : ''}
          </div>
          <h3>${escapeHtml(apt.title)}</h3>
          <div class="price">${price} ${escapeHtml(apt.currency || 'MXN')}</div>
          <div class="property-meta">
            <span>${Number(apt.bedrooms || 0)} rec.</span>
            <span>${Number(apt.bathrooms || 0)} banos</span>
            <span>${Number(apt.parking_spots || 0)} estac.</span>
            <span>${Number(apt.area_m2 || 0)} m2</span>
          </div>
          <p class="property-zone">${escapeHtml(apt.neighborhood || apt.city || '')}</p>
          <p class="property-location">${escapeHtml(apt.address)}, ${escapeHtml(apt.city)}</p>
          <p class="property-context">${escapeHtml(operation)}</p>
          <p class="property-copy">${escapeHtml(excerpt)}</p>
          <p class="property-profile">${escapeHtml(profile)}</p>
          ${delivery ? `<p class="property-note">${delivery}</p>` : ''}
          <div class="property-actions">
            <button class="button ghost-map" type="button" onclick="focusApartmentOnMap(${Number(apt.id)})">Ver en mapa</button>
            <button class="button soft" type="button" onclick="openPropertyDialog(${Number(apt.id)})">Ver estrategia</button>
            <a class="button primary" href="${escapeAttr(propertyWhatsappUrl(apt))}" target="_blank" rel="noreferrer">WhatsApp</a>
          </div>
        </div>
      </article>
    `;
  }).join('');
}

function renderMarkers() {
  state.markers.forEach((marker) => marker.remove());
  state.markers = [];
  state.markerById.clear();

  const bounds = [];
  state.apartments.forEach((apt) => {
    const lat = Number(apt.lat);
    const lng = Number(apt.lng);
    if (!lat || !lng) return;

    const marker = L.marker([lat, lng]).addTo(state.map);
    marker.bindPopup(`
      <div class="popup-title">${escapeHtml(apt.title)}</div>
      <div class="popup-price">${money.format(Number(apt.price || 0))}</div>
      <div>${escapeHtml(apt.neighborhood || apt.city || '')}</div>
      <div class="popup-actions">
        <button class="mini-button" type="button" onclick="openPropertyDialog(${Number(apt.id)})">Abrir ficha</button>
        <a class="mini-button" href="${escapeAttr(googleMapsUrl(apt))}" target="_blank" rel="noreferrer">Abrir en Google</a>
        <a class="mini-button" href="${escapeAttr(propertyWhatsappUrl(apt))}" target="_blank" rel="noreferrer">WhatsApp</a>
      </div>
    `);

    state.markers.push(marker);
    state.markerById.set(Number(apt.id), marker);
    bounds.push([lat, lng]);
  });

  if (bounds.length) {
    state.map.fitBounds(bounds, { padding: [36, 36], maxZoom: 14 });
  }
}

function focusApartmentOnMap(id) {
  const apt = state.apartments.find((item) => Number(item.id) === Number(id));
  const marker = state.markerById.get(Number(id));
  if (!apt || !marker) return;

  state.map.setView([Number(apt.lat), Number(apt.lng)], 16, { animate: true });
  marker.openPopup();
  scrollToMapSection();
}

function scrollToMapSection() {
  const section = document.getElementById('mapa');
  const header = document.querySelector('.topbar');
  const headerHeight = header ? header.offsetHeight : 0;
  const top = window.scrollY + section.getBoundingClientRect().top - headerHeight - 16;

  window.scrollTo({
    top: Math.max(0, top),
    behavior: 'smooth',
  });
}

function wirePropertyDialog() {
  document.getElementById('closePropertyDialog').addEventListener('click', () => {
    document.getElementById('propertyDialog').close();
  });
}

function wireImageDialog() {
  const dialog = document.getElementById('imageDialog');
  const close = document.getElementById('closeImageDialog');

  close.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
      dialog.close();
    }
  });
}

function openPropertyDialog(id) {
  const apt = state.apartments.find((item) => Number(item.id) === Number(id));
  if (!apt) return;

  focusApartmentOnMap(id);

  const images = apartmentImages(apt);
  const delivery = apt.delivery_date ? `<p><strong>Entrega:</strong> ${escapeHtml(apt.delivery_date)}</p>` : '';
  const tour = apt.virtual_tour_url ? `<a class="button soft" href="${escapeAttr(apt.virtual_tour_url)}" target="_blank" rel="noreferrer">Abrir tour virtual</a>` : '';
  const maps = `<a class="button ghost-map" href="${escapeAttr(googleMapsUrl(apt))}" target="_blank" rel="noreferrer">Abrir en Google Maps</a>`;
  const whatsapp = `<a class="button dark" href="${escapeAttr(propertyWhatsappUrl(apt))}" target="_blank" rel="noreferrer">WhatsApp con Isabel</a>`;

  document.getElementById('propertyDialogBody').innerHTML = `
    <div class="property-dialog-grid">
      <div class="property-dialog-gallery">
        ${renderDialogGallery(images, apt.title)}
      </div>
      <div class="property-dialog-copy">
        <p class="eyebrow dark">${escapeHtml(apt.property_type)} - ${escapeHtml(apt.operation_type)}</p>
        <h2 id="propertyDialogTitle">${escapeHtml(apt.title)}</h2>
        <div class="price">${money.format(Number(apt.price || 0))} ${escapeHtml(apt.currency || 'MXN')}</div>
        <div class="property-meta">
          <span>${Number(apt.bedrooms || 0)} recamaras</span>
          <span>${Number(apt.bathrooms || 0)} banos</span>
          <span>${Number(apt.parking_spots || 0)} estacionamientos</span>
          <span>${Number(apt.area_m2 || 0)} m2</span>
        </div>
        <p><strong>Zona:</strong> ${escapeHtml(apt.neighborhood || apt.city || '')}</p>
        <p><strong>Direccion:</strong> ${escapeHtml(apt.address)}</p>
        <p><strong>Mantenimiento:</strong> ${money.format(Number(apt.maintenance_fee || 0))}</p>
        ${delivery}
        <p>${escapeHtml(apt.description || 'Sin descripcion comercial cargada todavia.')}</p>
        <div class="property-actions">
          ${whatsapp}
          ${maps}
          ${tour}
        </div>
      </div>
    </div>
  `;

  document.getElementById('propertyDialog').showModal();
}

function openImageDialog(imageUrl) {
  const dialog = document.getElementById('imageDialog');
  document.getElementById('imageDialogImg').src = imageUrl;
  document.getElementById('imageDialogImg').alt = 'Imagen de propiedad';
  document.getElementById('imageDialogTitle').textContent = 'Imagen de propiedad';
  dialog.showModal();
}

function wireHiddenAdminAccess() {
  document.addEventListener('click', (event) => {
    const interactive = event.target.closest('a, button, input, select, textarea, dialog, .leaflet-container');
    if (interactive) return;

    state.clickCount += 1;
    clearTimeout(state.clickTimer);
    state.clickTimer = setTimeout(() => {
      state.clickCount = 0;
    }, 3500);

    if (state.clickCount >= 12) {
      state.clickCount = 0;
      openAdminDialog();
    }
  });
}

function wireAdminDialog() {
  const dialog = document.getElementById('adminDialog');
  const close = document.getElementById('closeAdminDialog');
  const form = document.getElementById('loginForm');

  close.addEventListener('click', () => dialog.close());

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const payload = { password: String(new FormData(form).get('password') || '') };
    setMessage('Verificando...');

    try {
      const res = await fetch('api/login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (!data.ok) {
        throw new Error(data.error || 'No se pudo ingresar.');
      }
      window.location.assign(new URL('admin/', window.location.href).toString());
    } catch (error) {
      setMessage(error.message);
    }
  });
}

async function openAdminDialog() {
  const dialog = document.getElementById('adminDialog');

  try {
    const res = await fetch('api/me.php');
    const data = await res.json();

    if (data.logged) {
      window.location.assign(new URL('admin/', window.location.href).toString());
      return;
    }
    if (data.locked) {
      const minutes = Math.max(1, Math.ceil(Number(data.remaining_seconds || 0) / 60));
      setMessage(`Acceso bloqueado temporalmente. Intenta de nuevo en ${minutes} minuto(s).`);
    }
  } catch {
    setMessage('Revisa la conexion con la base de datos.');
  }

  dialog.showModal();
}

function setMessage(message) {
  document.getElementById('loginMessage').textContent = message || '';
}

function googleMapsUrl(apartment) {
  const lat = Number(apartment.lat || 0);
  const lng = Number(apartment.lng || 0);

  if (lat && lng) {
    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${lat},${lng}`)}`;
  }

  const query = [
    apartment.address || '',
    apartment.neighborhood || '',
    apartment.city || '',
  ].filter(Boolean).join(', ');

  return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(query)}`;
}

function propertyWhatsappUrl(apartment) {
  const message = `Vengo de la web en mapa, busco mas informacion. Me interesa: ${apartment.title || 'propiedad'} en ${apartment.neighborhood || apartment.city || 'la zona'}.`;
  return `${whatsappBase}?text=${encodeURIComponent(message)}`;
}

function buildExcerpt(value) {
  const clean = String(value || '').trim();
  if (clean === '') {
    return 'Propiedad integrada a una lectura patrimonial con zona, ticket y salida comercial definidos.';
  }

  return clean.length > 156 ? `${clean.slice(0, 153).trimEnd()}...` : clean;
}

function buildPropertyProfile(apartment) {
  const lines = [];
  const maintenance = Number(apartment.maintenance_fee || 0);
  const bedrooms = Number(apartment.bedrooms || 0);

  lines.push(Number(apartment.featured) === 1 ? 'Ruta premium visible en portafolio.' : 'Oportunidad activa dentro del inventario.');
  lines.push(maintenance > 0 ? `Mantenimiento estimado: ${money.format(maintenance)}.` : 'Sin cuota de mantenimiento visible.');
  lines.push(bedrooms >= 3 ? 'Perfil familiar o de ticket patrimonial alto.' : 'Perfil flexible para compra, renta o resguardo.');

  return lines.join(' ');
}

function apartmentImages(apartment) {
  const list = Array.isArray(apartment.images) ? apartment.images : [];
  const normalized = list.map((item) => String(item || '').trim()).filter(Boolean);

  if (normalized.length > 0) {
    return normalized;
  }

  const fallback = String(apartment.image_url || '').trim();
  if (fallback) {
    try {
      const parsed = JSON.parse(fallback);
      if (Array.isArray(parsed)) {
        return parsed.map((item) => String(item || '').trim()).filter(Boolean);
      }
    } catch {
      return [fallback];
    }
    return [fallback];
  }

  return [defaultImage];
}

function renderPropertyGallery(apartment, images) {
  const gridImages = images.slice(0, 4);
  const layoutClass = gridImages.length >= 4 ? 'four' : gridImages.length === 3 ? 'three' : gridImages.length === 2 ? 'two' : 'one';
  const extra = images.length > 4 ? `<span class="gallery-count">+${images.length - 4}</span>` : '';

  return `
    <button class="property-gallery ${layoutClass}" type="button" onclick="openPropertyDialog(${Number(apartment.id)})" aria-label="Ver fotos de ${escapeAttr(apartment.title)}">
      ${gridImages.map((image, index) => `
        <img class="gallery-shot shot-${index + 1}" src="${escapeAttr(image)}" alt="${escapeAttr(apartment.title)} ${index + 1}" loading="lazy">
      `).join('')}
      ${extra}
    </button>
  `;
}

function renderDialogGallery(images, title) {
  const normalized = images.length ? images : [defaultImage];

  return `
    <div class="property-dialog-gallery-grid">
      ${normalized.map((image, index) => `
        <button class="dialog-gallery-item dialog-gallery-item-${index + 1}" type="button" onclick="openImageDialog('${escapeAttr(image)}')">
          <img src="${escapeAttr(image)}" alt="${escapeAttr(title)} ${index + 1}" loading="lazy">
        </button>
      `).join('')}
    </div>
  `;
}

function escapeHtml(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

function escapeAttr(value) {
  return escapeHtml(value).replaceAll('`', '&#096;');
}
