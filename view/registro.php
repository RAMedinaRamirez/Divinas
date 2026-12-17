<?php
$pageTitle = 'Ingresar';
include_once 'head.php';

$errores = [
  'credenciales' => 'El correo o la contraseña no coinciden.',
  'bloqueado'    => 'Demasiados intentos fallidos. Espera unos minutos e inténtalo de nuevo.',
  'servidor'     => 'No pudimos iniciar sesión en este momento. Inténtalo más tarde.',
  'captcha'      => 'Completa la verificación anti-robots e inténtalo de nuevo.',
  'sesion'       => 'Tu sesión caducó. Recarga la página e inténtalo de nuevo.',
];
$error = $errores[$_GET['error'] ?? ''] ?? null;
?>

<section class="section">
  <div class="container">
    <div class="auth-wrapper">
      <div class="text-center mb-4">
        <img src="assets/images/logo_dorado.png" alt="Divinas VIP" style="width: 110px">
      </div>
      <div class="glass-card auth-card">
        <ul class="nav nav-pills nav-pills-gold nav-fill mb-4" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link active" id="login-tab" data-bs-toggle="pill" data-bs-target="#loginTab" type="button" role="tab" aria-controls="loginTab" aria-selected="true"><?= te('Ingresar') ?></button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link" id="register-tab" data-bs-toggle="pill" data-bs-target="#registerTab" type="button" role="tab" aria-controls="registerTab" aria-selected="false"><?= te('Crear cuenta') ?></button>
          </li>
        </ul>

        <div class="tab-content">
          <div class="tab-pane fade show active" id="loginTab" role="tabpanel" aria-labelledby="login-tab">
            <?php if ($error): ?>
              <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle me-2"></i><?= te($error) ?></div>
            <?php endif; ?>
            <form action="../controllers/login.php" method="post">
              <?= csrf_field() ?>
              <div class="mb-3">
                <label for="correolg" class="form-label"><?= te('Correo') ?></label>
                <input type="email" class="form-control" name="correolg" id="correolg" placeholder="<?= te('tucorreo@ejemplo.com') ?>" autocomplete="email" required autofocus>
              </div>
              <div class="mb-4">
                <label for="passwordlg" class="form-label"><?= te('Contraseña') ?></label>
                <input type="password" class="form-control" name="passwordlg" id="passwordlg" placeholder="••••••••" autocomplete="current-password" required>
              </div>
              <?= captcha_widget() ?>
              <button type="submit" class="btn btn-gold w-100"><?= te('Ingresar') ?></button>
              <p class="text-center text-muted-soft small mt-3 mb-0"><?= te('¿Aún no tienes cuenta?') ?> <a href="#" data-goto="register-tab"><?= te('Regístrate') ?></a></p>
            </form>
          </div>

          <div class="tab-pane fade" id="registerTab" role="tabpanel" aria-labelledby="register-tab">
            <form id="formRegistro" novalidate>
              <div class="mb-3">
                <label for="nombre" class="form-label"><?= te('Nombre') ?></label>
                <input type="text" class="form-control" id="nombre" placeholder="<?= te('Tu nombre') ?>" maxlength="80" autocomplete="name" required>
              </div>
              <div class="mb-3">
                <label for="correo" class="form-label"><?= te('Correo') ?></label>
                <input type="email" class="form-control" id="correo" placeholder="<?= te('tucorreo@ejemplo.com') ?>" maxlength="120" autocomplete="email" required>
              </div>
              <div class="mb-3">
                <label for="telefono" class="form-label"><?= te('Teléfono') ?> <span class="text-muted-soft"><?= te('(opcional)') ?></span></label>
                <input type="tel" class="form-control" id="telefono" placeholder="300 000 0000" maxlength="30" autocomplete="tel">
              </div>
              <div class="mb-4">
                <label for="password" class="form-label"><?= te('Contraseña') ?></label>
                <input type="password" class="form-control" id="password" placeholder="<?= te('Mínimo 8 caracteres') ?>" minlength="8" autocomplete="new-password" required>
              </div>
              <?= captcha_widget() ?>
              <button type="submit" class="btn btn-gold w-100"><?= te('Crear cuenta') ?></button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script src="<?= asset('assets/js/registro.js') ?>"></script>
<?php include_once 'foot.php'; ?>
