<?php
require_once __DIR__ . '/conectApi.php';

// --- Definición de campos ------------------------------------------------

// Datos de texto libre (columna => longitud máxima)
const MODEL_TEXT_FIELDS = [
  'firstNameModel' => 60, 'secondNameModel' => 60, 'firstLastNameModel' => 60, 'secondLastNameModel' => 60,
  'birthday' => 10, 'telefono' => 30, 'correo' => 120, 'sexo' => 20, 'pais' => 60,
  'departamento' => 80, 'municipio' => 80, 'localidad' => 80, 'documentType' => 10, 'document' => 20,
  'estatura' => 20, 'peso' => 20, 'contextura' => 30, 'colorPiel' => 30, 'tallaPantalon' => 20,
  'tallaBrasier' => 20, 'tipoBusto' => 30, 'colorCabello' => 30, 'largoCabello' => 30,
  'formaCabello' => 30, 'colorOjos' => 30, 'velloPubico' => 30, 'tatuajes' => 30, 'perforaciones' => 5,
  'perfil' => 3000,
];

// Servicios Sí/No
const MODEL_SERVICE_FIELDS = [
  'besos', 'anal', 'posicion', 'cif', 'cim', 'handjob', 'groupSex', 'masaje', 'striptease',
  'garganta', 'oralNatural', 'atencionMujeres', 'atencionParejas', 'besoNegro',
];

// 12 fotos (imagen1 es la portada) y 3 videos
const MODEL_IMAGE_FIELDS = [
  'imagen0', 'imagen1', 'imagen2', 'imagen3', 'imagen4', 'imagen5',
  'imagen6', 'imagen7', 'imagen8', 'imagen9', 'imagen10', 'imagen11',
];
const MODEL_VIDEO_FIELDS = ['video0', 'video1', 'video2'];

// Lo único que ve un visitante (nada de documento, teléfono, correo ni nombres reales)
const MODEL_PUBLIC_FIELDS = [
  'idModel', 'name', 'money', 'municipio', 'pais', 'estatura', 'contextura', 'colorPiel',
  'tallaBrasier', 'tallaPantalon', 'tipoBusto', 'colorCabello', 'largoCabello', 'formaCabello',
  'colorOjos', 'tatuajes', 'perforaciones', 'perfil',
];

/**
 * Edad que se muestra en el sitio (la real solo la ve el administrador):
 * 34 o más: -7 · de 28 a 33: -5 · de 24 a 27: -3 · menos de 24: sin cambio.
 */
function edad_publicada($edad)
{
  if ($edad === null) {
    return null;
  }
  if ($edad >= 34) {
    return $edad - 7;
  }
  if ($edad >= 28) {
    return $edad - 5;
  }
  if ($edad >= 24) {
    return $edad - 3;
  }
  return $edad;
}

/** Deja solo los campos públicos y cambia la fecha de nacimiento por la edad publicada. */
function public_model(array $row)
{
  $fields = array_merge(MODEL_PUBLIC_FIELDS, MODEL_SERVICE_FIELDS, MODEL_IMAGE_FIELDS, MODEL_VIDEO_FIELDS);
  $out = array_intersect_key($row, array_flip($fields));
  $out['edad'] = edad_publicada(calcular_edad($row['birthday'] ?? ''));
  return $out;
}

/** Rutas de fotos y videos guardadas en una fila de la tabla modelos. */
function model_media(array $row)
{
  $rutas = [];
  foreach (array_merge(MODEL_IMAGE_FIELDS, MODEL_VIDEO_FIELDS) as $f) {
    $v = trim((string) ($row[$f] ?? ''));
    if ($v !== '' && $v !== 'n/a') {
      $rutas[] = $v;
    }
  }
  return array_values(array_unique($rutas));
}

