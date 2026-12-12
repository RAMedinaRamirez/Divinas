<?php
/**
 * Sube las fotos y videos de las modelos (formulario "Trabaja con nosotras" y panel de administración).
 *
 *   POST files[]      -> guarda los archivos y devuelve {files: [{path, tipo}], errors: [...]}
 *   POST borrar=ruta  -> borra un archivo subido en esta misma sesión (aún no guardado en la modelo)
 *
 * Las rutas devueltas son relativas a /view.
 */
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json; charset=UTF-8');

function responder($data, $code = 200)
{
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit();
}

/** Convierte valores de php.ini como "64M" a bytes. */
function ini_bytes($valor)
{
  $valor = trim((string) $valor);
  $n = (int) $valor;
  switch (strtolower(substr($valor, -1))) {
    case 'g': $n *= 1024;
    // no break
    case 'm': $n *= 1024;
    // no break
    case 'k': $n *= 1024;
  }
  return $n;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  responder(['error' => t('Método no permitido')], 405);
}

// --- Borrar un archivo recién subido ----------------------------------------
if (isset($_POST['borrar'])) {
  $ruta = (string) $_POST['borrar'];
  if (!in_array($ruta, session_uploads(), true)) {
    responder(['error' => t('No puedes borrar este archivo')], 403);
  }
  delete_model_media($ruta);
  forget_upload($ruta);
  responder(['success' => 1]);
}

// Si el archivo supera post_max_size, PHP descarta todo el envío y $_FILES llega vacío
if (empty($_FILES['files']['name'])) {
  $largo = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
  if ($largo > 0 && $largo > ini_bytes(ini_get('post_max_size'))) {
    responder(['error' => t('El archivo es demasiado grande')], 413);
  }
  responder(['error' => t('No se recibió ningún archivo')], 400);
}

$files = $_FILES['files'];
$nombres = (array) $files['name'];
$total = min(count($nombres), MAX_FOTOS_MODELO + MAX_VIDEOS_MODELO);

// Evita que alguien llene el disco: máximo 40 archivos por hora por IP
// (los administradores, que editan desde el panel, no tienen este límite)
try {
  $esAdmin = is_admin();
  if (!$esAdmin && too_many_attempts('subida_fotos', 40, 3600)) {
    responder(['error' => t('Has subido demasiados archivos. Inténtalo más tarde.')], 429);
  }
} catch (Throwable $e) {
  logError('uploadimages: ' . $e->getMessage());
  responder(['error' => t('Error en el servidor')], 500);
}

$subdir = 'models/' . ($esAdmin ? 'panel_' : 'registro_') . date('Ym');
$guardadas = [];
$errores = [];
$finfo = new finfo(FILEINFO_MIME_TYPE);

for ($i = 0; $i < $total; $i++) {
  $file = [
    'name'     => is_array($files['name']) ? $files['name'][$i] : $files['name'],
    'tmp_name' => is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'],
    'error'    => is_array($files['error']) ? $files['error'][$i] : $files['error'],
    'size'     => is_array($files['size']) ? $files['size'][$i] : $files['size'],
  ];
  try {
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
      throw new RuntimeException(t('El archivo es demasiado grande'));
    }
    $mime = $file['error'] === UPLOAD_ERR_OK ? (string) $finfo->file($file['tmp_name']) : '';
    if (strpos($mime, 'video/') === 0) {
      $ruta = 'assets/videos/' . $subdir . '/' . save_uploaded_video($file, $subdir);
      $tipo = 'video';
    } else {
      // Se guarda en UPLOADS_DIR (fuera del sitio); la ruta pública sigue siendo assets/images/...
      $ruta = 'assets/images/' . $subdir . '/' . save_uploaded_image($file, $subdir, UPLOADS_DIR . '/images');
      $tipo = 'imagen';
    }
    $guardadas[] = ['path' => $ruta, 'tipo' => $tipo];
    remember_upload($ruta);
    if (!$esAdmin) {
      record_attempt('subida_fotos');
    }
  } catch (RuntimeException $e) {
    $errores[] = $file['name'] . ': ' . $e->getMessage();
  }
}

responder(['files' => $guardadas, 'errors' => $errores]);
