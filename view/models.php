<?php
$pageTitle = 'Modelos';
$pageDescription = 'Catálogo de acompañantes en Colombia con fotos 100% reales. Servicio a domicilio en hoteles, moteles o apartamentos.';
include_once 'head.php';
?>

<header class="page-header">
  <div class="container">
    <span class="eyebrow"><?= te('Catálogo') ?></span>
    <h1 class="section-title"><?= te('Nuestras') ?> <span class="text-gold"><?= te('modelos') ?></span></h1>
    <p class="section-lead"><?= te('Fotos y contenido 100 % real y original. Servicio a domicilio en hoteles, moteles o apartamentos.') ?></p>
  </div>
</header>

<section class="pb-5">
  <div class="container">
    <div class="glass-card filters">
      <div class="input-group" style="max-width: 280px">
        <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
        <input type="search" class="form-control border-start-0" id="filtroNombre" placeholder="<?= te('Buscar por nombre') ?>" aria-label="<?= te('Buscar por nombre') ?>">
      </div>
      <select class="form-select" id="filtroCiudad" aria-label="<?= te('Filtrar por ciudad') ?>">
        <option value=""><?= te('Todas las ciudades') ?></option>
      </select>
      <select class="form-select" id="orden" aria-label="<?= te('Ordenar') ?>">
        <option value="recientes"><?= te('Más recientes') ?></option>
        <option value="precio-asc"><?= te('Precio: menor a mayor') ?></option>
        <option value="precio-desc"><?= te('Precio: mayor a menor') ?></option>
        <option value="edad-asc"><?= te('Edad: menor a mayor') ?></option>
      </select>
      <span class="ms-auto text-muted-soft small" id="contador"></span>
    </div>

    <div class="row g-4" id="modelsView">
      <?php for ($i = 0; $i < 8; $i++): ?>
        <div class="col-6 col-md-4 col-xl-3"><div class="skeleton" style="aspect-ratio: 3 / 4"></div></div>
      <?php endfor; ?>
    </div>
  </div>
</section>

<div class="modal fade model-modal" id="modelModal" tabindex="-1" aria-labelledby="modelModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content" id="modalView"></div>
  </div>
</div>

<script src="<?= asset('assets/js/models.js') ?>"></script>
<?php include_once 'foot.php'; ?>
