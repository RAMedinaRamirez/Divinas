<?php
$pageTitle = 'Política de tratamiento de datos';
$pageDescription = 'Cómo recolectamos, usamos y protegemos tus datos personales.';
include_once 'head.php';
?>

<header class="page-header">
  <div class="container">
    <span class="eyebrow"><?= te('Ley 1581 de 2012') ?></span>
    <h1 class="section-title"><?= te('Política de') ?> <span class="text-gold"><?= te('tratamiento de datos') ?></span></h1>
    <p class="section-lead"><?= te('Cómo recolectamos, usamos y protegemos tu información personal.') ?></p>
  </div>
</header>

<section class="pb-5">
  <div class="container">
    <div class="glass-card p-4 p-lg-5 mx-auto" style="max-width: 860px">
      <h2 class="h5 text-gold"><?= te('1. Responsable') ?></h2>
      <p><?= te('Divinas VIP es responsable del tratamiento de los datos personales recolectados a través de este sitio. Contacto: WhatsApp {tel}.', ['{tel}' => '+' . WHATSAPP_NUMBER]) ?></p>

      <h2 class="h5 text-gold mt-4"><?= te('2. Datos que recolectamos') ?></h2>
      <p><?= te('Nombre, documento de identidad, fecha de nacimiento, teléfono, correo, ubicación, características físicas, fotografías y la información que tú mismo escribas en los formularios.') ?></p>

      <h2 class="h5 text-gold mt-4"><?= te('3. Finalidad') ?></h2>
      <ul>
        <li><?= te('Verificar la identidad y la mayoría de edad de quienes se postulan como modelos.') ?></li>
        <li><?= te('Publicar el perfil artístico aprobado (sin nombre real, documento, teléfono ni correo).') ?></li>
        <li><?= te('Contactarte para coordinar servicios o responder tus mensajes.') ?></li>
      </ul>

      <h2 class="h5 text-gold mt-4"><?= te('4. Tus derechos') ?></h2>
      <p><?= te('Puedes conocer, actualizar, rectificar y solicitar la eliminación de tus datos, así como revocar esta autorización, escribiéndonos por WhatsApp. Responderemos en los plazos que fija la ley.') ?></p>

      <h2 class="h5 text-gold mt-4"><?= te('5. Seguridad y conservación') ?></h2>
      <p><?= te('Tus datos privados solo son visibles para los administradores del sitio y se conservan mientras exista la relación o hasta que pidas su eliminación. El número de documento se almacena cifrado.') ?></p>

      <p class="small text-muted-soft mt-4 mb-0"><?= te('Este documento es una base general y debe ser revisado por un asesor legal antes de su publicación definitiva.') ?></p>
    </div>
  </div>
</section>

<?php include_once 'foot.php'; ?>
