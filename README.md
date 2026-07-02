# Depas Yucatan

Sitio inmobiliario PHP con catalogo publico, mapa, captacion de prospectos y panel administrativo para inventario y seguimiento comercial.

## Mejoras incorporadas

- Catalogo publico con filtros por busqueda, ciudad, precio, recamaras y destacadas.
- Fichas detalladas de propiedad con zona, estacionamiento, mantenimiento, entrega y tour virtual.
- Formulario de leads conectado a base de datos.
- Panel admin con KPIs, propiedades publicadas/destacadas y bandeja de leads.
- Propiedades con control de publicacion, preventa, tipo de unidad y datos comerciales ampliados.
- Endpoints preparados para operacion real, no solo para mostrar tarjetas.

## Estructura

- `index.php`: landing y catalogo publico.
- `admin/`: panel interno.
- `api/apartments.php`: inventario publico con filtros.
- `api/admin_apartments.php`: CRUD administrativo de propiedades.
- `api/contact.php`: alta de leads desde web.
- `api/admin_leads.php`: lectura y cambio de estatus comercial.
- `schema.sql`: esquema base con `admins`, `apartments` y `leads`.

## Instalacion

1. Copia la carpeta al servidor o a `C:\xampp\htdocs\depas`.
2. Importa `schema.sql` en MySQL/MariaDB.
3. Copia `config.example.php` como `config.php`.
4. Ajusta credenciales y la clave administrativa en `config.php`.
5. Abre `/depas/` en el navegador.

## Primer acceso admin

1. Entra a la portada.
2. Haz 12 clics seguidos en una zona vacia.
3. Si no existe admin, crea el primero.
4. Despues entra al panel y carga propiedades o revisa leads.

## Importante

Si ya tenias una base previa del proyecto, necesitas aplicar el nuevo `schema.sql` o replicar sus cambios en la base actual para que existan los campos nuevos y la tabla `leads`.

## GitHub

- El repositorio incluye `config.example.php` como plantilla segura.
- No subas `config.php`, `vps.txt`, cookies temporales ni archivos reales de `uploads/`.
