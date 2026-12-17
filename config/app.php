<?php
/**
 * Arranque común: configuración, sesión segura, conexión y utilidades.
 * Lo incluyen tanto las vistas como la API.
 */
require_once __DIR__ . '/database.php';

// Nunca mostrar errores en pantalla (podrían revelar rutas o credenciales); van al log
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', LOG_DIR . 'php_errors.log');
ini_set('zend.exception_ignore_args', '1'); // las trazas no incluyen argumentos (p. ej. la contraseña de mysqli)
// --- Proxies, IP real y HTTPS ----------------------------------------------

/** Rangos publicados por Cloudflare (https://www.cloudflare.com/ips/). */
const CLOUDFLARE_IPS = [
  '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
  '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
  '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
  '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
  '2a06:98c0::/29', '2c0f:f248::/32',
];

/** ¿Está $ip dentro del rango $cidr ("1.2.3.0/24", "2606:4700::/32" o una IP sola)? IPv4 e IPv6. */
function ip_in_cidr($ip, $cidr)
{
  $partes = explode('/', trim($cidr), 2);
  $ipBin = @inet_pton((string) $ip);
  $redBin = @inet_pton($partes[0]);
  if ($ipBin === false || $redBin === false || strlen($ipBin) !== strlen($redBin)) {
    return false;
  }
  $bits = isset($partes[1]) ? max(0, min((int) $partes[1], strlen($ipBin) * 8)) : strlen($ipBin) * 8;
  $bytes = intdiv($bits, 8);
  if (strncmp($ipBin, $redBin, $bytes) !== 0) {
    return false;
  }
  $resto = $bits % 8;
  if ($resto === 0) {
    return true;
  }
  $mascara = (0xFF << (8 - $resto)) & 0xFF;
  return (ord($ipBin[$bytes]) & $mascara) === (ord($redBin[$bytes]) & $mascara);
}

/** ¿La IP es de un proxy configurado en TRUSTED_PROXIES? */
function is_trusted_proxy($ip)
{
  static $rangos = null;
  if ($rangos === null) {
    $rangos = [];
    foreach (array_filter(array_map('trim', explode(',', TRUSTED_PROXIES))) as $item) {
      $rangos = strtolower($item) === 'cloudflare' ? array_merge($rangos, CLOUDFLARE_IPS) : array_merge($rangos, [$item]);
    }
  }
  foreach ($rangos as $rango) {
    if (ip_in_cidr($ip, $rango)) {
      return true;
    }
  }
  return false;
}

/** ¿La petición viene de un proxy de confianza? Solo entonces se creen sus cabeceras X-Forwarded-*. */
function via_trusted_proxy()
{
  return is_trusted_proxy($_SERVER['REMOTE_ADDR'] ?? '');
}

/** ¿El visitante usa HTTPS (directo o a través de un proxy de confianza)? */
function is_https()
{
  if ((!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') === '443') {
    return true;
  }
  if (via_trusted_proxy()) {
    $proto = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
    return $proto === 'https' || strpos($_SERVER['HTTP_CF_VISITOR'] ?? '', 'https') !== false;
  }
  return false;
}

/** ¿Se está ejecutando en el equipo local (WAMP)? */
function is_local_host()
{
  return (bool) preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/i', $_SERVER['HTTP_HOST'] ?? 'localhost');
}

/** Origen público del sitio ("https://divinasvip.com"): SITE_URL o el dominio de la petición, validado. */
function site_origin()
{
  if (SITE_URL !== '') {
    return rtrim(SITE_URL, '/');
  }
  $host = $_SERVER['HTTP_HOST'] ?? '';
  if (!preg_match('/^[A-Za-z0-9.-]{1,253}(:\d{1,5})?$/', $host)) {
    $host = 'localhost';
  }
  return (is_https() ? 'https' : 'http') . '://' . $host;
}

// --- Cabeceras de seguridad ------------------------------------------------

/** Valor aleatorio de esta petición para autorizar los <script> en línea propios (CSP). */
function csp_nonce()
{
  static $nonce = null;
  if ($nonce === null) {
    $nonce = base64_encode(random_bytes(16));
  }
  return $nonce;
}

function send_security_headers()
{
  if (headers_sent() || PHP_SAPI === 'cli') {
    return;
  }
  header('X-Content-Type-Options: nosniff');
  header('X-Frame-Options: SAMEORIGIN');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
  // Solo se ejecutan scripts propios, de los CDN usados y del captcha; los <script> en línea necesitan el nonce
  header("Content-Security-Policy: default-src 'self'; "
    . "script-src 'self' 'nonce-" . csp_nonce() . "' https://cdn.jsdelivr.net https://challenges.cloudflare.com; "
    . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
    . "font-src 'self' data: https://cdn.jsdelivr.net https://fonts.gstatic.com; "
    . "img-src 'self' data: blob:; media-src 'self' blob:; "
    . "connect-src 'self' https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com; "
    . "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
  if (is_https()) {
    header('Strict-Transport-Security: max-age=31536000');
  }
}
send_security_headers();
header_remove('X-Powered-By');

// --- Sesión ----------------------------------------------------------------

// media.php sirve archivos sin sesión (evita bloquear la sesión mientras se transmite un video)
if (session_status() === PHP_SESSION_NONE && !defined('SIN_SESION') && PHP_SAPI !== 'cli') {
  ini_set('session.gc_maxlifetime', (string) SESSION_IDLE); // la sesión dura al menos lo que el límite de inactividad
  session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'secure'   => is_https(), // también detrás de un proxy de confianza que termina el HTTPS
    'samesite' => 'Lax',      // otros sitios no pueden enviar POST con la sesión del usuario
  ]);
  session_start();
}

