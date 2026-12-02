<?php
require_once __DIR__ . '/conectApi.php';

// Enviar un comentario desde "Contáctanos" (público)
if (isset($_GET['insertar'])) {
  require_post();
  $data = json_input();
  $nombre = str_field($data, 'nombre', 80);
  $correo = filter_var(str_field($data, 'correo', 120), FILTER_VALIDATE_EMAIL) ?: '';
  $comentario = str_field($data, 'comentario', 2000);

  if ($nombre === '' || $correo === '' || $comentario === '') {
    json_out(['success' => 0, 'error' => t('Completa nombre, un correo válido y tu mensaje')], 422);
  }
  if (too_many_attempts('contacto', 5, 600)) {
    json_out(['success' => 0, 'error' => t('Has enviado varios mensajes seguidos. Espera unos minutos.')], 429);
  }
  if (!verify_captcha($data['captcha'] ?? '')) {
    json_out(['success' => 0, 'error' => t('No pudimos verificar que no eres un robot. Inténtalo de nuevo.')], 422);
  }
  record_attempt('contacto');
  $stmt = $conexionBD->prepare('INSERT INTO comentarios (nombre, correo, comentarios) VALUES (?, ?, ?)');
  $stmt->bind_param('sss', $nombre, $correo, $comentario);
  $stmt->execute();
  json_out(['success' => 1]);
}

// Leer o borrar comentarios es solo para administradores
require_admin_api();

if (isset($_GET['consultar'])) {
  $id = (int) $_GET['consultar'];
  $stmt = $conexionBD->prepare('SELECT * FROM comentarios WHERE idComentarios = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $row ? json_out($row) : json_out(['success' => 0, 'error' => t('Comentario no encontrado')], 404);
}

if (isset($_GET['borrar'])) {
  require_post();
  $id = (int) $_GET['borrar'];
  $stmt = $conexionBD->prepare('DELETE FROM comentarios WHERE idComentarios = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  json_out(['success' => 1]);
}

$rows = $conexionBD->query('SELECT * FROM comentarios ORDER BY idComentarios DESC')->fetch_all(MYSQLI_ASSOC);
json_out($rows);
