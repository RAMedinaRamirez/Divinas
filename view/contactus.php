<?php
$pageTitle = 'Contáctanos';
include_once 'head.php';
?>

<header class="page-header">
  <div class="container">
    <span class="eyebrow"><?= te('Hablemos') ?></span>
    <h1 class="section-title"><?= te('Contác') ?><span class="text-gold"><?= te('tanos') ?></span></h1>
    <p class="section-lead"><?= te('Cuéntanos tus dudas o pide una cotización. Te respondemos lo antes posible.') ?></p>
  </div>
</header>

<section class="pb-5">
  <div class="container">
    <div class="glass-card split">
      <div class="split-body">
        <form id="contactForm" novalidate>
          <div class="mb-3">
            <label for="nombrec" class="form-label"><?= te('Nombre') ?></label>
            <input type="text" id="nombrec" class="form-control" placeholder="<?= te('Tu nombre') ?>" maxlength="80" required>
          </div>
          <div class="mb-3">
            <label for="correoc" class="form-label"><?= te('Correo') ?></label>
            <input type="email" id="correoc" class="form-control" placeholder="<?= te('tucorreo@ejemplo.com') ?>" maxlength="120" required>
          </div>
          <div class="mb-4">
            <label for="comentario" class="form-label"><?= te('Dudas, sugerencias o cotizaciones') ?></label>
            <textarea class="form-control" id="comentario" rows="5" maxlength="2000" placeholder="<?= te('Escribe tu mensaje...') ?>" required></textarea>
          </div>
          <?= captcha_widget() ?>
          <div class="d-flex flex-column flex-sm-row gap-2">
            <button type="submit" class="btn btn-gold"><i class="bi bi-send me-2"></i><?= te('Enviar mensaje') ?></button>
            <a class="btn btn-whatsapp" href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-2"></i><?= te('Prefiero WhatsApp') ?></a>
          </div>
        </form>
      </div>
      <div class="split-media"><img src="assets/images/contactus.jpeg" alt="<?= te('Contáctanos') ?>" loading="lazy"></div>
    </div>
  </div>
</section>

<script src="<?= asset('assets/js/contact.js') ?>"></script>
<?php include_once 'foot.php'; ?>
