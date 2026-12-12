<?php
$pageTitle = 'Sex Shop';
include_once 'head.php';
?>

<header class="page-header">
  <div class="container">
    <span class="eyebrow"><?= te('Tienda') ?></span>
    <h1 class="section-title">Sex <span class="text-gold">Shop</span></h1>
    <p class="section-lead"><?= te('Más que una tienda erótica: un espacio donde te sientas seguro aprendiendo sobre sexualidad, compartiendo y divirtiéndote.') ?></p>
  </div>
</header>

<section class="pb-5">
  <div class="container">
    <div class="d-flex justify-content-center mb-3">
      <div class="input-group" style="max-width: 420px">
        <span class="input-group-text bg-transparent"><i class="bi bi-search"></i></span>
        <input type="search" class="form-control" id="buscarProducto" placeholder="<?= te('Buscar productos') ?>" aria-label="<?= te('Buscar productos') ?>">
      </div>
    </div>
    <div class="category-pills" id="categorias"></div>
    <div class="row g-4" id="shopView">
      <?php for ($i = 0; $i < 4; $i++): ?>
        <div class="col-6 col-md-4 col-lg-3"><div class="skeleton" style="height: 320px"></div></div>
      <?php endfor; ?>
    </div>
  </div>
</section>

<div class="modal fade" id="detproduct" tabindex="-1" aria-labelledby="detproductLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" id="detalleProducto"></div>
  </div>
</div>

<script src="<?= asset('assets/js/sexShopTienda.js') ?>"></script>
<?php include_once 'foot.php'; ?>