require_once __DIR__ . '/i18n.php';

/** Conexión mysqli única, en utf8mb4 y con excepciones. */
function db()
{
  static $conn = null;
  if ($conn === null) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '" . date('P') . "'"); // misma hora que PHP (Bogotá)
    // Modo estricto solo para esta conexión: error en vez de recortar datos en silencio
    $conn->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
  }
  return $conn;
}

function current_user()
{
  return $_SESSION['user'] ?? null;
}

/**
 * Fila (idusuario, rol, password) del usuario de la sesión, leída una vez por petición.
 * Se vuelve a leer si cambia el usuario de la sesión (p. ej. al cerrarla).
 */
function session_account()
{
  static $idCache = null, $fila = null;
  $id = (int) ($_SESSION['idusuario'] ?? 0);
  if ($id !== $idCache) {
    $idCache = $id;
    $fila = null;
    if ($id > 0) {
      $stmt = db()->prepare('SELECT idusuario, rol, password FROM usuarios WHERE idusuario = ?');
      $stmt->bind_param('i', $id);
      $stmt->execute();
      $fila = $stmt->get_result()->fetch_assoc() ?: null;
    }
  }
  return $fila;
}

/** El rol se consulta en la base de datos, así un cambio de rol aplica de inmediato. */
function is_admin()
{
  $cuenta = session_account();
  return $cuenta !== null && $cuenta['rol'] === 'admin';
}

/** Huella del hash de contraseña: si la contraseña cambia, las sesiones abiertas dejan de valer. */
function password_fingerprint($hash)
{
  return hash('sha256', (string) $hash);
}

/** Inicia la sesión de un usuario ya autenticado (tras verificar su contraseña). */
function start_user_session($id, $correo, $hash)
{
  session_regenerate_id(true); // evita la fijación de sesión
  $_SESSION['user'] = $correo;
  $_SESSION['status'] = 'loggeado';
  $_SESSION['idusuario'] = (int) $id;
  $_SESSION['pwd_fp'] = password_fingerprint($hash);
  $_SESSION['inicio_sesion'] = $_SESSION['ultima_actividad'] = time();
  unset($_SESSION['csrf']); // token nuevo para la sesión autenticada
}

/** Cierra la sesión del usuario (conserva la sesión anónima para el idioma). */
function end_user_session()
{
  $lang = $_SESSION['lang'] ?? null;
  $_SESSION = [];
  if ($lang !== null) {
    $_SESSION['lang'] = $lang;
  }
  if (session_status() === PHP_SESSION_ACTIVE) {
    session_regenerate_id(true);
  }
}

/**
 * Comprueba en cada petición que la sesión iniciada siga siendo válida:
 * no superó la inactividad ni la duración máxima, el usuario existe y su contraseña no cambió.
 */
