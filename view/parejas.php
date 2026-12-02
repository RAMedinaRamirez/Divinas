<?php
$pageTitle = 'Atención a parejas';
$pageDescription = 'Servicio de atención a parejas en Bogotá: una acompañante bisexual a tu medida para compartir con tu pareja.';
include_once 'head.php';
$waParejas = whatsapp_link(t('Hola, te encontré en divinasvip.com y me gustaría más información de atención a parejas'));
?>

<header class="page-header">
  <div class="container">
    <span class="eyebrow"><?= te('Servicio especial') ?></span>
    <h1 class="section-title"><?= te('Atención a') ?> <span class="text-gold"><?= te('parejas') ?></span></h1>
    <p class="section-lead"><?= te('Una experiencia maravillosa junto a tu pareja: un encuentro único con una chica bisexual a tu medida, ideal para cumplir esa fantasía de hacer un trío.') ?></p>
  </div>
</header>

<section class="pb-5">
  <div class="container">
    <article class="glass-card split reveal">
      <div class="split-media"><img src="assets/images/trio.jpg" alt="<?= te('Atención a parejas') ?>" loading="lazy"></div>
      <div class="split-body">
        <span class="eyebrow"><?= te('Cómo funciona') ?></span>
        <h2><?= te('Encontramos a la acompañante ideal para los dos') ?></h2>
        <p><?= te('Muchas de nuestras escorts ofrecen el servicio de atención a parejas. Si quieren cumplir la fantasía de un trío o compartir con una modelo muy bonita, nos contactan y buscamos la mejor opción según los perfiles que ambos prefieran.') ?></p>
        <p><?= te('El servicio se presta a domicilio. Nuestras acompañantes son discretas y complacientes; si es su primera vez y se sienten algo inseguros, tenemos chicas con experiencia que generan confianza para que los tres disfruten.') ?></p>
        <a class="btn btn-whatsapp align-self-start mt-2" href="<?= e($waParejas) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-2"></i><?= te('Reserva ahora') ?></a>
      </div>
    </article>

    <article class="glass-card split reverse reveal">
      <div class="split-media"><img src="assets/images/trio2.jpg" alt="<?= te('Experiencia en pareja') ?>" loading="lazy"></div>
      <div class="split-body">
        <span class="eyebrow"><?= te('Qué incluye') ?></span>
        <h2><?= te('El servicio incluye') ?></h2>
        <ul class="check-list">
          <li><?= te('Relaciones orales con la acompañante.') ?></li>
          <li><?= te('Relaciones vaginales con la acompañante.') ?></li>
          <li><?= te('Interacción entre los tres durante el servicio.') ?></li>
        </ul>
        <p><?= te('Para adicionales como anal u oral natural pregunta antes, ya que no todas las acompañantes los ofrecen. Las reservas dependen de la disponibilidad de la modelo que elijas, por eso te recomendamos solicitar el servicio con dos horas de anticipación.') ?></p>
        <p class="mb-0"><?= te('En Divinas VIP garantizamos el servicio: las fotos son reales y la atención siempre será de primera.') ?></p>
      </div>
    </article>

    <div class="glass-card cta-band reveal">
      <h2 class="section-title"><?= te('¿Listos para vivirlo?') ?></h2>
      <p class="section-lead mx-auto mb-4"><?= te('Explora el catálogo y escoge a la modelo que más les guste.') ?></p>
      <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center">
        <a class="btn btn-gold btn-lg" href="models.php"><i class="bi bi-stars me-2"></i><?= te('Escoge tu modelo') ?></a>
        <a class="btn btn-ghost btn-lg" href="<?= e($waParejas) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-2"></i><?= te('Pide asesoría') ?></a>
      </div>
    </div>
  </div>
</section>

<?php include_once 'foot.php'; ?>