/** Borra del disco los archivos que ya no usa ninguna modelo. */
function delete_unused_media(mysqli $db, array $rutas)
{
  if (!$rutas) {
    return;
  }
  $cols = array_merge(MODEL_IMAGE_FIELDS, MODEL_VIDEO_FIELDS);
  $where = implode(' OR ', array_map(function ($c) { return "`$c` = ?"; }, $cols));
  $stmt = $db->prepare("SELECT COUNT(*) FROM modelos WHERE $where");
  foreach ($rutas as $ruta) {
    $params = array_fill(0, count($cols), $ruta);
    $stmt->bind_param(str_repeat('s', count($cols)), ...$params);
    $stmt->execute();
    if ((int) $stmt->get_result()->fetch_row()[0] === 0) {
      delete_model_media($ruta);
    }
  }
}

/** ¿Existe en el servidor el archivo de esta ruta guardada en la BD? */
function media_exists($ruta)
{
  if (model_media_files($ruta)) {
    return true;
  }
  // Rutas antiguas con otro formato: solo cuentan si el archivo está dentro de view/
  $rel = ltrim(preg_replace('#^\./#', '', $ruta), '/');
  return !valid_model_media($ruta, model_media_type($ruta)) && strpos($rel, '..') === false
    && is_file(__DIR__ . '/../view/' . $rel);
}

/**
 * Quita de la BD las fotos y videos cuyo archivo ya no existe en el servidor y reordena
 * las fotos sin huecos (la primera que quede pasa a ser la portada, imagen1).
 * Actualiza $row y devuelve cuántas referencias quitó.
 * No hace nada si la carpeta de archivos no está disponible (para no vaciarlo todo por un error).
 */
function prune_missing_media(mysqli $db, array &$row)
{
  if (!is_dir(UPLOADS_DIR) || empty($row['idModel'])) {
    return 0;
  }
  $quitadas = 0;
  $filtrar = function (array $campos) use ($row, &$quitadas) {
    $ok = [];
    foreach ($campos as $f) {
      $v = trim((string) ($row[$f] ?? ''));
      if ($v === '' || $v === 'n/a' || in_array($v, $ok, true)) {
        continue;
      }
      if (media_exists($v)) {
        $ok[] = $v;
      } else {
        $quitadas++;
      }
    }
    return $ok;
  };
  // Orden en que se muestran las fotos: imagen1 (portada), imagen0, imagen2..imagen11
  $ordenFotos = array_merge(['imagen1', 'imagen0'], array_slice(MODEL_IMAGE_FIELDS, 2));
  $fotos = $filtrar($ordenFotos);
  $videos = $filtrar(MODEL_VIDEO_FIELDS);
  if (!$quitadas) {
    return 0;
  }
  $nuevos = [];
  foreach ($ordenFotos as $i => $f) {
    $nuevos[$f] = $fotos[$i] ?? '';
  }
  foreach (MODEL_VIDEO_FIELDS as $i => $f) {
    $nuevos[$f] = $videos[$i] ?? '';
  }
  $set = implode(', ', array_map(function ($c) { return "`$c` = ?"; }, array_keys($nuevos)));
  $params = array_values($nuevos);
  $params[] = (int) $row['idModel'];
  $stmt = $db->prepare("UPDATE modelos SET $set WHERE idModel = ?");
  $stmt->bind_param(str_repeat('s', count($nuevos)) . 'i', ...$params);
  $stmt->execute();
  $row = array_merge($row, $nuevos);
  return $quitadas;
}

/**
 * Recoge y valida los datos del cuerpo JSON.
 * $existentes: rutas que la modelo ya tenía guardadas (el admin puede conservarlas aunque sean antiguas).
 */
