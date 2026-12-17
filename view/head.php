<?php
require_once __DIR__ . '/../config/app.php';

$currentPage = basename($_SERVER['SCRIPT_NAME']);
$lang = current_lang();
$pageTitle = isset($pageTitle) ? t($pageTitle) . ' | Divinas VIP' : 'Divinas VIP | ' . t('Acompañantes en Bogotá');
$pageDescription = t($pageDescription ?? 'Divinas VIP: acompañantes, atención a parejas y despedidas de soltero en Bogotá. Fotos reales, discreción y servicio a domicilio.');

/** Devuelve "active" si la página actual está en la lista. */
function nav_active(...$pages)
{
  global $currentPage;
  return in_array($currentPage, $pages, true) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="theme-color" content="#0b0b0e">
  <meta name="rating" content="adult">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" href="assets/images/favicon.ico">
  <?php foreach (array_keys(LANGS) as $code): ?>
    <link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e(lang_url($code, true)) ?>">
  <?php endforeach; ?>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
  <script nonce="<?= e(csp_nonce()) ?>">
    window.APP = {
      whatsapp: <?= json_encode(WHATSAPP_NUMBER) ?>,
      isAdmin: <?= is_admin() ? 'true' : 'false' ?>,
      lang: <?= json_encode($lang) ?>
    };
    window.I18N = <?= json_encode((object) translations(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  </script>
  <script src="<?= asset('assets/js/const.js') ?>"></script>
</head>
<body>

<nav class="navbar navbar-expand-lg site-nav">
  <div class="container">
    <a class="navbar-brand" href="inicio.php" aria-label="Divinas VIP - <?= te('Inicio') ?>">
      <img src="assets/images/logo.png" alt="Divinas VIP">
    </a>

    <div class="d-flex align-items-center gap-2 order-lg-last ms-auto ms-lg-3">
      <div class="lang-switch" role="group" aria-label="Idioma / Language">
        <?php foreach (LANGS as $code => $nombre): ?>
          <a href="<?= e(lang_url($code)) ?>" class="<?= $code === $lang ? 'active' : '' ?>" hreflang="<?= e($code) ?>" lang="<?= e($code) ?>"
             title="<?= e($nombre) ?>" <?= $code === $lang ? 'aria-current="true"' : '' ?>><?= strtoupper($code) ?></a>
        <?php endforeach; ?>
      </div>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="<?= te('Abrir menú') ?>">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
        <li class="nav-item"><a class="nav-link <?= nav_active('inicio.php') ?>" href="inicio.php"><?= te('Inicio') ?></a></li>
        <li class="nav-item"><a class="nav-link <?= nav_active('models.php') ?>" href="models.php"><?= te('Modelos') ?></a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle <?= nav_active('parejas.php', 'despedida.php') ?>" href="#" id="navServicios" role="button" data-bs-toggle="dropdown" aria-expanded="false"><?= te('Servicios') ?></a>
          <ul class="dropdown-menu" aria-labelledby="navServicios">
            <li><a class="dropdown-item" href="models.php"><?= te('Acompañantes') ?></a></li>
            <li><a class="dropdown-item <?= nav_active('parejas.php') ?>" href="parejas.php"><?= te('Atención a parejas') ?></a></li>
            <li><a class="dropdown-item <?= nav_active('despedida.php') ?>" href="despedida.php"><?= te('Despedidas de soltero') ?></a></li>
          </ul>
        </li>
        <li class="nav-item"><a class="nav-link <?= nav_active('contactus.php') ?>" href="contactus.php"><?= te('Contáctanos') ?></a></li>
        <?php if (is_admin()): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle <?= nav_active('adminModels.php', 'adminServices.php', 'adminUsers.php', 'adminSexShop.php') ?>" href="#" id="navAdmin" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-shield-lock me-1"></i><?= te('Administrar') ?>
            </a>
            <ul class="dropdown-menu" aria-labelledby="navAdmin">
              <li><a class="dropdown-item <?= nav_active('adminModels.php') ?>" href="adminModels.php"><i class="bi bi-people me-2"></i><?= te('Modelos') ?></a></li>
              <li><a class="dropdown-item <?= nav_active('adminServices.php') ?>" href="adminServices.php"><i class="bi bi-grid me-2"></i><?= te('Servicios') ?></a></li>
              <li><a class="dropdown-item <?= nav_active('adminUsers.php') ?>" href="adminUsers.php"><i class="bi bi-person-gear me-2"></i><?= te('Usuarios') ?></a></li>
              <li><a class="dropdown-item <?= nav_active('adminSexShop.php') ?>" href="adminSexShop.php"><i class="bi bi-bag me-2"></i>Sex Shop</a></li>
            </ul>
          </li>
        <?php endif; ?>
      </ul>

      <div class="nav-actions d-flex flex-wrap align-items-center gap-2">
        <?php if (current_user()): ?>
          <span class="user-chip"><i class="bi bi-person-circle me-1"></i><?= e(current_user()) ?></span>
          <form action="../controllers/logout.php" method="post" class="d-inline m-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-ghost btn-sm"><i class="bi bi-box-arrow-right me-1"></i><?= te('Salir') ?></button>
          </form>
        <?php else: ?>
          <a class="btn btn-ghost btn-sm" href="registro.php"><?= te('Ingresar') ?></a>
          <a class="btn btn-gold btn-sm" href="workus.php"><?= te('Trabaja con nosotras') ?></a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<main>
