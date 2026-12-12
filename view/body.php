<section class="hero">
  <div class="container">
    <div class="row align-items-center g-4 g-lg-5">
      <div class="col-lg-7 order-2 order-lg-1 text-center text-lg-start">
        <span class="eyebrow"><?= te('Bogotá · Experiencias VIP') ?></span>
        <h1 class="hero-title"><?= te('Los mejores momentos para adultos,') ?> <span class="text-gold"><?= te('en un solo lugar') ?></span></h1>
        <p class="hero-lead mx-auto mx-lg-0"><?= te('Acompañantes exclusivas, atención a parejas y despedidas de soltero inolvidables. Discreción total y fotos 100 % reales.') ?></p>
        <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center justify-content-lg-start">
          <a href="models.php" class="btn btn-gold btn-lg"><i class="bi bi-stars me-2"></i><?= te('Ver modelos') ?></a>
          <a href="<?= e(whatsapp_link()) ?>" class="btn btn-ghost btn-lg" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-2"></i><?= te('Escríbenos') ?></a>
        </div>
        <div class="hero-badges justify-content-center justify-content-lg-start">
          <span class="chip"><i class="bi bi-patch-check"></i><?= te('Fotos reales') ?></span>
          <span class="chip"><i class="bi bi-incognito"></i><?= te('Discreción') ?></span>
          <span class="chip"><i class="bi bi-geo-alt"></i><?= te('Hoteles, moteles y domicilio') ?></span>
        </div>
      </div>
      <div class="col-lg-5 order-1 order-lg-2 text-center">
        <img src="assets/images/logo_dorado.png" class="hero-logo" alt="Divinas VIP">
      </div>
    </div>
  </div>
</section>

<section class="section pt-0">
  <div class="container">
    <div class="text-center mb-5">
      <span class="eyebrow"><?= te('Nuestros servicios') ?></span>
      <h2 class="section-title"><?= te('Elige tu experiencia') ?></h2>
      <p class="section-lead mx-auto"><?= te('Todo lo que necesitas para una noche especial, con la atención personalizada que mereces.') ?></p>
    </div>
    <div class="row g-4" id="services">
      <?php for ($i = 0; $i < 3; $i++): ?>
        <div class="col-md-6 col-lg-4"><div class="skeleton" style="height: 380px"></div></div>
      <?php endfor; ?>
    </div>
  </div>
</section>

<section class="section-sm">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4 reveal">
        <div class="glass-card feature">
          <div class="feature-icon"><i class="bi bi-camera"></i></div>
          <h3><?= te('Perfiles verificados') ?></h3>
          <p><?= te('Fotos y contenido 100 % real y original de cada una de nuestras modelos.') ?></p>
        </div>
      </div>
      <div class="col-md-4 reveal">
        <div class="glass-card feature">
          <div class="feature-icon"><i class="bi bi-shield-check"></i></div>
          <h3><?= te('Discreción absoluta') ?></h3>
          <p><?= te('Tu privacidad es lo primero. Atención reservada de principio a fin.') ?></p>
        </div>
      </div>
      <div class="col-md-4 reveal">
        <div class="glass-card feature">
          <div class="feature-icon"><i class="bi bi-chat-heart"></i></div>
          <h3><?= te('Reserva fácil') ?></h3>
          <p><?= te('Escríbenos por WhatsApp y coordinamos el servicio a tu medida.') ?></p>
        </div>
      </div>
    </div>
  </div>
</section>

<script src="<?= asset('assets/js/body.js') ?>"></script>
