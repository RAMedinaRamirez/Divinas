<?php
require_once __DIR__ . '/../config/app.php';

// Solo por POST y con el token CSRF: un enlace o una imagen de otro sitio no puede cerrar la sesión
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
  end_user_session();
}

header('Location: ../view/inicio.php');
exit();
