const adminState = {
  map: null,
  pickMarker: null,
  markers: [],
  apartments: [],
  leads: [],
  previewUrls: [],
};

const adminMoney = new Intl.NumberFormat('es-MX', {
  style: 'currency',
  currency: 'MXN',
  maximumFractionDigits: 0,
});

document.addEventListener('DOMContentLoaded', async () => {
  const allowed = await checkSession();
  if (!allowed) {
    wireAdminLoginForm();
    return;
  }

  document.getElementById('loginWall').hidden = true;
  document.getElementById('adminApp').hidden = false;

  bootAdminMap();
  wireAdminForm();
  await Promise.all([loadAdminApartments(), loadLeads()]);
});

async function checkSession() {
  try {
    const res = await fetch('../api/me.php');
    const data = await res.json();
    return Boolean(data.ok && data.logged);
  } catch {
    return false;
  }
}

function bootAdminMap() {
  adminState.map = L.map('adminMap').setView([20.96737, -89.59259], 12);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap',
  }).addTo(adminState.map);

  adminState.map.on('click', (event) => {
    setPickedLocation(event.latlng.lat, event.latlng.lng);
  });

  setTimeout(() => adminState.map.invalidateSize(), 150);
}

function wireAdminForm() {
  const form = document.getElementById('apartmentForm');
  const reset = document.getElementById('resetFormButton');
  const logout = document.getElementById('logoutButton');
  const imageInput = document.getElementById('apartmentImages');

  form.addEventListener('submit', saveApartment);
  reset.addEventListener('click', clearForm);
  if (imageInput) {
    imageInput.addEventListener('change', () => {
      renderImagePreview(Array.from(imageInput.files || []));
    });
  }
  logout.addEventListener('click', async () => {
    logout.disabled = true;
    setAdminMessage('Cerrando sesion...');

    try {
      const res = await fetch('../api/logout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        cache: 'no-store',
      });
      const data = await res.json();
      if (!data.ok) {
        throw new Error(data.error || 'No se pudo cerrar la sesion.');
      }
      window.location.replace('./?t=' + Date.now());
    } catch (error) {
      logout.disabled = false;
      setAdminMessage(error.message || 'No se pudo cerrar la sesion.');
    }
  });
}

function wireAdminLoginForm() {
  const form = document.getElementById('adminLoginForm');
  if (!form) return;

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const submit = form.querySelector('button[type="submit"]');
    const payload = {
      password: String(new FormData(form).get('password') || ''),
    };

    setAdminLoginMessage('Verificando...');
    if (submit) submit.disabled = true;

    try {
      const res = await fetch('../api/login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
        cache: 'no-store',
      });
      const data = await res.json();
      if (!data.ok) {
        throw new Error(data.error || 'No se pudo ingresar.');
      }
      window.location.replace('./?t=' + Date.now());
    } catch (error) {
      if (submit) submit.disabled = false;
      setAdminLoginMessage(error.message || 'No se pudo ingresar.');
    }
  });
}

async function loadAdminApartments() {
  const list = document.getElementById('adminList');
  list.innerHTML = '<p>Cargando propiedades...</p>';

  try {
    const res = await fetch('../api/admin_apartments.php');
    const data = await res.json();
    if (!data.ok) throw new Error(data.error || 'No se pudo cargar.');

    adminState.apartments = data.apartments || [];
    renderAdminMarkers();
    renderAdminList();
    renderKpis();
  } catch (error) {
    list.innerHTML = `<p>${escapeHtml(error.message)}</p>`;
  }
}

async function loadLeads() {
  const list = document.getElementById('leadsList');
  list.innerHTML = '<p>Cargando leads...</p>';

  try {
    const res = await fetch('../api/admin_leads.php');
    const data = await res.json();
    if (!data.ok) throw new Error(data.error || 'No se pudieron cargar.');

    adminState.leads = data.leads || [];
    renderLeads();
    renderKpis();
  } catch (error) {
    list.innerHTML = `<p>${escapeHtml(error.message)}</p>`;
  }
}

function renderAdminMarkers() {
  adminState.markers.forEach((marker) => marker.remove());
  adminState.markers = [];

  const bounds = [];
  adminState.apartments.forEach((apt) => {
    const lat = Number(apt.lat);
    const lng = Number(apt.lng);
    if (!lat || !lng) return;

    const marker = L.marker([lat, lng]).addTo(adminState.map);
    marker.bindPopup(`
      <div class="popup-title">${escapeHtml(apt.title)}</div>
      <div class="popup-price">${adminMoney.format(Number(apt.price || 0))}</div>
      <button class="mini-button" type="button" onclick="editApartment(${Number(apt.id)})">Editar</button>
    `);
    adminState.markers.push(marker);
    bounds.push([lat, lng]);
  });

  if (bounds.length) {
    adminState.map.fitBounds(bounds, { padding: [34, 34], maxZoom: 14 });
  }
}