function read_model_data(array $data, $publicForm, array $existentes = [])
{
  $values = [];
  foreach (MODEL_TEXT_FIELDS as $field => $max) {
    $values[$field] = str_field($data, $field, $max);
  }
  foreach (MODEL_SERVICE_FIELDS as $field) {
    $values[$field] = yes_no($data, $field);
  }
  // Fotos y videos: solo rutas subidas con uploadimages.php. En el registro público,
  // además, solo las subidas en esta misma sesión (nadie puede usar fotos ajenas).
  $media = ['imagen' => MODEL_IMAGE_FIELDS, 'video' => MODEL_VIDEO_FIELDS];
  foreach ($media as $tipo => $campos) {
    foreach ($campos as $field) {
      $v = str_field($data, $field, 255);
      $values[$field] = $v;
      if ($v === '' || in_array($v, $existentes, true)) {
        continue;
      }
      if (!valid_model_media($v, $tipo) || ($publicForm && !in_array($v, session_uploads(), true))) {
        json_out(['success' => 0, 'error' => t($tipo === 'video' ? 'Video no válido' : 'Imagen no válida')], 422);
      }
    }
  }

  if ($values['correo'] !== '' && !filter_var($values['correo'], FILTER_VALIDATE_EMAIL)) {
    json_out(['success' => 0, 'error' => t('El correo no es válido')], 422);
  }
  if (!in_array($values['perforaciones'], ['', 'Si', 'No'], true)) {
    $values['perforaciones'] = '';
  }

  if ($publicForm) {
    foreach (['firstNameModel' => 'El nombre', 'telefono' => 'El teléfono', 'correo' => 'El correo'] as $f => $label) {
      if ($values[$f] === '') {
        json_out(['success' => 0, 'error' => t('{campo} es obligatorio', ['{campo}' => t($label)])], 422);
      }
    }
    $edad = calcular_edad($values['birthday']);
    if ($edad === null) {
      json_out(['success' => 0, 'error' => t('La fecha de nacimiento no es válida')], 422);
    }
    if ($edad < EDAD_MINIMA) {
      json_out(['success' => 0, 'error' => t('Debes ser mayor de {edad} años para registrarte', ['{edad}' => EDAD_MINIMA])], 422);
    }
  } elseif ($values['birthday'] !== '' && calcular_edad($values['birthday']) === null) {
    json_out(['success' => 0, 'error' => t('La fecha de nacimiento no es válida')], 422);
  }
  // La columna es DATE: vacía se guarda como NULL
  if ($values['birthday'] === '') {
    $values['birthday'] = null;
  }
  // El documento de identidad se guarda cifrado (AES-256-GCM)
  $values['document'] = encrypt_field($values['document']);
  return $values;
}

function bind_types(array $values)
{
  $types = '';
  foreach ($values as $v) {
    $types .= is_int($v) ? 'i' : 's';
  }
  return $types;
}

// --- Rutas ---------------------------------------------------------------

// Consultar una modelo
if (isset($_GET['consultar'])) {
  $id = (int) $_GET['consultar'];
  $sql = is_admin()
    ? 'SELECT * FROM modelos WHERE idModel = ?'
    : 'SELECT * FROM modelos WHERE idModel = ? AND activo = 1';
  $stmt = $conexionBD->prepare($sql);
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  if (!$row) {
    json_out(['success' => 0, 'error' => t('Modelo no encontrada')], 404);
  }
  prune_missing_media($conexionBD, $row);
  if (is_admin()) {
    $row['document'] = decrypt_field($row['document']);
    json_out($row);
  }
  json_out(public_model($row));
}

// Registro público desde "Trabaja con nosotros" (queda inactiva hasta que el admin la apruebe)
if (isset($_GET['insertar'])) {
  require_post();
  if (too_many_attempts('registro_modelo', 5, 3600)) {
    json_out(['success' => 0, 'error' => t('Has enviado demasiados registros. Inténtalo más tarde.')], 429);
  }
  $data = json_input();
  // Ley 1581 de 2012: autorización expresa para tratar datos personales
  if (empty($data['autorizaDatos'])) {
    json_out(['success' => 0, 'error' => t('Debes aceptar la política de tratamiento de datos')], 422);
  }
  $values = read_model_data($data, true);
  if (!verify_captcha($data['captcha'] ?? '')) {
    json_out(['success' => 0, 'error' => t('No pudimos verificar que no eres un robot. Inténtalo de nuevo.')], 422);
  }
  // Nombre artístico y tarifa sugeridos por la modelo; el admin los revisa antes de publicar
  $nombreArtistico = str_field($data, 'name', 60);
  if ($nombreArtistico === '') {
    json_out(['success' => 0, 'error' => t('{campo} es obligatorio', ['{campo}' => t('El nombre artístico')])], 422);
  }
  $tarifa = min(100000000, max(0, (int) ($data['money'] ?? 0)));
  $values = array_merge(['activo' => 0, 'money' => $tarifa, 'name' => $nombreArtistico, 'autorizaDatos' => date('Y-m-d H:i:s')], $values);
  record_attempt('registro_modelo');

  $cols = array_keys($values);
  $sql = 'INSERT INTO modelos (`' . implode('`,`', $cols) . '`) VALUES (' . rtrim(str_repeat('?,', count($cols)), ',') . ')';
  $stmt = $conexionBD->prepare($sql);
  $params = array_values($values);
  $stmt->bind_param(bind_types($params), ...$params);
  $stmt->execute();
  // Ya forman parte del perfil: dejan de poder borrarse desde el formulario
  array_map('forget_upload', model_media($values));
  json_out(['success' => 1, 'id' => $conexionBD->insert_id]);
}

