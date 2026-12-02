<?php
require_once __DIR__ . '/../config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ../view/registro.php');
  exit();
}

function volver($error)
{
  header('Location: ../view/registro.php?error=' . $error);
  exit();
}

$correo = filter_var(trim($_POST['correolg'] ?? ''), FILTER_VALIDATE_EMAIL);
$password = $_POST['passwordlg'] ?? '';

try {
  // Freno contra fuerza bruta: máximo 5 intentos fallidos cada 10 minutos por IP
  if (too_many_attempts('login', 5, 600)) {
    volver('bloqueado');
  }
  if (!verify_captcha($_POST['cf-turnstile-response'] ?? '')) {
    volver('captcha');
  }

  if ($correo && $password !== '') {
    $db = db();
    $stmt = $db->prepare('SELECT idusuario, correo, password FROM usuarios WHERE correo = ? LIMIT 1');
    $stmt->bind_param('s', $correo);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    $valida = false;
    $rehash = false;
    if ($user) {
      if (password_verify($password, $user['password'])) {
        $valida = true;
        $rehash = password_needs_rehash($user['password'], PASSWORD_DEFAULT);
      } elseif (strlen($user['password']) === 32 && hash_equals(strtolower($user['password']), md5($password))) {
        // Cuenta antigua con hash MD5: se acepta una última vez y se migra a bcrypt
        $valida = true;
        $rehash = true;
      }
    }

    if ($valida) {
      if ($rehash) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $id = (int) $user['idusuario'];
        $up = $db->prepare('UPDATE usuarios SET password = ? WHERE idusuario = ?');
        $up->bind_param('si', $hash, $id);
        $up->execute();
      }
      session_regenerate_id(true); // evita la fijación de sesión
      clear_attempts('login');
      $_SESSION['user'] = $user['correo'];
      $_SESSION['status'] = 'loggeado';
      $_SESSION['idusuario'] = (int) $user['idusuario'];
      header('Location: ../view/inicio.php');
      exit();
    }
  }

  record_attempt('login');
  volver('credenciales');
} catch (Throwable $e) {
  // Nunca mostrar el detalle (podría incluir datos de conexión); queda en el log
  logError('login: ' . get_class($e) . ': ' . $e->getMessage());
  volver('servidor');
}
