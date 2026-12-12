<?php
require_once __DIR__ . '/admin_guard.php';
$pageTitle = 'Administrar servicios';
include_once 'head.php';
?>

<div class="container pb-5">
  <div class="admin-header">
    <div>
      <span class="eyebrow mb-1">Panel</span>
      <h1>Servicios</h1>
    </div>
    <button type="button" class="btn btn-gold" id="btnNuevoServicio"><i class="bi bi-plus-lg me-1"></i>Nuevo servicio</button>
  </div>

  <div class="glass-card table-card">
    <div class="table-responsive">
      <table class="table table-dark-custom table-hover">
        <thead>
          <tr>
            <th scope="col">Imagen</th>
            <th scope="col">Título</th>
            <th scope="col">Descripción</th>
            <th scope="col">Enlace</th>
            <th scope="col" class="text-end">Acciones</th>
          </tr>
        </thead>
        <tbody id="servicios">
          <tr><td colspan="5" class="text-center py-4"><div class="spinner-border spinner-border-sm text-warning"></div></td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="modalServicio" tabindex="-1" aria-labelledby="modalServicioLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="formServicio" enctype="multipart/form-data" novalidate>
      <div class="modal-header">
        <h5 class="modal-title" id="modalServicioLabel">Nuevo servicio</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="servicioId">
        <div class="mb-3">
          <label for="titulo" class="form-label">Título</label>
          <input type="text" class="form-control" name="titulo" id="titulo" maxlength="120" required>
        </div>
        <div class="mb-3">
          <label for="linkService" class="form-label">Enlace del botón "Ver más"</label>
          <input type="text" class="form-control" name="linkService" id="linkService" maxlength="255" placeholder="Ej. models.php o https://...">
        </div>
        <div class="mb-3">
          <label for="descripcion" class="form-label">Descripción</label>
          <textarea class="form-control" name="descripcion" id="descripcion" rows="4" maxlength="2000" required></textarea>
        </div>
        <fieldset class="border rounded-3 p-3 mb-3">
          <legend class="float-none w-auto px-2 fs-6 mb-0"><i class="bi bi-translate me-1"></i>Versión en inglés <span class="text-muted-soft small">(opcional)</span></legend>
          <div class="mb-3">
            <label for="titulo_en" class="form-label">Título en inglés</label>
            <input type="text" class="form-control" name="titulo_en" id="titulo_en" maxlength="120" lang="en">
          </div>
          <div>
            <label for="descripcion_en" class="form-label">Descripción en inglés</label>
            <textarea class="form-control" name="descripcion_en" id="descripcion_en" rows="3" maxlength="2000" lang="en"></textarea>
          </div>
        </fieldset>
        <div class="mb-1">
          <label for="imagen" class="form-label">Imagen <span class="text-muted-soft" id="imagenAyuda"></span></label>
          <input type="file" class="form-control" name="imagen" id="imagen" accept="image/jpeg,image/png,image/gif,image/webp">
        </div>
        <img src="" alt="" id="imagenActual" class="mt-2 rounded d-none" style="max-height: 120px">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-gold"><i class="bi bi-check2 me-1"></i>Guardar</button>
      </div>
    </form>
  </div>
</div>

<script src="<?= asset('assets/js/adminServices.js') ?>"></script>
<?php include_once 'foot.php'; ?>
