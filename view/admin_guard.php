<?php
/**
 * Incluir al inicio de cada página de administración, antes de cualquier salida.
 * Si quien entra no es administrador, lo envía a la página de acceso denegado.
 */
require_once __DIR__ . '/../config/app.php';

if (!is_admin()) {
  header('Location: denegado.php');
  exit();
}

// Las páginas de administración no deben quedar en caché ni indexarse
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
