<?php
declare(strict_types=1);

/**
 * Configuracion de base de datos.
 * Copia este archivo como config.php y ajusta los valores reales.
 */
const DB_HOST = '127.0.0.1';
const DB_NAME = 'depas';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

/**
 * Cambia este nombre si quieres que la cookie de sesion sea unica para tu dominio.
 */
const APP_SESSION_NAME = 'depas_admin_session';

/**
 * Reemplaza este hash por el de tu clave de acceso administrativo.
 */
const ADMIN_ACCESS_PASSWORD_HASH = '$2y$10$hgmNZSaSqgjyc4oyTvls/uZkgR0erZbQ/Pjsr0K61d8FDdp5gyVAS';
const ADMIN_MAX_LOGIN_ATTEMPTS = 3;
const ADMIN_LOCK_MINUTES = 15;
