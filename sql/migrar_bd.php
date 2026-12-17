<?php
/**
 * Migración de la base de datos de PRODUCCIÓN a la versión actual del sitio, SIN perder datos.
 *
 * - Revisa la estructura actual y aplica solo los cambios que faltan (se puede ejecutar varias veces).
 * - Modo diagnóstico por defecto: no cambia nada, solo informa qué haría y qué problemas encuentra.
 * - Antes de modificar, copia modelos y usuarios a tablas de respaldo (*_bak_AAAAMMDD).
 *
 * Uso por SSH:      php sql/migrar_bd.php            (diagnóstico)
 *                   php sql/migrar_bd.php --aplicar  (ejecuta)
 * Uso por navegador (sin SSH):
 *   1. En el archivo de credenciales (divinas_config/credentials.php, ver credentials_path()) añade  'MIGRACION_TOKEN' => '<texto largo y aleatorio>',
 *   2. Copia este archivo a la raíz del sitio (junto a index.php).
 *   3. Abre  https://tu-dominio/migrar_bd.php?token=<token>            (diagnóstico)
 *            https://tu-dominio/migrar_bd.php?token=<token>&aplicar=1  (ejecuta)
 *   4. BORRA el archivo de la raíz y quita MIGRACION_TOKEN de credentials.php.
 */

$base = is_file(__DIR__ . '/config/app.php') ? __DIR__ : dirname(__DIR__);
$esCli = PHP_SAPI === 'cli';

if (!$esCli) {
  require_once $base . '/config/database.php'; // define credentials_path()
  $cred = credentials_path() ? require credentials_path() : [];
  $token = (string) ($cred['MIGRACION_TOKEN'] ?? '');
  if (strlen($token) < 20 || !hash_equals($token, (string) ($_GET['token'] ?? ''))) {
    http_response_code(404);
    exit();
  }
  unset($cred);
  header('Content-Type: text/plain; charset=utf-8');
  header('X-Robots-Tag: noindex');
}

require $base . '/config/app.php';
@set_time_limit(300);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$aplicar = $esCli ? in_array('--aplicar', $argv, true) : !empty($_GET['aplicar']);
$db = db();
$problemas = 0;
$pendientes = 0;

