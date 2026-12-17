<?php
/**
 * Configuración general del proyecto.
 * Las credenciales de la base de datos NO van aquí: se leen de variables de entorno
 * (DB_HOST, DB_USER, DB_PASS, DB_NAME...) o, si no existen, del archivo de credenciales
 * que devuelve credentials_path() (excluido de git y, de preferencia, FUERA de la carpeta pública).
 */

date_default_timezone_set('America/Bogota');

/**
 * Archivo de credenciales, en este orden:
 *   1. el que indique la variable de entorno CREDENTIALS_FILE;
 *   2. "divinas_config/credentials.php" junto a la carpeta del sitio (en el hosting: fuera de public_html);
 *   3. config/credentials.php (ubicación antigua, dentro del sitio; solo se mantiene por compatibilidad).
 */
function credentials_path()
{
  $candidatos = array_filter([
    getenv('CREDENTIALS_FILE') ?: null,
    dirname(__DIR__, 2) . '/divinas_config/credentials.php',
    __DIR__ . '/credentials.php',
  ]);
  foreach ($candidatos as $archivo) {
    if (is_file($archivo)) {
      return $archivo;
    }
  }
  return null;
}

$credenciales = credentials_path() ? require credentials_path() : [];
$secretos = [
  'DB_HOST' => 'localhost', 'DB_USER' => '', 'DB_PASS' => '', 'DB_NAME' => 'divinas',
  'DATA_KEY' => '',           // clave AES-256 en base64 para cifrar datos personales (¡guárdala con copia de seguridad!)
  'TURNSTILE_SITE_KEY' => '', // captcha de Cloudflare Turnstile; si está vacío, el captcha se desactiva
  'TURNSTILE_SECRET' => '',
  // Fotos y videos de las modelos: FUERA de la carpeta que actualiza el despliegue de git
  // (por defecto, "divinas_uploads" junto a la carpeta del sitio). Así un despliegue nunca los borra.
  'UPLOADS_DIR' => dirname(__DIR__, 2) . '/divinas_uploads',
  // Dirección pública del sitio, p. ej. "https://divinasvip.com". Si está vacía se usa el dominio
  // de la petición (validado). Evita que una cabecera Host falsa aparezca en los enlaces absolutos.
  'SITE_URL' => '',
  // Proxies de confianza (separados por comas): IPs o rangos CIDR, o la palabra "cloudflare".
  // Solo si la petición llega desde uno de ellos se cree la IP real (CF-Connecting-IP / X-Forwarded-For)
  // y el protocolo (X-Forwarded-Proto). Vacío = no hay proxy delante (se usa REMOTE_ADDR).
  'TRUSTED_PROXIES' => '',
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

// Fotos con más píxeles que esto se rechazan (una imagen pequeña en bytes pero enorme en píxeles
// puede agotar la memoria al ponerle la marca de agua). 60 MP cubre las cámaras de celular comunes.
define('MAX_IMAGE_PIXELS', 60000000);

// Subidas sin iniciar sesión (formulario "Trabaja con nosotras"), por IP y por hora
define('MAX_SUBIDAS_FOTOS_HORA', 30);   // 30 × 5 MB
define('MAX_SUBIDAS_VIDEOS_HORA', 6);   // 6 × 50 MB

// Sesiones de usuarios registrados
define('SESSION_IDLE', 2 * 3600);       // se cierra tras 2 horas sin actividad
define('SESSION_MAX', 12 * 3600);       // y como máximo 12 horas después de iniciar sesión

// Contraseñas antiguas con MD5: se aceptan (y se convierten a bcrypt) solo hasta esta fecha.
// Después, esas cuentas deben pedir al administrador una contraseña nueva.
define('MD5_LEGACY_HASTA', '2027-03-31');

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
