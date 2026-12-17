<?php
/**
 * Borra las fotos y videos subidos que ninguna modelo usa (p. ej. de registros que nunca se enviaron).
 * Así nadie puede llenar el disco subiendo archivos sin terminar el formulario.
 *
 * Solo por línea de comandos:
 *   php sql/limpiar_subidas.php             (diagnóstico: solo lista lo que borraría)
 *   php sql/limpiar_subidas.php --aplicar   (borra)
 * Opciones:  --horas=N  antigüedad mínima de un archivo para considerarlo abandonado (por defecto 48).
 *
 * En Hostinger se puede programar como tarea cron diaria:
 *   php /home/USUARIO/domains/DOMINIO/public_html/sql/limpiar_subidas.php --aplicar
 */
if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit();
}
require __DIR__ . '/../config/app.php';

$aplicar = in_array('--aplicar', $argv, true);
$horas = 48;
foreach ($argv as $arg) {
  if (preg_match('/^--horas=(\d+)$/', $arg, $m)) {
    $horas = max(1, (int) $m[1]);
  }
}
$limite = time() - $horas * 3600;

// Todas las rutas de fotos y videos que usa alguna modelo (normalizadas: "assets/images/models/x/y.jpg")
$usadas = [];
foreach (db()->query('SELECT * FROM modelos')->fetch_all(MYSQLI_ASSOC) as $fila) {
  foreach ($fila as $col => $valor) {
    if (preg_match('/^(imagen|video)\d+$/', $col) && trim((string) $valor) !== '') {
      $usadas[ltrim(preg_replace('#^\./#', '', trim($valor)), '/')] = true;
    }
  }
}

$candidatos = [];
$bytes = 0;
$revisados = 0;
foreach (['images', 'videos'] as $tipo) {
  $dir = UPLOADS_DIR . "/$tipo/models";
  if (!is_dir($dir)) {
    continue;
  }
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $archivo) {
    if (!$archivo->isFile() || in_array($archivo->getFilename(), ['.gitkeep', '.htaccess'], true)) {
      continue;
    }
    $revisados++;
    $rel = substr(str_replace('\\', '/', $archivo->getPathname()), strlen(str_replace('\\', '/', UPLOADS_DIR)) + 1);
    $ruta = 'assets/' . $rel;   // como se guarda en la BD
    if (isset($usadas[$ruta]) || $archivo->getMTime() > $limite) {
      continue;
    }
    $candidatos[] = [$ruta, $archivo->getPathname(), $archivo->getSize()];
    $bytes += $archivo->getSize();
  }
}

echo "Limpieza de subidas sin usar - Divinas\n";
echo 'Carpeta: ' . UPLOADS_DIR . " | Antigüedad mínima: {$horas} h | Modo: " . ($aplicar ? 'BORRAR' : 'DIAGNÓSTICO (no borra nada)') . "\n";
echo "Archivos revisados: $revisados | En uso por alguna modelo: " . count($usadas) . ' | Sin usar: ' . count($candidatos)
  . ' (' . round($bytes / 1048576, 1) . " MB)\n";

// Freno de seguridad: si la BD no devolvió ninguna ruta pero hay archivos, algo está mal (BD equivocada o vacía)
if (!$usadas && $revisados > 0 && !in_array('--forzar', $argv, true)) {
  echo "ATENCIÓN: ninguna modelo tiene fotos en la base de datos. No se borra nada (usa --forzar si es correcto).\n";
  exit(1);
}

foreach ($candidatos as [$ruta, $archivo, $tam]) {
  if (!$aplicar) {
    echo "  [SE BORRARÍA] $ruta (" . round($tam / 1024) . " KB)\n";
    continue;
  }
  $ok = @unlink($archivo);
  if (model_media_type($ruta) === 'imagen') {
    @unlink(watermark_cache_file($ruta));
  }
  echo ($ok ? '  [BORRADO]    ' : '  [ERROR]      ') . $ruta . "\n";
}
if (!$aplicar && $candidatos) {
  echo "Para borrarlos: php sql/limpiar_subidas.php --aplicar\n";
}