function linea($txt = '') { echo $txt . PHP_EOL; @flush(); }
function valor($sql, array $p = [])
{
  $st = db()->prepare($sql);
  if ($p) { $st->bind_param(str_repeat('s', count($p)), ...$p); }
  $st->execute();
  $r = $st->get_result()->fetch_row();
  return $r ? $r[0] : null;
}
function columna($tabla, $col)
{
  $st = db()->prepare('SELECT DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
  $st->bind_param('ss', $tabla, $col);
  $st->execute();
  return $st->get_result()->fetch_assoc();
}
function tabla($tabla)
{
  $st = db()->prepare('SELECT ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
  $st->bind_param('s', $tabla);
  $st->execute();
  return $st->get_result()->fetch_assoc();
}
function indice($tabla, $nombre)
{
  return (int) valor('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?', [$tabla, $nombre]) > 0;
}
/** Ejecuta (o en diagnóstico solo anuncia) un cambio. */
function paso($desc, $sql)
{
  global $aplicar, $pendientes;
  if (!$aplicar) { $pendientes++; linea("  [PENDIENTE] $desc"); return; }
  foreach ((array) $sql as $s) { db()->query($s); }
  linea("  [HECHO]     $desc");
}
function ok($desc) { linea("  [OK]        $desc"); }
function problema($desc) { global $problemas; $problemas++; linea("  [ATENCIÓN]  $desc"); }

/** Convierte las fechas de nacimiento guardadas como texto a AAAA-MM-DD (null si no se reconoce). */
function normalizar_fecha($v)
{
  $v = trim((string) $v);
  if (preg_match('~^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})~', $v, $m)) { [$y, $mo, $d] = [$m[1], $m[2], $m[3]]; }
  elseif (preg_match('~^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})$~', $v, $m)) { [$d, $mo, $y] = [$m[1], $m[2], $m[3]]; }
  else { return null; }
  if (!checkdate((int) $mo, (int) $d, (int) $y) || $y < 1900 || $y > (int) date('Y')) { return null; }
  return sprintf('%04d-%02d-%02d', $y, $mo, $d);
}

$version = valor('SELECT VERSION()');
$bd = valor('SELECT DATABASE()');
$colacion = (string) valor('SELECT @@collation_database');
if (strpos($colacion, 'utf8mb4_') !== 0) { $colacion = 'utf8mb4_unicode_ci'; }

linea('Migración de base de datos - Divinas');
linea("Servidor: $version | Base: $bd | Modo: " . ($aplicar ? 'APLICAR CAMBIOS' : 'DIAGNÓSTICO (no cambia nada)'));
linea(str_repeat('-', 70));

foreach (['comentarios', 'modelos', 'servicios', 'sexshop', 'usuarios'] as $t) {
  if (!tabla($t)) { linea("ERROR: falta la tabla '$t'. ¿Es la base correcta? No se cambió nada."); exit(1); }
}

// 0) Respaldo dentro de la propia base
linea('0) Respaldo');
$sufijo = '_bak_' . date('Ymd');
foreach (['modelos', 'usuarios'] as $t) {
  if (tabla($t . $sufijo)) { ok("ya existe $t$sufijo"); continue; }
  paso("copiar $t a $t$sufijo", "CREATE TABLE `$t$sufijo` AS SELECT * FROM `$t`");
}

// 1) Motor InnoDB
linea('1) Motor InnoDB');
foreach (['comentarios', 'servicios', 'sexshop', 'usuarios', 'modelos', 'departamentos', 'municipios'] as $t) {
  $info = tabla($t);
  if (!$info) { continue; }
  if (strcasecmp($info['ENGINE'], 'InnoDB') === 0) { ok("$t ya es InnoDB"); }
  else { paso("$t: {$info['ENGINE']} -> InnoDB", "ALTER TABLE `$t` ENGINE=InnoDB"); }
}
foreach (['servicios', 'sexshop'] as $t) {
  $c = columna($t, 'descripcion');
  if ($c && $c['DATA_TYPE'] !== 'text') { paso("$t.descripcion -> TEXT", "ALTER TABLE `$t` MODIFY descripcion TEXT NOT NULL"); }
  else { ok("$t.descripcion ya es TEXT"); }
}

// 2) Usuarios: rol y correo único
linea('2) Usuarios');
if (!columna('usuarios', 'rol')) {
  paso('añadir columna rol', "ALTER TABLE usuarios ADD COLUMN rol VARCHAR(20) NOT NULL DEFAULT 'usuario' AFTER password");
} else { ok('columna rol existe'); }

if (!indice('usuarios', 'uq_usuarios_correo')) {
  $dup = db()->query('SELECT correo, COUNT(*) n FROM usuarios GROUP BY correo HAVING n > 1')->fetch_all(MYSQLI_ASSOC);
  if ($dup) {
    problema('hay correos repetidos; no se puede crear el índice único hasta corregirlos:');
    foreach ($dup as $d) { linea("               - {$d['correo']} ({$d['n']} veces)"); }
  } else {
    paso('correo único en usuarios', 'ALTER TABLE usuarios ADD UNIQUE KEY uq_usuarios_correo (correo)');
  }
} else { ok('correo único existe'); }

if (columna('usuarios', 'rol')) {
  $admins = (int) valor("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'");
  if ($admins > 0) { ok("administradores: $admins"); }
  elseif ((int) valor("SELECT COUNT(*) FROM usuarios WHERE correo = 'admin@divinasvip.com'") > 0) {
    paso('dar rol admin a admin@divinasvip.com', "UPDATE usuarios SET rol = 'admin' WHERE correo = 'admin@divinasvip.com'");
  } else {
    problema("no hay ningún administrador. Ejecuta en phpMyAdmin: UPDATE usuarios SET rol='admin' WHERE correo='TU_CORREO';");
  }
} elseif ((int) valor("SELECT COUNT(*) FROM usuarios WHERE correo = 'admin@divinasvip.com'") > 0) {
  paso('dar rol admin a admin@divinasvip.com', "UPDATE usuarios SET rol = 'admin' WHERE correo = 'admin@divinasvip.com'");
} else {
  problema("no existe admin@divinasvip.com: después asigna el rol admin a tu usuario.");
}
$md5 = (int) valor('SELECT COUNT(*) FROM usuarios WHERE CHAR_LENGTH(password) = 32');
if ($md5) { linea("  [INFO]      $md5 usuario(s) con contraseña MD5 antigua: se convierten solas a bcrypt al iniciar sesión hasta el " . MD5_LEGACY_HASTA . "; después necesitan una contraseña nueva."); }

// 3) Modelos
linea('3) Modelos');
$info = tabla('modelos');
$mixtas = (int) valor("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'modelos' AND CHARACTER_SET_NAME IS NOT NULL AND CHARACTER_SET_NAME <> 'utf8mb4'");
if (strpos($info['TABLE_COLLATION'], 'utf8mb4_') !== 0 || $mixtas > 0) {
  paso("convertir modelos a utf8mb4 ($colacion)", "ALTER TABLE modelos CONVERT TO CHARACTER SET utf8mb4 COLLATE $colacion");
} else { ok('modelos ya está en utf8mb4'); }

$cambios = [];
$c = columna('modelos', 'perfil');    if ($c && $c['DATA_TYPE'] !== 'text') { $cambios[] = 'MODIFY perfil TEXT NOT NULL'; }
$c = columna('modelos', 'colorPiel'); if ($c && (int) $c['CHARACTER_MAXIMUM_LENGTH'] < 30) { $cambios[] = 'MODIFY colorPiel VARCHAR(30) NOT NULL'; }
$c = columna('modelos', 'tatuajes');  if ($c && (int) $c['CHARACTER_MAXIMUM_LENGTH'] < 30) { $cambios[] = 'MODIFY tatuajes VARCHAR(30) NOT NULL'; }
$c = columna('modelos', 'document');  if ($c && (int) $c['CHARACTER_MAXIMUM_LENGTH'] < 255) { $cambios[] = 'MODIFY document VARCHAR(255) NOT NULL'; }
if (!columna('modelos', 'autorizaDatos')) { $cambios[] = "ADD COLUMN autorizaDatos DATETIME NULL COMMENT 'Fecha en que aceptó la política de tratamiento de datos (Ley 1581)'"; }
if ($cambios) { paso('ajustar columnas: ' . implode('; ', $cambios), 'ALTER TABLE modelos ' . implode(', ', $cambios)); }
else { ok('columnas de modelos al día'); }

// Fecha de nacimiento: texto -> DATE
$c = columna('modelos', 'birthday');
if ($c && $c['DATA_TYPE'] !== 'date') {
  $filas = db()->query('SELECT idModel, name, birthday FROM modelos')->fetch_all(MYSQLI_ASSOC);
  $malas = array_filter($filas, fn($f) => normalizar_fecha($f['birthday']) === null);
  foreach ($malas as $f) {
    problema("modelo {$f['idModel']} ({$f['name']}): fecha '{$f['birthday']}' no reconocida -> quedará vacía");
  }
  if ($aplicar) {
    db()->query('ALTER TABLE modelos MODIFY birthday VARCHAR(100) NULL');
    $st = db()->prepare('UPDATE modelos SET birthday = ? WHERE idModel = ?');
    foreach ($filas as $f) {
      $n = normalizar_fecha($f['birthday']);
      $id = (int) $f['idModel'];
      $st->bind_param('si', $n, $id);
      $st->execute();
    }
    db()->query('ALTER TABLE modelos MODIFY birthday DATE NULL');
    linea('  [HECHO]     birthday convertido a DATE (' . count($filas) . ' filas)');
  } else {
    $pendientes++;
    linea('  [PENDIENTE] convertir birthday a DATE (' . count($filas) . ' filas, ' . count($malas) . ' no reconocidas)');
  }
} else { ok('birthday ya es DATE'); }
if (columna('modelos', 'birthday')['DATA_TYPE'] === 'date') {
  $futuras = db()->query('SELECT idModel, name, birthday FROM modelos WHERE birthday > CURDATE() - INTERVAL 18 YEAR')->fetch_all(MYSQLI_ASSOC);
  foreach ($futuras as $f) { problema("modelo {$f['idModel']} ({$f['name']}): fecha {$f['birthday']} indica menor de 18 años; revísala"); }
}

// 4) Tabla de intentos (límite de abusos por IP)
linea('4) Tabla intentos');
if (!tabla('intentos')) {
  paso('crear tabla intentos', "CREATE TABLE intentos (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      accion VARCHAR(30) NOT NULL,
      ip VARCHAR(45) NOT NULL,
      creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY idx_intentos (accion, ip, creado)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=$colacion");
} else { ok('tabla intentos existe'); }

// 5) Contenido en inglés
linea('5) Versión en inglés');
if (!columna('servicios', 'titulo_en')) {
  paso('servicios: añadir titulo_en / descripcion_en', "ALTER TABLE servicios ADD COLUMN titulo_en VARCHAR(256) NOT NULL DEFAULT '' AFTER titulo, ADD COLUMN descripcion_en TEXT NULL AFTER descripcion");
} else { ok('servicios tiene columnas _en'); }
if (!columna('sexshop', 'producto_en')) {
  paso('sexshop: añadir producto_en / descripcion_en', "ALTER TABLE sexshop ADD COLUMN producto_en VARCHAR(256) NOT NULL DEFAULT '' AFTER producto, ADD COLUMN descripcion_en TEXT NULL AFTER descripcion");
} else { ok('sexshop tiene columnas _en'); }

$traducciones = [
  'servicios' => ['titulo', [
    'Escort' => ['Escorts', 'The best escort service in Bogotá'],
    'Atención a Parejas' => ['Couples Service', 'Enjoy a unique and special encounter with a bisexual girl chosen just for you, to share with your partner.'],
    'Sex Shop' => ['Sex Shop', 'The best toys, costumes, lubricants, stimulants and more!'],
    'Show de Striptease' => ['Striptease Show', 'A different option for your adult events. Female, male and mixed shows to suit your taste.'],
    'Despedidas de Soltero' => ['Bachelor Parties', 'An unforgettable experience with your best friends'],
    'Eventos Especiales' => ['Special Events', 'We organize any kind of event your fetishes can imagine'],
  ]],
  'sexshop' => ['producto', [
    'Amarres Esposas Lewis' => ['Lewis Handcuff Restraints', 'Lewis handcuff restraints'],
    'Aceite Caliente Saborizado con Dados' => ['Flavored Warming Oil with Dice', 'Flavored warming oil with dice'],
  ]],
];
foreach ($traducciones as $t => [$campo, $lista]) {
  if (!$aplicar && !columna($t, $campo . '_en')) { linea("  [PENDIENTE] rellenar textos en inglés de $t"); continue; }
  $st = db()->prepare("UPDATE `$t` SET {$campo}_en = ?, descripcion_en = ? WHERE $campo = ? AND {$campo}_en = ''");
  $n = 0;
  foreach ($lista as $es => [$en, $desc]) {
    if (!$aplicar) { $n += (int) valor("SELECT COUNT(*) FROM `$t` WHERE $campo = ? AND {$campo}_en = ''", [$es]); continue; }
    $st->bind_param('sss', $en, $desc, $es);
    $st->execute();
    $n += $st->affected_rows;
  }
  if ($n) { $aplicar ? linea("  [HECHO]     $t: $n fila(s) traducidas") : paso("$t: traducir $n fila(s)", []); }
  else { ok("$t: nada que traducir (o ya traducido)"); }
}

// 6) Cifrado del documento de identidad
linea('6) Cifrado de documentos');
try {
  data_key();
} catch (RuntimeException $e) {
  problema('DATA_KEY no está configurada en el archivo de credenciales: no se pueden cifrar los documentos.');
  $e = null;
}
$planos = (int) valor("SELECT COUNT(*) FROM modelos WHERE document <> '' AND document NOT LIKE 'enc1:%'");
if ($planos === 0) { ok('todos los documentos están cifrados'); }
elseif (!$aplicar) { $pendientes++; linea("  [PENDIENTE] cifrar $planos documento(s)"); }
elseif ((int) columna('modelos', 'document')['CHARACTER_MAXIMUM_LENGTH'] < 255) { problema('la columna document es demasiado corta; no se cifró.'); }
else {
  $filas = db()->query("SELECT idModel, document FROM modelos WHERE document <> '' AND document NOT LIKE 'enc1:%'")->fetch_all(MYSQLI_ASSOC);
  $st = db()->prepare('UPDATE modelos SET document = ? WHERE idModel = ?');
  db()->begin_transaction();
  foreach ($filas as $f) {
    $cif = encrypt_field($f['document']);
    if (decrypt_field($cif) !== $f['document']) {
      db()->rollback();
      problema("verificación fallida en modelo {$f['idModel']}: no se cifró ningún documento.");
      $filas = [];
      break;
    }
    $id = (int) $f['idModel'];
    $st->bind_param('si', $cif, $id);
    $st->execute();
  }
  if ($filas) { db()->commit(); linea('  [HECHO]     documentos cifrados: ' . count($filas)); }
}

// 7) Fotos y videos: 12 fotos (imagen0..imagen11) y 3 videos (video0..video2)
linea('7) Fotos y videos');
$cambios = [];
$anterior = 'imagen9';
foreach (['imagen10', 'imagen11', 'video0', 'video1', 'video2'] as $col) {
  if (!columna('modelos', $col)) { $cambios[] = "ADD COLUMN `$col` VARCHAR(256) NOT NULL DEFAULT '' AFTER `$anterior`"; }
  $anterior = $col;
}
if ($cambios) { paso('añadir columnas: ' . implode('; ', $cambios), 'ALTER TABLE modelos ' . implode(', ', $cambios)); }
else { ok('modelos tiene 12 fotos y 3 videos'); }

// 8) Fotos y videos fuera del sitio: mueve lo que haya en view/assets/.../models a UPLOADS_DIR,
//    donde el despliegue automático (que borra lo que no está en git) no lo alcanza.
linea('8) Fotos y videos a ' . UPLOADS_DIR);
$movidos = 0;
$pendientesArchivos = 0;
foreach (['images', 'videos'] as $tipoDir) {
  $origen = $base . "/view/assets/$tipoDir/models";
  if (!is_dir($origen)) { continue; }
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($origen, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $archivo) {
    if (!$archivo->isFile() || in_array($archivo->getFilename(), ['.gitkeep', '.htaccess'], true)) { continue; }
    $rel = substr(str_replace('\\', '/', $archivo->getPathname()), strlen(str_replace('\\', '/', $origen)) + 1);
    $destino = UPLOADS_DIR . "/$tipoDir/models/$rel";
    if (!$aplicar) { $pendientesArchivos++; continue; }
    if (is_file($destino)) { problema("ya existe $tipoDir/models/$rel en el destino; no se movió"); continue; }
    if (!is_dir(dirname($destino)) && !mkdir(dirname($destino), 0755, true)) { problema('no se pudo crear ' . dirname($destino)); continue; }
    if (rename($archivo->getPathname(), $destino)) { $movidos++; } else { problema("no se pudo mover $tipoDir/models/$rel"); }
  }
}
if ($aplicar) { $movidos ? linea("  [HECHO]     $movidos archivo(s) movidos") : ok('no había archivos que mover'); }
elseif ($pendientesArchivos) { $pendientes++; linea("  [PENDIENTE] mover $pendientesArchivos archivo(s)"); }
else { ok('no hay archivos en la ubicación antigua'); }

linea(str_repeat('-', 70));
if ($aplicar) {
  linea($problemas ? "Terminado con $problemas aviso(s): revisa las líneas [ATENCIÓN]." : 'Migración completada sin problemas.');
  linea("Cuando compruebes que el sitio funciona, borra los respaldos (contienen documentos SIN cifrar):");
  linea("  DROP TABLE modelos$sufijo, usuarios$sufijo;");
} else {
  linea("Cambios pendientes: $pendientes | Avisos: $problemas");
  linea($pendientes ? 'Para aplicarlos vuelve a ejecutar con ' . ($esCli ? '--aplicar' : '&aplicar=1') : 'La base ya está al día.');
}
if (!$esCli) { linea('IMPORTANTE: borra migrar_bd.php de la raíz del sitio y quita MIGRACION_TOKEN de credentials.php.'); }