function renderAdminList() {
  const list = document.getElementById('adminList');

  if (!adminState.apartments.length) {
    list.innerHTML = '<p>No hay propiedades guardadas.</p>';
    return;
  }

  list.innerHTML = adminState.apartments.map((apt) => `
    <article class="admin-row">
      <div>
        <div class="admin-row-title">${escapeHtml(apt.title)}</div>
        <div class="admin-row-meta">
          ${escapeHtml(apt.property_type)} · ${adminMoney.format(Number(apt.price || 0))} ·
          ${escapeHtml(apt.neighborhood || apt.city)} · ${Number(apt.published) === 1 ? 'Publicada' : 'Oculta'}
        </div>
      </div>
      <div class="row-actions">
        <button class="mini-button" type="button" onclick="editApartment(${Number(apt.id)})">Editar</button>
        <button class="mini-button danger" type="button" onclick="deleteApartment(${Number(apt.id)})">Borrar</button>
      </div>
    </article>
  `).join('');
}

function renderLeads() {
  const list = document.getElementById('leadsList');

  if (!adminState.leads.length) {
    list.innerHTML = '<p>Aun no hay leads registrados.</p>';
    return;
  }

  list.innerHTML = adminState.leads.map((lead) => `
    <article class="admin-row lead-row">
      <div>
        <div class="admin-row-title">${escapeHtml(lead.full_name)}</div>
        <div class="admin-row-meta">
          ${escapeHtml(lead.phone)} · ${escapeHtml(lead.email || 'sin email')} ·
          ${escapeHtml(lead.apartment_title || 'asesoria general')}
        </div>
        <div class="lead-note">${escapeHtml(lead.message || 'Sin mensaje adicional.')}</div>
      </div>
      <div class="row-actions lead-actions">
        <select onchange="updateLeadStatus(${Number(lead.id)}, this.value)">
          ${leadStatusOptions(lead.status)}
        </select>
      </div>
    </article>
  `).join('');
}

function leadStatusOptions(current) {
  return ['nuevo', 'contactado', 'calificado', 'visita', 'cerrado', 'perdido']
    .map((status) => `<option value="${status}" ${status === current ? 'selected' : ''}>${status}</option>`)
    .join('');
}

function renderKpis() {
  const published = adminState.apartments.filter((item) => Number(item.published) === 1).length;
  const featured = adminState.apartments.filter((item) => Number(item.featured) === 1).length;
  const leads = adminState.leads.filter((item) => item.status === 'nuevo').length;
  const visits = adminState.leads.filter((item) => item.status === 'visita').length;

  document.getElementById('kpiPublished').textContent = String(published);
  document.getElementById('kpiFeatured').textContent = String(featured);
  document.getElementById('kpiLeads').textContent = String(leads);
  document.getElementById('kpiVisits').textContent = String(visits);
}

async function saveApartment(event) {
  event.preventDefault();
  const form = event.currentTarget;
  const payload = new FormData(form);
  const editing = Boolean(String(payload.get('id') || '').trim());
  setAdminMessage(editing ? 'Actualizando...' : 'Guardando...');

  try {
    const res = await fetch('../api/admin_apartments.php', {
      method: 'POST',
      body: payload,
      cache: 'no-store',
    });
    const data = await res.json();
    if (!data.ok) throw new Error(data.error || 'No se pudo guardar.');

    clearForm();
    await loadAdminApartments();
    setAdminMessage(editing ? 'Propiedad actualizada.' : 'Propiedad guardada.');
  } catch (error) {
    setAdminMessage(error.message);
  }
}

