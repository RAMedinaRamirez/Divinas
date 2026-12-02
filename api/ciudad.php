<?php
require_once __DIR__ . '/conectApi.php';

if (!isset($_GET['consultar'])) {
  json_out(['success' => 0, 'error' => 'Falta el parámetro consultar'], 400);
}
$id = (int) $_GET['consultar'];
$stmt = $conexionBD->prepare('SELECT * FROM municipios WHERE id_municipio = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$row ? json_out([$row]) : json_out(['success' => 0, 'error' => 'Municipio no encontrado'], 404);
