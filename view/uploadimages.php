<?php
/**
 * Sube las fotos del formulario "Trabaja con nosotros".
 * Devuelve un JSON con las rutas guardadas (relativas a /view).
 */
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json; charset=UTF-8');

function responder($data, $code = 200)
{
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['files']['name'])) {
  responder(['error' => t('No se recibió ningún archivo')], 400);
}

// Evita que alguien llene el disco: máximo 10 envíos de fotos por hora por IP
// (los administradores, que editan fotos desde el panel, no tienen este límite)
try {
  $esAdmin = is_admin();
  if (!$esAdmin) {
    if (too_many_attempts('subida_fotos', 10, 3600)) {
      responder(['error' => t('Has subido demasiadas fotos. Inténtalo más tarde.')], 429);
    }
    record_attempt('subida_fotos');
  }
} catch (Throwable $e) {
  logError('uploadimages: ' . $e->getMessage());
  responder(['error' => t('Error en el servidor')], 500);
}

$files = $_FILES['files'];
$total = min(count($files['name']), 10); // máximo 10 fotos por perfil
$subdir = 'models/' . ($esAdmin ? 'panel_' : 'registro_') . date('Ym');
$guardadas = [];
$errores = [];

for ($i = 0; $i < $total; $i++) {
  $file = [
    'name'     => $files['name'][$i],
    'tmp_name' => $files['tmp_name'][$i],
    'error'    => $files['error'][$i],
    'size'     => $files['size'][$i],
  ];
  try {
    $guardadas[] = 'assets/images/' . $subdir . '/' . save_uploaded_image($file, $subdir);
  } catch (RuntimeException $e) {
    $errores[] = $file['name'] . ': ' . $e->getMessage();
  }
}

responder(['files' => $guardadas, 'errors' => $errores]);