function editApartment(id) {
  const apt = adminState.apartments.find((item) => Number(item.id) === Number(id));
  if (!apt) return;

  const form = document.getElementById('apartmentForm');
  [
    'id', 'title', 'property_type', 'operation_type', 'price', 'currency', 'address',
    'city', 'neighborhood', 'bedrooms', 'bathrooms', 'parking_spots', 'area_m2',
    'maintenance_fee', 'lat', 'lng', 'status', 'virtual_tour_url',
    'description', 'delivery_date',
  ].forEach((field) => setField(form, field, apt[field]));

  form.elements.featured.checked = Number(apt.featured) === 1;
  form.elements.is_pre_sale.checked = Number(apt.is_pre_sale) === 1;
  form.elements.published.checked = Number(apt.published) === 1;

  const imageInput = document.getElementById('apartmentImages');
  if (imageInput) {
    imageInput.value = '';
  }
  renderImagePreview(apartmentImagesForAdmin(apt));

  setPickedLocation(Number(apt.lat), Number(apt.lng), false);
  adminState.map.setView([Number(apt.lat), Number(apt.lng)], 16);
  setAdminMessage('Editando registro existente.');
  form.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

async function deleteApartment(id) {
  const apt = adminState.apartments.find((item) => Number(item.id) === Number(id));
  const title = apt ? apt.title : 'esta propiedad';

  if (!confirm(`Borrar "${title}"?`)) return;

  setAdminMessage('Borrando...');
  try {
    const res = await fetch(`../api/admin_apartments.php?id=${encodeURIComponent(id)}`, {
      method: 'DELETE',
    });
    const data = await res.json();
    if (!data.ok) throw new Error(data.error || 'No se pudo borrar.');

    clearForm();
    await loadAdminApartments();
    setAdminMessage('Propiedad borrada.');
  } catch (error) {
    setAdminMessage(error.message);
  }
}

async function updateLeadStatus(id, status) {
  try {
    const res = await fetch('../api/admin_leads.php', {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id, status }),
    });
    const data = await res.json();
    if (!data.ok) throw new Error(data.error || 'No se pudo actualizar el lead.');
    await loadLeads();
  } catch (error) {
    setAdminMessage(error.message);
  }
}

function setPickedLocation(lat, lng, updateMap = true) {
  const form = document.getElementById('apartmentForm');
  setField(form, 'lat', Number(lat).toFixed(7));
  setField(form, 'lng', Number(lng).toFixed(7));

  if (adminState.pickMarker) {
    adminState.pickMarker.setLatLng([lat, lng]);
  } else {
    adminState.pickMarker = L.marker([lat, lng], { draggable: true }).addTo(adminState.map);
    adminState.pickMarker.on('dragend', () => {
      const next = adminState.pickMarker.getLatLng();
      setPickedLocation(next.lat, next.lng, false);
    });
  }

  if (updateMap) {
    adminState.map.panTo([lat, lng]);
  }
}

function clearForm() {
  const form = document.getElementById('apartmentForm');
  form.reset();
  setField(form, 'id', '');
  setField(form, 'currency', 'MXN');
  setField(form, 'city', 'Merida, Yucatan');
  setField(form, 'property_type', 'departamento');
  setField(form, 'operation_type', 'venta');
  setField(form, 'bedrooms', '2');
  setField(form, 'bathrooms', '1');
  setField(form, 'parking_spots', '1');
  setField(form, 'area_m2', '0');
  setField(form, 'maintenance_fee', '0');
  form.elements.published.checked = true;
  const imageInput = document.getElementById('apartmentImages');
  if (imageInput) {
    imageInput.value = '';
  }
  renderImagePreview([]);

  if (adminState.pickMarker) {
    adminState.pickMarker.remove();
    adminState.pickMarker = null;
  }
  setAdminMessage('');
}

function setField(form, name, value) {
  if (form.elements[name]) {
    form.elements[name].value = value ?? '';
  }
}

function setAdminMessage(message) {
  document.getElementById('adminMessage').textContent = message || '';
}

function setAdminLoginMessage(message) {
  const target = document.getElementById('adminLoginMessage');
  if (target) {
    target.textContent = message || '';
  }
}

function apartmentImagesForAdmin(apartment) {
  const images = Array.isArray(apartment.images) ? apartment.images : [];
  const normalized = images.map((item) => String(item || '').trim()).filter(Boolean);
  if (normalized.length) {
    return normalized;
  }

  const fallback = String(apartment.image_url || '').trim();
  return fallback ? [fallback] : [];
}

function renderImagePreview(items) {
  const target = document.getElementById('imagePreview');
  if (!target) return;

  adminState.previewUrls.forEach((url) => URL.revokeObjectURL(url));
  adminState.previewUrls = [];

  const sources = Array.isArray(items) ? items : [];
  if (!sources.length) {
    target.innerHTML = '<p class="field-hint">Aun no hay imagenes seleccionadas.</p>';
    return;
  }

  target.innerHTML = sources.map((source, index) => {
    const isFile = source instanceof File;
    const src = isFile ? URL.createObjectURL(source) : String(source || '');
    if (isFile) {
      adminState.previewUrls.push(src);
    }
    const label = isFile ? source.name : `Imagen ${index + 1}`;

    return `
      <div class="image-preview-item">
        <img src="${escapeAttr(src)}" alt="${escapeAttr(label)}" loading="lazy">
        <span>${escapeHtml(label)}</span>
      </div>
    `;
  }).join('');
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
