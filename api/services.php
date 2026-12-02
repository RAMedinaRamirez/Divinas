<?php
require_once __DIR__ . '/conectApi.php';

// Las imágenes se guardan en view/assets/images/service y en la BD solo el nombre del archivo

if (isset($_GET['consultar'])) {
  $id = (int) $_GET['consultar'];
  $stmt = $conexionBD->prepare('SELECT * FROM servicios WHERE id = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $row ? json_out($row) : json_out(['success' => 0, 'error' => t('Servicio no encontrado')], 404);
}

/** Lee los campos del formulario (multipart/form-data). */
function read_service()
{
  $data = [
    'titulo'      => str_field($_POST, 'titulo', 120),
    'linkService' => str_field($_POST, 'linkService', 255),
    'descripcion' => str_field($_POST, 'descripcion', 2000),
    // Versión en inglés (opcional)
    'titulo_en'      => str_field($_POST, 'titulo_en', 120),
    'descripcion_en' => str_field($_POST, 'descripcion_en', 2000),
  ];
  if ($data['titulo'] === '' || $data['descripcion'] === '') {
    json_out(['success' => 0, 'error' => t('Título y descripción son obligatorios')], 422);
  }
  // Solo enlaces internos (p. ej. "models.php") o http(s); nada de "javascript:"
  if ($data['linkService'] !== '' && !preg_match('#^(https?://|[A-Za-z0-9_./-]+(\?[^"\'<>\s]*)?$)#', $data['linkService'])) {
    json_out(['success' => 0, 'error' => t('El enlace no es válido')], 422);
  }
  return $data;
}

function read_service_image($required)
{
  if (empty($_FILES['imagen']) || $_FILES['imagen']['error'] === UPLOAD_ERR_NO_FILE) {
    if ($required) {
      json_out(['success' => 0, 'error' => t('La imagen es obligatoria')], 422);
    }
    return null;
  }
  try {
    return save_uploaded_image($_FILES['imagen'], 'service');
  } catch (RuntimeException $e) {
    json_out(['success' => 0, 'error' => $e->getMessage()], 422);
  }
}

if (isset($_GET['insertar'])) {
  require_post();
  require_admin_api();
  $d = read_service();
  $imagen = read_service_image(true);
  $stmt = $conexionBD->prepare('INSERT INTO servicios (titulo, linkService, descripcion, imagen, titulo_en, descripcion_en) VALUES (?, ?, ?, ?, ?, ?)');
  $stmt->bind_param('ssssss', $d['titulo'], $d['linkService'], $d['descripcion'], $imagen, $d['titulo_en'], $d['descripcion_en']);
  $stmt->execute();
  json_out(['success' => 1]);
}

if (isset($_GET['actualizar'])) {
  require_post();
  require_admin_api();
  $id = (int) $_GET['actualizar'];
  $d = read_service();
  $imagen = read_service_image(false);
  if ($imagen !== null) {
    $stmt = $conexionBD->prepare('UPDATE servicios SET titulo = ?, linkService = ?, descripcion = ?, imagen = ?, titulo_en = ?, descripcion_en = ? WHERE id = ?');
    $stmt->bind_param('ssssssi', $d['titulo'], $d['linkService'], $d['descripcion'], $imagen, $d['titulo_en'], $d['descripcion_en'], $id);
  } else {
    $stmt = $conexionBD->prepare('UPDATE servicios SET titulo = ?, linkService = ?, descripcion = ?, titulo_en = ?, descripcion_en = ? WHERE id = ?');
    $stmt->bind_param('sssssi', $d['titulo'], $d['linkService'], $d['descripcion'], $d['titulo_en'], $d['descripcion_en'], $id);
  }
  $stmt->execute();
  json_out(['success' => 1]);
}

if (isset($_GET['borrar'])) {
  require_post();
  require_admin_api();
  $id = (int) $_GET['borrar'];
  $stmt = $conexionBD->prepare('DELETE FROM servicios WHERE id = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  json_out(['success' => 1]);
}

$rows = $conexionBD->query('SELECT * FROM servicios ORDER BY id')->fetch_all(MYSQLI_ASSOC);
json_out($rows);
