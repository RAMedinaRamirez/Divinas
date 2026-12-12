<?php
/**
 * Sirve las fotos y videos de las modelos guardados en UPLOADS_DIR (fuera de la carpeta del sitio).
 *
 * No se llama directamente: .htaccess envía aquí las peticiones a
 *   /view/assets/images/models/...  y  /view/assets/videos/models/...
 * cuando el archivo no existe dentro de view/. Así las rutas de la base de datos no cambian.
 *
 * Soporta peticiones por rangos (necesario para adelantar videos y para Safari/iPhone).
 */
define('SIN_SESION', true);
require_once __DIR__ . '/../config/app.php';

function no_encontrado()
{
  http_response_code(404);
  header('Content-Type: text/plain; charset=UTF-8');
  exit('404');
}

$f = (string) ($_GET['f'] ?? '');                       // images/models/x/y.jpg
$ruta = 'assets/' . $f;
$archivo = model_media_files($ruta)[0] ?? null;
if (!$archivo) {
  no_encontrado();
}

$tipos = [
  'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp',
  'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime',
];
$ext = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
if (!isset($tipos[$ext])) {
  no_encontrado();
}

// Las fotos se publican siempre con la marca de agua; el original nunca se entrega
if (model_media_type($ruta) === 'imagen') {
  try {
    $archivo = watermarked_image($ruta, $archivo);
    $ext = 'jpg';
  } catch (Throwable $e) {
    error_log('media.php marca de agua: ' . $e->getMessage() . ' (' . $ruta . ')');
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('500');
  }
}

$tam = filesize($archivo);
$modificado = filemtime($archivo);
$etag = '"' . dechex($tam) . '-' . dechex($modificado) . '"';

header('Content-Type: ' . $tipos[$ext]);
header('Accept-Ranges: bytes');
// Los nombres son aleatorios y no se reutilizan: se pueden guardar en caché mucho tiempo
header('Cache-Control: public, max-age=31536000, immutable');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $modificado) . ' GMT');
header('ETag: ' . $etag);
header('X-Content-Type-Options: nosniff');

if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
  http_response_code(304);
  exit();
}

// Rango pedido por el navegador (bytes=inicio-fin, bytes=inicio- o bytes=-últimos)
$inicio = 0;
$fin = $tam - 1;
if (isset($_SERVER['HTTP_RANGE'])) {
  if (!preg_match('/^bytes=(\d*)-(\d*)$/', trim($_SERVER['HTTP_RANGE']), $m) || ($m[1] === '' && $m[2] === '')) {
    header("Content-Range: bytes */$tam");
    http_response_code(416);
    exit();
  }
  if ($m[1] === '') {
    $inicio = max(0, $tam - (int) $m[2]);
  } else {
    $inicio = (int) $m[1];
    if ($m[2] !== '') {
      $fin = min((int) $m[2], $tam - 1);
    }
  }
  if ($inicio > $fin || $inicio >= $tam) {
    header("Content-Range: bytes */$tam");
    http_response_code(416);
    exit();
  }
  http_response_code(206);
  header("Content-Range: bytes $inicio-$fin/$tam");
}

$largo = $fin - $inicio + 1;
header('Content-Length: ' . $largo);
if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
  exit();
}

@set_time_limit(0);
while (ob_get_level()) {
  ob_end_clean();
}
$fp = fopen($archivo, 'rb');
fseek($fp, $inicio);
$pendiente = $largo;
while ($pendiente > 0 && !feof($fp) && !connection_aborted()) {
  $bloque = fread($fp, min(65536, $pendiente));
  echo $bloque;
  flush();
  $pendiente -= strlen($bloque);
}
fclose($fp);
