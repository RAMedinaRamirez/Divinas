<?php
http_response_code(403);
$pageTitle = 'Acceso denegado';
include_once 'head.php';
?>

<section class="section">
  <div class="container">
    <div class="glass-card mx-auto text-center p-5" style="max-width: 520px">
      <div class="feature-icon mx-auto" style="width:72px;height:72px;font-size:2rem"><i class="bi bi-shield-lock"></i></div>
      <h1 class="h2 mt-2"><?= te('Acceso denegado') ?></h1>
      <p class="text-muted-soft"><?= te('Esta sección es solo para administradores. Ingresa con una cuenta autorizada para continuar.') ?></p>
      <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center mt-4">
        <?php if (!current_user()): ?>
          <a class="btn btn-gold" href="registro.php"><?= te('Ingresar') ?></a>
        <?php endif; ?>
        <a class="btn btn-ghost" href="inicio.php"><?= te('Volver al inicio') ?></a>
      </div>
    </div>
  </div>
</section>

<?php include_once 'foot.php'; ?>