function check_user_session()
{
  if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['idusuario'])) {
    return;
  }
  $ahora = time();
  $vencida = $ahora - (int) ($_SESSION['ultima_actividad'] ?? 0) > SESSION_IDLE
    || $ahora - (int) ($_SESSION['inicio_sesion'] ?? 0) > SESSION_MAX;
  if (!$vencida) {
    try {
      $cuenta = session_account();
    } catch (Throwable $e) {
      logError('check_user_session: ' . $e->getMessage()); // la BD no responde: la página mostrará su propio error
      return;
    }
    $vencida = $cuenta === null || !hash_equals((string) ($_SESSION['pwd_fp'] ?? ''), password_fingerprint($cuenta['password']));
  }
  if ($vencida) {
    end_user_session();
    return;
  }
  $_SESSION['ultima_actividad'] = $ahora;
}

/** IP del visitante. Detrás de un proxy de confianza, la que el proxy informa. */
function client_ip()
{
  $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
  if (is_trusted_proxy($ip)) {
    $cf = trim($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
    if ($cf !== '' && filter_var($cf, FILTER_VALIDATE_IP)) {
      return substr($cf, 0, 45);
    }
    // X-Forwarded-For de derecha a izquierda: la primera IP que no es un proxy de confianza
    foreach (array_reverse(array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))) as $candidata) {
      if (!filter_var($candidata, FILTER_VALIDATE_IP)) {
        break;
      }
      if (!is_trusted_proxy($candidata)) {
        return substr($candidata, 0, 45);
      }
    }
  }
  return substr($ip, 0, 45);
}

// --- Protección CSRF -------------------------------------------------------
// Cada sesión tiene un token secreto. Los formularios lo envían en el campo "csrf" y
// las llamadas de JavaScript en la cabecera X-CSRF-Token (lo leen de <meta name="csrf-token">).

function csrf_token()
{
  if (session_status() !== PHP_SESSION_ACTIVE) {
    return '';
  }
  if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf'];
}

/** Campo oculto para formularios HTML. */
function csrf_field()
{
  return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** ¿La petición trae el token correcto (cabecera X-CSRF-Token o campo POST "csrf")? */
function csrf_valid()
{
  $enviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
  $esperado = $_SESSION['csrf'] ?? '';
  return is_string($enviado) && is_string($esperado) && $esperado !== '' && hash_equals($esperado, $enviado);
}

check_user_session();

/** ¿Se superó el máximo de intentos de esta acción desde esta IP en la ventana dada? */
function too_many_attempts($accion, $max, $segundos)
{
  $ip = client_ip();
  $stmt = db()->prepare('SELECT COUNT(*) FROM intentos WHERE accion = ? AND ip = ? AND creado > NOW() - INTERVAL ? SECOND');
  $stmt->bind_param('ssi', $accion, $ip, $segundos);
  $stmt->execute();
  return (int) $stmt->get_result()->fetch_row()[0] >= $max;
}

function record_attempt($accion)
{
  $ip = client_ip();
  $stmt = db()->prepare('INSERT INTO intentos (accion, ip) VALUES (?, ?)');
  $stmt->bind_param('ss', $accion, $ip);
  $stmt->execute();
  if (random_int(1, 50) === 1) { // limpieza ocasional de registros viejos
    db()->query('DELETE FROM intentos WHERE creado < NOW() - INTERVAL 1 DAY');
  }
}

function clear_attempts($accion)
{
  $ip = client_ip();
  $stmt = db()->prepare('DELETE FROM intentos WHERE accion = ? AND ip = ?');
  $stmt->bind_param('ss', $accion, $ip);
  $stmt->execute();
}

/**
 * Ruta de un CSS/JS de view/assets con su fecha de modificación (?v=...),
 * para que el navegador descargue la versión nueva después de cada despliegue.
 */
function asset($ruta)
{
  $archivo = __DIR__ . '/../view/' . $ruta;
  return e($ruta) . (is_file($archivo) ? '?v=' . filemtime($archivo) : '');
}

/** Escapa texto para imprimirlo en HTML. */
function e($value)
{
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function whatsapp_link($text = null)
{
  $text = $text ?? t(WHATSAPP_TEXT);
  return 'https://wa.me/' . WHATSAPP_NUMBER . '?text=' . rawurlencode($text);
}

/**
 * Valida y guarda una imagen subida. Comprueba el contenido real del archivo
 * (no la extensión ni el tipo que envía el navegador) y le pone un nombre aleatorio.
 *
 * @param array       $file   Elemento de $_FILES (un solo archivo)
 * @param string      $subdir Carpeta dentro de $base
 * @param string|null $base   Carpeta raíz (por defecto view/assets/images; las modelos usan UPLOADS_DIR)
 * @return string Nombre del archivo guardado
 * @throws RuntimeException si el archivo no es válido
 */
function save_uploaded_image(array $file, $subdir, $base = null)
{
  if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
    throw new RuntimeException(t('Error al subir el archivo'));
  }
  if ($file['size'] > MAX_UPLOAD_SIZE) {
    throw new RuntimeException(t('La imagen supera el máximo de 5 MB'));
  }
  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $mime = $finfo->file($file['tmp_name']);
  $medidas = @getimagesize($file['tmp_name']);
  if (!isset(ALLOWED_IMAGE_MIME[$mime]) || $medidas === false) {
    throw new RuntimeException(t('Solo se permiten imágenes JPG, PNG, GIF o WEBP'));
  }
  if ($medidas[0] < 1 || $medidas[1] < 1 || $medidas[0] * $medidas[1] > MAX_IMAGE_PIXELS) {
    throw new RuntimeException(t('La imagen tiene demasiados píxeles (máximo {mp} megapíxeles)', ['{mp}' => MAX_IMAGE_PIXELS / 1000000]));
  }

  $dir = ($base ?? __DIR__ . '/../view/assets/images') . '/' . trim($subdir, '/');
  if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
    throw new RuntimeException(t('No se pudo crear la carpeta de imágenes'));
  }

  $name = bin2hex(random_bytes(8)) . '.' . ALLOWED_IMAGE_MIME[$mime];
  if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
    throw new RuntimeException(t('No se pudo guardar la imagen'));
  }
  return $name;
}

