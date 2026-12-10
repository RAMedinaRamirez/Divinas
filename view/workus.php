<?php
$pageTitle = 'Trabaja con nosotras';
include_once 'head.php';
require_once __DIR__ . '/form_helpers.php';

$fechaMaxima = (new DateTime('today'))->modify('-' . EDAD_MINIMA . ' years')->format('Y-m-d');
$req = ' <span class="text-warning">*</span>';
$o = OPCIONES_MODELO;
?>

<header class="page-header">
  <div class="container">
    <span class="eyebrow"><?= te('Únete al equipo') ?></span>
    <h1 class="section-title"><?= te('Trabaja con') ?> <span class="text-gold"><?= te('nosotras') ?></span></h1>
    <p class="section-lead"><?= t('Llena tus datos; puedes dejar en blanco los campos que no consideres relevantes. Los marcados con {asterisco} son obligatorios. Tus datos personales nunca se publican.', ['{asterisco}' => '<span class="text-warning">*</span>']) ?></p>
  </div>
</header>

<section class="pb-5">
  <div class="container" style="max-width: 1080px">
    <form id="workusForm" novalidate>

      <div class="glass-card form-card">
        <h2 class="form-section-title"><i class="bi bi-person-vcard"></i><?= te('Información general') ?></h2>
        <div class="row g-3">
          <?php
          text_field('firstNameModel', te('Primer nombre') . $req, 'col-md-6 col-lg-3', 'text', 'maxlength="60" required autocomplete="given-name"');
          text_field('secondNameModel', te('Segundo nombre'), 'col-md-6 col-lg-3', 'text', 'maxlength="60"');
          text_field('firstLastNameModel', te('Primer apellido'), 'col-md-6 col-lg-3', 'text', 'maxlength="60" autocomplete="family-name"');
          text_field('secondLastNameModel', te('Segundo apellido'), 'col-md-6 col-lg-3', 'text', 'maxlength="60"');
          text_field('birthday', te('Fecha de nacimiento') . $req, 'col-md-6 col-lg-3', 'date', 'max="' . $fechaMaxima . '" required');
          text_field('telefono', te('Teléfono') . $req, 'col-md-6 col-lg-3', 'tel', 'maxlength="30" required autocomplete="tel"');
          text_field('correo', te('Correo') . $req, 'col-md-6 col-lg-3', 'email', 'maxlength="120" required autocomplete="email"');
          select_field('sexo', te('Sexo'), $o['sexo']);
          text_field('pais', te('País de nacimiento'), 'col-md-6 col-lg-3', 'text', 'maxlength="60"');
          ?>
          <div class="col-md-6 col-lg-3">
            <label for="departamento" class="form-label"><?= te('Departamento de residencia') ?></label>
            <select class="form-select" id="departamento"><option value="" selected><?= te('Cargando...') ?></option></select>
          </div>
          <div class="col-md-6 col-lg-3">
            <label for="municipio" class="form-label"><?= te('Ciudad de residencia') ?></label>
            <select class="form-select" id="municipio" disabled><option value="" selected><?= te('Selecciona un departamento') ?></option></select>
          </div>
          <?php
          text_field('localidad', te('Localidad / barrio'), 'col-md-6 col-lg-3', 'text', 'maxlength="80"');
          select_field('documentType', te('Tipo de documento'), $o['documentType'], 'col-md-6');
          text_field('document', te('Número de documento'), 'col-md-6', 'text', 'minlength="5" maxlength="14"');
          ?>
        </div>
      </div>

      <div class="glass-card form-card">
        <h2 class="form-section-title"><i class="bi bi-megaphone"></i><?= te('Perfil artístico') ?></h2>
        <div class="row g-3">
          <?php
          text_field('name', te('Nombre artístico') . $req, 'col-md-6', 'text', 'maxlength="60" required placeholder="' . te('El nombre con el que aparecerás en el sitio') . '"');
          ?>
          <div class="col-md-6">
            <label for="money" class="form-label"><?= te('Tarifa sugerida por hora (COP)') ?></label>
            <div class="input-group">
              <span class="input-group-text">$</span>
              <input type="number" class="form-control" id="money" min="0" max="100000000" step="1000" inputmode="numeric" placeholder="<?= te('Ej. 250000') ?>">
            </div>
          </div>
        </div>
        <p class="small text-muted-soft mt-2 mb-0"><?= te('La agencia revisará el nombre y la tarifa antes de publicar tu perfil.') ?></p>
      </div>

      <div class="glass-card form-card">
        <h2 class="form-section-title"><i class="bi bi-person-arms-up"></i><?= te('Cuerpo') ?></h2>
        <div class="row g-3">
          <?php
          text_field('estatura', te('Estatura'), 'col-md-4', 'text', 'maxlength="20" placeholder="' . te('Ej. 1,65 m') . '"');
          text_field('peso', te('Peso'), 'col-md-4', 'text', 'maxlength="20" placeholder="' . te('Ej. 55 kg') . '"');
          text_field('tallaPantalon', te('Talla del pantalón'), 'col-md-4', 'text', 'maxlength="20"');
          select_field('colorPiel', te('Color de piel'), $o['colorPiel'], 'col-md-4');
          select_field('contextura', te('Contextura'), $o['contextura'], 'col-md-4');
          text_field('tallaBrasier', te('Talla del brasier'), 'col-md-4', 'text', 'maxlength="20"');
          select_field('tipoBusto', te('Tipo de busto'), $o['tipoBusto'], 'col-md-4');
          select_field('colorCabello', te('Color del cabello'), $o['colorCabello'], 'col-md-4');
          select_field('largoCabello', te('Largo del cabello'), $o['largoCabello'], 'col-md-4');
          select_field('formaCabello', te('Forma del cabello'), $o['formaCabello'], 'col-md-4');
          select_field('colorOjos', te('Color de ojos'), $o['colorOjos'], 'col-md-4');
          select_field('velloPubico', te('Vello púbico'), $o['velloPubico'], 'col-md-4');
          select_field('tatuajes', te('Tatuajes'), $o['tatuajes'], 'col-md-4');
          select_field('perforaciones', te('Perforaciones'), $o['perforaciones'], 'col-md-4');
          ?>
        </div>
      </div>

      <div class="glass-card form-card">
        <h2 class="form-section-title"><i class="bi bi-heart"></i><?= te('Servicios') ?></h2>
        <?php service_switches(); ?>
      </div>

      <div class="glass-card form-card">
        <h2 class="form-section-title"><i class="bi bi-chat-quote"></i><?= te('Biografía') ?></h2>
        <label for="perfil" class="visually-hidden"><?= te('Biografía') ?></label>
        <textarea class="form-control" id="perfil" rows="6" maxlength="3000" placeholder="<?= te('Cuéntanos acerca de ti...') ?>"></textarea>
      </div>

      <div class="glass-card form-card">
        <h2 class="form-section-title"><i class="bi bi-images"></i><?= te('Fotos') ?></h2>
        <label class="dropzone d-block" id="dropzone" for="archivos">
          <i class="bi bi-cloud-arrow-up"></i>
          <p class="mb-1 mt-2 fw-medium"><?= te('Arrastra tus fotos aquí o haz clic para elegirlas') ?></p>
          <p class="small text-muted-soft mb-0"><?= te('Hasta 10 imágenes JPG, PNG, GIF o WEBP de máximo 5 MB cada una') ?></p>
          <input type="file" id="archivos" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
        </label>
        <ul class="photo-previews" id="fotos"></ul>
      </div>

      <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" id="confirmoEdad" required>
        <label class="form-check-label" for="confirmoEdad"><?= te('Confirmo que soy mayor de {edad} años y que la información y fotos son mías y reales.', ['{edad}' => EDAD_MINIMA]) ?></label>
      </div>
      <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" id="autorizaDatos" required>
        <label class="form-check-label" for="autorizaDatos"><?= te('Autorizo el tratamiento de mis datos personales según la') ?> <a href="privacidad.php" target="_blank" class="text-gold"><?= te('política de tratamiento de datos') ?></a> <?= te('(Ley 1581 de 2012).') ?></label>
      </div>
      <?= captcha_widget() ?>

      <button type="submit" class="btn btn-gold btn-lg w-100"><i class="bi bi-send me-2"></i><?= te('Enviar datos') ?></button>
    </form>
  </div>
</section>

<script>window.EDAD_MINIMA = <?= (int) EDAD_MINIMA ?>;</script>
<script src="assets/js/workus.js"></script>
<?php include_once 'foot.php'; ?>
