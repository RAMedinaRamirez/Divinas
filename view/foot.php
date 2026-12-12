</main>

<footer class="site-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4 brand">
        <img src="assets/images/logo.png" alt="Divinas VIP">
        <p class="mb-3"><?= te('Las mejores acompañantes y experiencias para adultos en Bogotá. Discreción, fotos reales y atención personalizada.') ?></p>
        <div class="social-links">
          <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
          <a href="https://www.instagram.com/divinasvip22" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="https://t.me/divinasvip1" target="_blank" rel="noopener" aria-label="Telegram"><i class="bi bi-telegram"></i></a>
          <a href="https://twitter.com/vip_divinas" target="_blank" rel="noopener" aria-label="X (Twitter)"><i class="bi bi-twitter-x"></i></a>
        </div>
      </div>
      <div class="col-6 col-lg-2 offset-lg-1">
        <h6><?= te('Explorar') ?></h6>
        <ul>
          <li><a href="inicio.php"><?= te('Inicio') ?></a></li>
          <li><a href="models.php"><?= te('Modelos') ?></a></li>
          <li><a href="contactus.php"><?= te('Contáctanos') ?></a></li>
          <li><a href="privacidad.php"><?= te('Tratamiento de datos') ?></a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6><?= te('Servicios') ?></h6>
        <ul>
          <li><a href="models.php"><?= te('Acompañantes') ?></a></li>
          <li><a href="parejas.php"><?= te('Atención a parejas') ?></a></li>
          <li><a href="despedida.php"><?= te('Despedidas') ?></a></li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h6><?= te('Únete') ?></h6>
        <p class="mb-3"><?= te('¿Quieres formar parte de nuestro equipo? Regístrate y te contactamos.') ?></p>
        <a class="btn btn-outline-gold btn-sm" href="workus.php"><?= te('Trabaja con nosotras') ?></a>
      </div>
    </div>
    <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2">
      <span>© <?= date('Y') ?> Divinas VIP · Bogotá, Colombia. <?= te('Todos los derechos reservados.') ?></span>
      <span><?= te('Sitio exclusivo para mayores de 18 años.') ?></span>
    </div>
  </div>
</footer>

<a href="<?= e(whatsapp_link()) ?>" class="whatsapp-float" target="_blank" rel="noopener" aria-label="<?= te('Escríbenos por WhatsApp') ?>">
  <i class="bi bi-whatsapp"></i>
</a>

<!-- Aviso de mayoría de edad -->
<div class="age-gate" id="ageGate" role="dialog" aria-modal="true" aria-labelledby="ageGateTitle">
  <div class="box glass-card">
    <div class="badge-18">18+</div>
    <h2 id="ageGateTitle" class="h3"><?= te('Contenido para adultos') ?></h2>
    <p class="text-muted-soft"><?= te('Este sitio contiene material dirigido exclusivamente a mayores de edad. Al continuar confirmas que tienes 18 años o más.') ?></p>
    <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center mt-4">
      <button type="button" class="btn btn-gold" id="ageGateYes"><?= te('Soy mayor de 18 años') ?></button>
      <a class="btn btn-ghost" href="https://www.google.com"><?= te('Salir') ?></a>
    </div>
    <div class="lang-switch mt-4 mx-auto" role="group" aria-label="Idioma / Language">
      <?php foreach (LANGS as $code => $nombre): ?>
        <a href="<?= e(lang_url($code)) ?>" class="<?= $code === current_lang() ? 'active' : '' ?>" lang="<?= e($code) ?>"><?= e($nombre) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="toast-container position-fixed top-0 end-0 p-3" id="toastContainer" style="z-index: 2100"></div>

<script src="<?= asset('assets/js/main.js') ?>"></script>
</body>
</html>