/**
 * Valida y guarda un video subido (MP4, WEBM o MOV), comprobando su contenido real.
 *
 * @param array  $file   Elemento de $_FILES (un solo archivo)
 * @param string $subdir Carpeta dentro de UPLOADS_DIR/videos
 * @return string Nombre del archivo guardado
 * @throws RuntimeException si el archivo no es válido
 */
function save_uploaded_video(array $file, $subdir)
{
  if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
    throw new RuntimeException(t('Error al subir el archivo'));
  }
  if ($file['size'] > MAX_VIDEO_SIZE) {
    throw new RuntimeException(t('El video supera el máximo de 50 MB'));
  }
  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $mime = $finfo->file($file['tmp_name']);
  if (!isset(ALLOWED_VIDEO_MIME[$mime])) {
    throw new RuntimeException(t('Solo se permiten videos MP4, WEBM o MOV'));
  }

  $dir = UPLOADS_DIR . '/videos/' . trim($subdir, '/');
  if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
    throw new RuntimeException(t('No se pudo crear la carpeta de videos'));
  }

  $name = bin2hex(random_bytes(8)) . '.' . ALLOWED_VIDEO_MIME[$mime];
  if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
    throw new RuntimeException(t('No se pudo guardar el video'));
  }
  return $name;
}

/**
 * ¿Es una ruta de foto ($tipo = 'imagen') o video ($tipo = 'video') de modelo, relativa a /view?
 * Evita que se guarden rutas arbitrarias o que se salga de la carpeta de modelos.
 */
function valid_model_media($path, $tipo)
{
  $patron = $tipo === 'video'
    ? '#^\.?/?assets/videos/models/[A-Za-z0-9_/-]+\.(mp4|webm|mov)$#i'
    : '#^\.?/?assets/images/models/[A-Za-z0-9_/-]+\.(jpg|jpeg|png|gif|webp)$#i';
  return strpos($path, '..') === false && (bool) preg_match($patron, $path);
}

/** 'imagen' o 'video' según la ruta guardada en la BD. */
function model_media_type($path)
{
  return strpos(ltrim($path, './'), 'assets/videos/') === 0 ? 'video' : 'imagen';
}

