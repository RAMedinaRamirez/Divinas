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
ini_set('session.use_strict_mode', '1');    // rechaza identificadores de sesión que no creó el servidor
header_remove('X-Powered-By');

// media.php sirve archivos sin sesión (evita bloquear la sesión mientras se transmite un video)
if (session_status() === PHP_SESSION_NONE && !defined('SIN_SESION')) {
  session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax', // impide que otros sitios envíen POST con la sesión del admin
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

/** El rol se consulta en la base de datos, así un cambio de rol aplica de inmediato. */
function is_admin()
{
  static $admin = null;
  if ($admin === null) {
    $admin = false;
    $id = (int) ($_SESSION['idusuario'] ?? 0);
    if ($id > 0) {
      $stmt = db()->prepare('SELECT rol FROM usuarios WHERE idusuario = ?');
      $stmt->bind_param('i', $id);
      $stmt->execute();
      $row = $stmt->get_result()->fetch_assoc();
      $admin = $row && $row['rol'] === 'admin';
    }
  }
  return $admin;
}

function client_ip()
{
  return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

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
  if (!isset(ALLOWED_IMAGE_MIME[$mime]) || @getimagesize($file['tmp_name']) === false) {
    throw new RuntimeException(t('Solo se permiten imágenes JPG, PNG, GIF o WEBP'));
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
