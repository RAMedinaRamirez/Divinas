<?php
/**
 * Base común de todos los endpoints de la API.
 * Siempre responde JSON, nunca HTML (evita el error "Unexpected token '<'").
 */
require_once __DIR__ . '/../config/app.php';

ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

set_exception_handler(function ($e) {
  logError(get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
  json_out(['success' => 0, 'error' => t('Error en el servidor')], 500);
});

function json_out($data, $code = 200)
{
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit();
}

function require_admin_api()
{
  if (!is_admin()) {
    json_out(['success' => 0, 'error' => t('No autorizado')], 403);
  }
}

/** Las operaciones que modifican datos solo se aceptan por POST y con el token CSRF de la sesión. */
function require_post()
{
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => 0, 'error' => t('Método no permitido')], 405);
  }
  if (!csrf_valid()) {
    json_out(['success' => 0, 'error' => t('Tu sesión caducó. Recarga la página e inténtalo de nuevo.')], 403);
  }
}

/** Lee el cuerpo JSON de la petición como array. */
function json_input()
{
  $data = json_decode(file_get_contents('php://input'), true);
  return is_array($data) ? $data : [];
}

/** Toma un texto del array, recortado y con longitud máxima. */
function str_field(array $data, $key, $max = 255)
{
  $value = isset($data[$key]) && is_scalar($data[$key]) ? trim((string) $data[$key]) : '';
  return mb_substr($value, 0, $max);
}

/** Normaliza los campos Sí/No. */
function yes_no(array $data, $key)
{
  return (isset($data[$key]) && $data[$key] === 'Si') ? 'Si' : 'No';
}

$conexionBD = db();