/**
 * Archivos en disco que corresponden a una ruta de la BD ("assets/images/models/x/y.jpg"):
 * primero la carpeta privada UPLOADS_DIR y luego la ubicación antigua dentro de view/.
 * La URL pública no cambia: si el archivo no está en view/, .htaccess lo pide a media.php.
 */
function model_media_files($path)
{
  if (!valid_model_media($path, model_media_type($path))) {
    return [];
  }
  $rel = ltrim(preg_replace('#^\./#', '', $path), '/');          // assets/images/models/x/y.jpg
  $candidatos = [
    UPLOADS_DIR . '/' . substr($rel, strlen('assets/')),          // UPLOADS_DIR/images/models/x/y.jpg
    __DIR__ . '/../view/' . $rel,                                  // ubicación antigua
  ];
  return array_values(array_filter($candidatos, 'is_file'));
}

/** Borra del disco una foto o video de modelo (solo dentro de las carpetas de modelos). */
function delete_model_media($path)
{
  $borrado = false;
  foreach (model_media_files($path) as $archivo) {
    $borrado = @unlink($archivo) || $borrado;
  }
  if (model_media_type($path) === 'imagen') {
    @unlink(watermark_cache_file($path));
  }
  return $borrado;
}

// --- Marca de agua -------------------------------------------------------
// Las fotos se guardan ORIGINALES (sin marca). La versión pública con el logo se genera
// la primera vez que alguien la pide y se guarda en UPLOADS_DIR/marca/v<versión>/.
// Si se cambia el logo o el diseño, subir WATERMARK_VERSION (y "?m=" en models.js) regenera todo.

const WATERMARK_VERSION = 1;
const WATERMARK_LOGO = __DIR__ . '/../view/assets/images/logo.png';
const WATERMARK_MAX_LADO = 2000;     // lado mayor de la foto publicada (px)
const WATERMARK_ANCHO = 0.70;        // ancho del logo respecto a la foto
const WATERMARK_OPACIDAD = 0.45;     // 0 = invisible, 1 = opaco

/** Ruta del archivo con marca de agua (en caché) para una foto de la BD. */
function watermark_cache_file($path)
{
  $rel = ltrim(preg_replace('#^\./#', '', $path), '/');
  return UPLOADS_DIR . '/marca/v' . WATERMARK_VERSION . '/' . substr($rel, strlen('assets/')) . '.jpg';
}

/**
 * Devuelve el archivo JPEG con la marca de agua de una foto, creándolo si hace falta.
 * El original no se modifica. Lanza RuntimeException si no se puede generar.
 */
function watermarked_image($path, $original)
{
  $destino = watermark_cache_file($path);
  if (is_file($destino) && filemtime($destino) >= filemtime($original) && filemtime($destino) >= filemtime(WATERMARK_LOGO)) {
    return $destino;
  }
  if (!extension_loaded('gd')) {
    throw new RuntimeException('GD no disponible');
  }
  // Fotos antiguas subidas antes del límite de píxeles: no se decodifican si son enormes
  $medidas = @getimagesize($original);
  if (!$medidas || $medidas[0] * $medidas[1] > MAX_IMAGE_PIXELS) {
    throw new RuntimeException('Imagen no válida o con demasiados píxeles');
  }
  @ini_set('memory_limit', '512M');

  $foto = @imagecreatefromstring((string) file_get_contents($original));
  if (!$foto) {
    throw new RuntimeException('Imagen no válida');
  }
  $foto = watermark_orientar($foto, $original);

  // Tamaño publicado
  $w = imagesx($foto);
  $h = imagesy($foto);
  $escala = min(1, WATERMARK_MAX_LADO / max($w, $h));
  $nw = max(1, (int) round($w * $escala));
  $nh = max(1, (int) round($h * $escala));
  $lienzo = imagecreatetruecolor($nw, $nh);
  imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255)); // fondo para PNG transparentes
  imagealphablending($lienzo, true);
  imagecopyresampled($lienzo, $foto, 0, 0, 0, 0, $nw, $nh, $w, $h);
  imagedestroy($foto);

  // Logo centrado, semitransparente y con una sombra suave para que se vea en fondos claros
  $logo = @imagecreatefrompng(WATERMARK_LOGO);
  if (!$logo) {
    throw new RuntimeException('Logo no disponible');
  }
  $lw = max(1, (int) round($nw * WATERMARK_ANCHO));
  $lh = max(1, (int) round(imagesy($logo) * $lw / imagesx($logo)));
  $marca = watermark_capa($logo, $lw, $lh, null);
  $sombra = watermark_capa($logo, $lw, $lh, [0, 0, 0]);
  imagedestroy($logo);

  $x = (int) (($nw - $lw) / 2);
  $y = (int) (($nh - $lh) / 2);
  $off = max(1, (int) round($lw / 300));
  imagecopy($lienzo, $sombra, $x + $off, $y + $off, 0, 0, $lw, $lh);
  imagecopy($lienzo, $marca, $x, $y, 0, 0, $lw, $lh);
  imagedestroy($marca);
  imagedestroy($sombra);

  // Guardar de forma atómica (sin datos EXIF: también se elimina la ubicación GPS)
  $dir = dirname($destino);
  if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
    throw new RuntimeException('No se pudo crear la carpeta de marca de agua');
  }
  $tmp = $destino . '.' . bin2hex(random_bytes(4)) . '.tmp';
  imageinterlace($lienzo, true);
  $ok = imagejpeg($lienzo, $tmp, 85);
  imagedestroy($lienzo);
  if (!$ok || !@rename($tmp, $destino)) {
    @unlink($tmp);
    throw new RuntimeException('No se pudo guardar la imagen con marca');
  }
  return $destino;
}

