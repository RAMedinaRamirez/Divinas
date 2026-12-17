<?php
require_once __DIR__ . '/conectApi.php';

function email_taken($conexionBD, $correo, $exceptId = 0)
{
  $stmt = $conexionBD->prepare('SELECT idusuario FROM usuarios WHERE correo = ? AND idusuario <> ? LIMIT 1');
  $stmt->bind_param('si', $correo, $exceptId);
  $stmt->execute();
  return (bool) $stmt->get_result()->fetch_assoc();
}

const ROLES = ['usuario', 'admin'];

/** Rol enviado desde el panel; solo un administrador puede asignarlo. */
function read_rol(array $data)
{
  $rol = $data['rol'] ?? 'usuario';
  return (is_admin() && in_array($rol, ROLES, true)) ? $rol : 'usuario';
}

// Registro público de usuarios (o alta desde el panel por un administrador)
if (isset($_GET['insertar'])) {
  require_post();
  if (!is_admin() && too_many_attempts('registro_usuario', 5, 3600)) {
    json_out(['success' => 0, 'error' => t('Demasiados registros desde tu conexión. Inténtalo más tarde.')], 429);
  }
  $data = json_input();
  $nombre = str_field($data, 'nombre', 80);
  $correo = filter_var(str_field($data, 'correo', 120), FILTER_VALIDATE_EMAIL) ?: '';
  $telefono = str_field($data, 'telefono', 30);
  $password = isset($data['password']) && is_string($data['password']) ? $data['password'] : '';

  if ($nombre === '' || $correo === '') {
    json_out(['success' => 0, 'error' => t('Nombre y correo válidos son obligatorios')], 422);
  }
  if (strlen($password) < 8) {
    json_out(['success' => 0, 'error' => t('La contraseña debe tener al menos 8 caracteres')], 422);
  }
  // El alta desde el panel de administración no necesita captcha
  if (!is_admin() && !verify_captcha($data['captcha'] ?? '')) {
    json_out(['success' => 0, 'error' => t('No pudimos verificar que no eres un robot. Inténtalo de nuevo.')], 422);
  }
  if (email_taken($conexionBD, $correo)) {
    json_out(['success' => 0, 'error' => t('Ya existe una cuenta con ese correo')], 409);
  }

  $rol = read_rol($data); // un registro público siempre queda como 'usuario'
  $hash = password_hash($password, PASSWORD_DEFAULT);
  $stmt = $conexionBD->prepare('INSERT INTO usuarios (nombre, correo, telefono, password, rol) VALUES (?, ?, ?, ?, ?)');
  $stmt->bind_param('sssss', $nombre, $correo, $telefono, $hash, $rol);
  try {
    $stmt->execute();
  } catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) { // correo duplicado (índice único)
      json_out(['success' => 0, 'error' => t('Ya existe una cuenta con ese correo')], 409);
    }
    throw $e;
  }
  if (!is_admin()) {
    record_attempt('registro_usuario');
  }
  json_out(['success' => 1]);
}

// Todo lo demás es solo para administradores
require_admin_api();

if (isset($_GET['consultar'])) {
  $id = (int) $_GET['consultar'];
  $stmt = $conexionBD->prepare('SELECT idusuario, nombre, correo, telefono, rol FROM usuarios WHERE idusuario = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $row ? json_out($row) : json_out(['success' => 0, 'error' => t('Usuario no encontrado')], 404);
}

if (isset($_GET['actualizar'])) {
  require_post();
  $data = json_input();
  $id = (int) $_GET['actualizar'];
  $nombre = str_field($data, 'nombre', 80);
  $correo = filter_var(str_field($data, 'correo', 120), FILTER_VALIDATE_EMAIL) ?: '';
  $telefono = str_field($data, 'telefono', 30);
  $password = isset($data['password']) && is_string($data['password']) ? $data['password'] : '';

  if ($nombre === '' || $correo === '') {
    json_out(['success' => 0, 'error' => t('Nombre y correo válidos son obligatorios')], 422);
  }
  if (email_taken($conexionBD, $correo, $id)) {
    json_out(['success' => 0, 'error' => t('Ya existe otra cuenta con ese correo')], 409);
  }
  $rol = read_rol($data);
  if ($id === (int) ($_SESSION['idusuario'] ?? 0) && $rol !== 'admin') {
    json_out(['success' => 0, 'error' => t('No puedes quitarte a ti mismo el rol de administrador')], 422);
  }

  // La contraseña solo se cambia si se escribió una nueva
  if ($password !== '') {
    if (strlen($password) < 8) {
      json_out(['success' => 0, 'error' => t('La contraseña debe tener al menos 8 caracteres')], 422);
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conexionBD->prepare('UPDATE usuarios SET nombre = ?, correo = ?, telefono = ?, rol = ?, password = ? WHERE idusuario = ?');
    $stmt->bind_param('sssssi', $nombre, $correo, $telefono, $rol, $hash, $id);
  } else {
    $stmt = $conexionBD->prepare('UPDATE usuarios SET nombre = ?, correo = ?, telefono = ?, rol = ? WHERE idusuario = ?');
    $stmt->bind_param('ssssi', $nombre, $correo, $telefono, $rol, $id);
  }
  try {
    $stmt->execute();
  } catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
      json_out(['success' => 0, 'error' => t('Ya existe otra cuenta con ese correo')], 409);
    }
    throw $e;
  }
  // Un cambio de contraseña cierra las demás sesiones de ese usuario (su huella deja de coincidir).
  // Si el administrador cambió la suya, su sesión actual sigue abierta.
  if ($password !== '' && $id === (int) ($_SESSION['idusuario'] ?? 0)) {
    $_SESSION['pwd_fp'] = password_fingerprint($hash);
  }
  json_out(['success' => 1]);
}

if (isset($_GET['borrar'])) {
  require_post();
  $id = (int) $_GET['borrar'];
  if ($id === (int) ($_SESSION['idusuario'] ?? 0)) {
    json_out(['success' => 0, 'error' => t('No puedes borrar tu propio usuario')], 422);
  }
  $stmt = $conexionBD->prepare('DELETE FROM usuarios WHERE idusuario = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  json_out(['success' => 1]);
}

$rows = $conexionBD->query('SELECT idusuario, nombre, correo, telefono, rol FROM usuarios ORDER BY idusuario DESC')
  ->fetch_all(MYSQLI_ASSOC);
json_out($rows);