// A partir de aquí todo es solo para administradores
if (isset($_GET['actualizar'])) {
  require_post();
  require_admin_api();
  $data = json_input();
  $id = (int) $_GET['actualizar'];
  $stmt = $conexionBD->prepare('SELECT * FROM modelos WHERE idModel = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $actual = $stmt->get_result()->fetch_assoc();
  if (!$actual) {
    json_out(['success' => 0, 'error' => t('Modelo no encontrada')], 404);
  }
  $antes = model_media($actual);
  $values = read_model_data($data, false, $antes);
  $values = array_merge([
    'activo' => !empty($data['activo']) ? 1 : 0,
    'money'  => max(0, (int) ($data['money'] ?? 0)),
    'name'   => str_field($data, 'name', 60),
  ], $values);

  $set = implode(', ', array_map(function ($c) { return "`$c` = ?"; }, array_keys($values)));
  $stmt = $conexionBD->prepare("UPDATE modelos SET $set WHERE idModel = ?");
  $params = array_values($values);
  $params[] = $id;
  $stmt->bind_param(bind_types($params), ...$params);
  $stmt->execute();
  // Las fotos y videos que el admin quitó se borran del disco
  delete_unused_media($conexionBD, array_diff($antes, model_media($values)));
  array_map('forget_upload', model_media($values));
  json_out(['success' => 1]);
}

if (isset($_GET['activar'])) {
  require_post();
  require_admin_api();
  $data = json_input();
  $id = (int) $_GET['activar'];
  $activo = !empty($data['activo']) ? 1 : 0;
  $stmt = $conexionBD->prepare('UPDATE modelos SET activo = ? WHERE idModel = ?');
  $stmt->bind_param('ii', $activo, $id);
  $stmt->execute();
  json_out(['success' => 1, 'activo' => $activo]);
}

if (isset($_GET['borrar'])) {
  require_post();
  require_admin_api();
  $id = (int) $_GET['borrar'];
  $stmt = $conexionBD->prepare('SELECT * FROM modelos WHERE idModel = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $fila = $stmt->get_result()->fetch_assoc();
  $stmt = $conexionBD->prepare('DELETE FROM modelos WHERE idModel = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  // Sus fotos y videos se borran del disco (si ninguna otra modelo los usa)
  if ($fila) {
    delete_unused_media($conexionBD, model_media($fila));
  }
  json_out(['success' => 1]);
}

// Listado completo para el panel de administración
if (isset($_GET['admin'])) {
  require_admin_api();
  $rows = $conexionBD->query('SELECT * FROM modelos ORDER BY idModel DESC')->fetch_all(MYSQLI_ASSOC);
  $lista = [];
  foreach ($rows as $row) {
    prune_missing_media($conexionBD, $row);   // limpia también las inactivas
    $lista[] = array_intersect_key($row, array_flip(['idModel', 'name', 'money', 'municipio', 'activo']));
  }
  json_out($lista);
}

// Listado público: solo modelos activas y solo datos públicos
$rows = $conexionBD->query('SELECT * FROM modelos WHERE activo = 1 ORDER BY idModel DESC')->fetch_all(MYSQLI_ASSOC);
foreach ($rows as &$row) {
  prune_missing_media($conexionBD, $row);
}
unset($row);
json_out(array_map('public_model', $rows));