/** Logo escalado con la opacidad de la marca; si se da $color, se pinta de ese color (sombra). */
function watermark_capa($logo, $lw, $lh, $color)
{
  $capa = imagecreatetruecolor($lw, $lh);
  imagealphablending($capa, false);
  imagesavealpha($capa, true);
  imagefill($capa, 0, 0, imagecolorallocatealpha($capa, 0, 0, 0, 127));
  imagecopyresampled($capa, $logo, 0, 0, 0, 0, $lw, $lh, imagesx($logo), imagesy($logo));

  $factor = $color ? WATERMARK_OPACIDAD * 0.6 : WATERMARK_OPACIDAD;
  for ($y = 0; $y < $lh; $y++) {
    for ($x = 0; $x < $lw; $x++) {
      $c = imagecolorat($capa, $x, $y);
      $a = ($c >> 24) & 0x7F;
      if ($a === 127) {
        continue;
      }
      $opaco = (1 - $a / 127) * $factor;
      [$r, $g, $b] = $color ?: [($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF];
      if (!$color) {                       // el logo es gris: aclararlo para que resalte
        $r = $g = $b = 255;
      }
      imagesetpixel($capa, $x, $y, imagecolorallocatealpha($capa, $r, $g, $b, (int) round(127 * (1 - $opaco))));
    }
  }
  imagealphablending($capa, true);
  return $capa;
}

/** Gira la foto según la orientación EXIF de las cámaras de celular. */
function watermark_orientar($img, $archivo)
{
  if (!function_exists('exif_read_data')) {
    return $img;
  }
  $exif = @exif_read_data($archivo);
  switch ((int) ($exif['Orientation'] ?? 1)) {
    case 2: imageflip($img, IMG_FLIP_HORIZONTAL); break;
    case 3: $img = imagerotate($img, 180, 0); break;
    case 4: imageflip($img, IMG_FLIP_VERTICAL); break;
    case 5: imageflip($img, IMG_FLIP_HORIZONTAL); $img = imagerotate($img, 90, 0); break;
    case 6: $img = imagerotate($img, -90, 0); break;
    case 7: imageflip($img, IMG_FLIP_HORIZONTAL); $img = imagerotate($img, -90, 0); break;
    case 8: $img = imagerotate($img, 90, 0); break;
  }
  return $img;
}

/** Archivos subidos en esta sesión (para que solo quien los subió pueda usarlos o borrarlos). */
function session_uploads()
{
  return $_SESSION['subidas_modelo'] ?? [];
}

function remember_upload($path)
{
  $lista = session_uploads();
  $lista[] = $path;
  $_SESSION['subidas_modelo'] = array_slice($lista, -60);
}

function forget_upload($path)
{
  $_SESSION['subidas_modelo'] = array_values(array_diff(session_uploads(), [$path]));
}

// --- Captcha (Cloudflare Turnstile) -------------------------------------

function captcha_enabled()
{
  return TURNSTILE_SITE_KEY !== '' && TURNSTILE_SECRET !== '';
}

/** HTML del widget; el script de Cloudflare se incluye una sola vez por página. */
function captcha_widget()
{
  static $scriptIncluido = false;
  if (!captcha_enabled()) {
    return '';
  }
  $html = '';
  if (!$scriptIncluido) {
    $html .= '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
    $scriptIncluido = true;
  }
  return $html . '<div class="cf-turnstile mb-3" data-sitekey="' . e(TURNSTILE_SITE_KEY) . '" data-theme="dark" data-language="' . current_lang() . '"></div>';
}

/** Valida el token del captcha con Cloudflare. Si Cloudflare no responde, se rechaza (falla cerrada). */
function verify_captcha($token)
{
  if (!captcha_enabled()) {
    return true;
  }
  if (!is_string($token) || $token === '' || strlen($token) > 2048) {
    return false;
  }
  // Las claves de prueba de Cloudflare (1x00…, 2x00…, 3x00…) aprueban o rechazan siempre: no protegen nada
  if (preg_match('/^[123]x0{10}/', TURNSTILE_SECRET) && !is_local_host()) {
    logError('Turnstile: se están usando las claves de PRUEBA en ' . ($_SERVER['HTTP_HOST'] ?? '?') . '. Pon las reales en credentials.php.');
  }
  $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
  $opciones = [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query(['secret' => TURNSTILE_SECRET, 'response' => $token, 'remoteip' => client_ip()]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 8,
  ];
  if (PHP_OS_FAMILY === 'Windows') {
    $opciones[CURLOPT_SSL_OPTIONS] = 16; // CURLSSLOPT_NATIVE_CA: usa los certificados raíz de Windows
  }
  curl_setopt_array($ch, $opciones);
  $respuesta = curl_exec($ch);
  if ($respuesta === false) {
    logError('Turnstile: ' . curl_error($ch));
    curl_close($ch);
    return false;
  }
  curl_close($ch);
  $data = json_decode($respuesta, true);
  return !empty($data['success']);
}

// --- Cifrado de datos personales (AES-256-GCM) ---------------------------

const ENC_PREFIX = 'enc1:';

function data_key()
{
  $key = base64_decode(DATA_KEY, true);
  if ($key === false || strlen($key) !== 32) {
    throw new RuntimeException('DATA_KEY no está configurada o no es válida');
  }
  return $key;
}

/** Cifra un texto. Resultado: "enc1:" + base64(iv[12] + tag[16] + cifrado). */
function encrypt_field($plain)
{
  $plain = (string) $plain;
  if ($plain === '') {
    return '';
  }
  $iv = random_bytes(12);
  $tag = '';
  $cifrado = openssl_encrypt($plain, 'aes-256-gcm', data_key(), OPENSSL_RAW_DATA, $iv, $tag, ENC_PREFIX);
  if ($cifrado === false) {
    throw new RuntimeException('No se pudo cifrar el dato');
  }
  return ENC_PREFIX . base64_encode($iv . $tag . $cifrado);
}

/** Descifra un valor de encrypt_field(). Los datos antiguos sin cifrar se devuelven tal cual. */
function decrypt_field($stored)
{
  $stored = (string) $stored;
  if (strpos($stored, ENC_PREFIX) !== 0) {
    return $stored;
  }
  $raw = base64_decode(substr($stored, strlen(ENC_PREFIX)), true);
  if ($raw === false || strlen($raw) < 29) {
    return '';
  }
  $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', data_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16), ENC_PREFIX);
  if ($plain === false) {
    logError('decrypt_field: dato alterado o DATA_KEY incorrecta');
    return '';
  }
  return $plain;
}

/** Calcula la edad a partir de una fecha Y-m-d. Devuelve null si la fecha no es válida. */
function calcular_edad($fecha)
{
  $fecha = (string) $fecha;
  $d = DateTime::createFromFormat('Y-m-d', $fecha);
  if (!$d || $d->format('Y-m-d') !== $fecha) {
    return null;
  }
  return $d->diff(new DateTime('today'))->y;
}
