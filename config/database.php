<?php
/**
 * Configuración general del proyecto.
 * Las credenciales de la base de datos NO van aquí: se leen de variables de entorno
 * (DB_HOST, DB_USER, DB_PASS, DB_NAME) o, si no existen, de config/credentials.php
 * (archivo excluido de git y bloqueado para el navegador).
 */

date_default_timezone_set('America/Bogota');

$credenciales = is_file(__DIR__ . '/credentials.php') ? require __DIR__ . '/credentials.php' : [];
$secretos = [
  'DB_HOST' => 'localhost', 'DB_USER' => '', 'DB_PASS' => '', 'DB_NAME' => 'divinas',
  'DATA_KEY' => '',           // clave AES-256 en base64 para cifrar datos personales (¡guárdala con copia de seguridad!)
  'TURNSTILE_SITE_KEY' => '', // captcha de Cloudflare Turnstile; si está vacío, el captcha se desactiva
  'TURNSTILE_SECRET' => '',
  // Fotos y videos de las modelos: FUERA de la carpeta que actualiza el despliegue de git
  // (por defecto, "divinas_uploads" junto a la carpeta del sitio). Así un despliegue nunca los borra.
  'UPLOADS_DIR' => dirname(__DIR__, 2) . '/divinas_uploads',
];
foreach ($secretos as $clave => $defecto) {
  define($clave, getenv($clave) ?: ($credenciales[$clave] ?? $defecto));
}
unset($credenciales, $secretos, $clave, $defecto);

// Contacto del negocio
define('WHATSAPP_NUMBER', '573194129478');
define('WHATSAPP_TEXT', 'Hola, te encontré en divinasvip.com y me gustaría más información de los servicios');

// Subida de imágenes
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_IMAGE_MIME', [
  'image/jpeg' => 'jpg',
  'image/png'  => 'png',
  'image/gif'  => 'gif',
  'image/webp' => 'webp',
]);

// Fotos y videos de las modelos
define('MAX_FOTOS_MODELO', 12);
define('MAX_VIDEOS_MODELO', 3);
define('MAX_VIDEO_SIZE', 50 * 1024 * 1024); // 50 MB
define('ALLOWED_VIDEO_MIME', [
  'video/mp4'       => 'mp4',
  'video/webm'      => 'webm',
  'video/quicktime' => 'mov',
]);

// Edad mínima para registrarse como modelo
define('EDAD_MINIMA', 18);

// Logs (fuera de la carpeta pública "view")
define('LOG_DIR', __DIR__ . '/../logs/');

function logError($message)
{
  if (!is_dir(LOG_DIR)) {
    @mkdir(LOG_DIR, 0755, true);
  }
  $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
  @file_put_contents(LOG_DIR . 'error_' . date('Y-m-d') . '.log', $line, FILE_APPEND);
}
