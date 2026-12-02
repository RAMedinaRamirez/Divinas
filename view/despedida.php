<?php
$pageTitle = 'Despedidas de soltero';
$pageDescription = 'Organizamos despedidas de soltero en Bogotá: shows, acompañantes, tour en limusina y pool party.';
include_once 'head.php';

$planes = [
  [
    'titulo' => 'Full Party',
    'img'    => 'organizacion.jpg',
    'texto'  => 'Organizamos al 100 % tu despedida para que el novio, el padrino y los invitados no tengan absolutamente ninguna preocupación.',
    'items'  => ['Shows', 'Acompañantes', 'Decoración', 'Música', 'Animación', 'Lugar'],
  ],
  [
    'titulo' => 'Show stripper a domicilio',
    'img'    => 'strip1.jpg',
    'texto'  => 'Enviamos a las chicas más hermosas a tu fiesta con varias opciones de show erótico para una velada inolvidable.',
    'items'  => ['Show de baile erótico', 'Show de baile mixto', 'Show lésbico', 'Sexo en vivo', 'Show anal'],
  ],
  [
    'titulo' => 'Tour en limusina',
    'img'    => 'limusina.jpg',
    'texto'  => 'Disfruta con tus mejores amigos de un recorrido por la ciudad en las limusinas más lujosas, junto a las chicas más lindas y los mejores tragos.',
    'items'  => [],
  ],
  [
    'titulo' => 'El viaje de tus sueños',
    'img'    => 'piscina.jpg',
    'texto'  => 'Organizamos una pool party en una exclusiva casa campestre muy reservada, donde vivirás la fiesta más espectacular de tu vida sin preocuparte por nada.',
    'items'  => ['Show erótico', 'Acompañantes', 'Licores', 'DJ animador'],
  ],
];
?>

<header class="page-header">
  <div class="container">
    <span class="eyebrow"><?= te('Planes exclusivos') ?></span>
    <h1 class="section-title"><?= te('Despedidas de') ?> <span class="text-gold"><?= te('soltero') ?></span></h1>
    <p class="section-lead"><?= te('Una última aventura inolvidable. Te brindamos los mejores planes y asesoría para que esa última noche sea absolutamente épica.') ?></p>
  </div>
</header>

<section class="pb-5">
  <div class="container">
    <?php foreach ($planes as $i => $plan): ?>
      <article class="glass-card split reveal <?= $i % 2 ? 'reverse' : '' ?>">
        <div class="split-media"><img src="assets/images/<?= e($plan['img']) ?>" alt="<?= te($plan['titulo']) ?>" loading="lazy"></div>
        <div class="split-body">
          <span class="eyebrow"><?= te('Plan {n}', ['{n}' => $i + 1]) ?></span>
          <h2><?= te($plan['titulo']) ?></h2>
          <p><?= te($plan['texto']) ?></p>
          <?php if ($plan['items']): ?>
            <ul class="check-list cols-2">
              <?php foreach ($plan['items'] as $item): ?>
                <li><?= te($item) ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <a class="btn btn-gold align-self-start" target="_blank" rel="noopener"
             href="<?= e(whatsapp_link(t('Hola, te encontré en divinasvip.com y me interesa el plan de despedida "{plan}"', ['{plan}' => t($plan['titulo'])]))) ?>">
            <i class="bi bi-calendar-check me-2"></i><?= te('Reservar') ?>
          </a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php include_once 'foot.php'; ?>
