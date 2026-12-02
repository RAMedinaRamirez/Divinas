<?php
/**
 * Traducciones del sitio.
 * Los textos se escriben en español dentro de t('...') y el español es la clave:
 * config/lang/en.php es un diccionario "texto en español" => "texto en inglés".
 * Si falta una traducción se muestra el texto en español.
 */

const LANGS = ['es' => 'Español', 'en' => 'English'];

/** Idioma activo: ?lang= > sesión > cookie > idioma del navegador > español. */
function current_lang()
{
  static $lang = null;
  if ($lang !== null) {
    return $lang;
  }

  $pedido = $_GET['lang'] ?? null;
  if (is_string($pedido) && isset(LANGS[$pedido])) {
    $lang = $pedido;
    if (!headers_sent()) {
      setcookie('lang', $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
    }
  } elseif (isset($_SESSION['lang']) && isset(LANGS[$_SESSION['lang']])) {
    $lang = $_SESSION['lang'];
  } elseif (isset($_COOKIE['lang']) && is_string($_COOKIE['lang']) && isset(LANGS[$_COOKIE['lang']])) {
    $lang = $_COOKIE['lang'];
  } else {
    // Primera visita: si el navegador prefiere inglés, se muestra en inglés
    $acepta = strtolower($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
    $lang = strncmp($acepta, 'en', 2) === 0 ? 'en' : 'es';
  }

  if (session_status() === PHP_SESSION_ACTIVE) {
    $_SESSION['lang'] = $lang;
  }
  return $lang;
}

/** Diccionario del idioma activo (vacío en español). */
function translations()
{
  static $dic = null;
  if ($dic === null) {
    $dic = [];
    $archivo = __DIR__ . '/lang/' . current_lang() . '.php';
    if (current_lang() !== 'es' && is_file($archivo)) {
      $dic = require $archivo;
    }
  }
  return $dic;
}

/**
 * Traduce un texto escrito en español.
 *   t('Hola')                                   -> "Hello"
 *   t('Debes ser mayor de {edad} años', ['{edad}' => 18])
 */
function t($texto, array $vars = [])
{
  $dic = translations();
  $salida = $dic[$texto] ?? $texto;
  return $vars ? strtr($salida, $vars) : $salida;
}

/** t() escapado para HTML. */
function te($texto, array $vars = [])
{
  return e(t($texto, $vars));
}

/** Misma página actual en otro idioma (conserva los demás parámetros). */
function lang_url($lang, $absoluta = false)
{
  $params = $_GET;
  $params['lang'] = $lang;
  $url = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: 'inicio.php') . '?' . http_build_query($params);
  if ($absoluta) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $dir = rtrim(dirname(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)), '/\\');
    $url = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir . '/' . $url;
  }
  return $url;
}
