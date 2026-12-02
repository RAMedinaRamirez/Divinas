<?php
require_once __DIR__ . '/conectApi.php';

// Municipios de un departamento: municipios.php?departamento=ID
if (isset($_GET['departamento'])) {
  $id = (int) $_GET['departamento'];
  $stmt = $conexionBD->prepare('SELECT * FROM municipios WHERE departamento_id = ? ORDER BY municipio');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  json_out($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
}

// Un municipio: municipios.php?consultar=ID
if (isset($_GET['consultar'])) {
  $id = (int) $_GET['consultar'];
  $stmt = $conexionBD->prepare('SELECT * FROM municipios WHERE id_municipio = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $row ? json_out($row) : json_out(['success' => 0, 'error' => 'Municipio no encontrado'], 404);
}

json_out($conexionBD->query('SELECT * FROM municipios ORDER BY municipio')->fetch_all(MYSQLI_ASSOC));
