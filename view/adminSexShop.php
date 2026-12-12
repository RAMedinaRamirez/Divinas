<?php
require_once __DIR__ . '/admin_guard.php';
$pageTitle = 'Administrar Sex Shop';
include_once 'head.php';
?>

<div class="container pb-5">
  <div class="admin-header">
    <div>
      <span class="eyebrow mb-1">Panel</span>
      <h1>Sex Shop</h1>
    </div>
    <button type="button" class="btn btn-gold" id="btnNuevoProducto"><i class="bi bi-plus-lg me-1"></i>Nuevo producto</button>
  </div>

  <div class="glass-card table-card">
    <div class="table-responsive">
      <table class="table table-dark-custom table-hover">
        <thead>
          <tr>
            <th scope="col">Imagen</th>
            <th scope="col">Producto</th>
            <th scope="col">Precio</th>
            <th scope="col">Inventario</th>
            <th scope="col">Categoría</th>
            <th scope="col" class="text-end">Acciones</th>
          </tr>
        </thead>
        <tbody id="productos">
          <tr><td colspan="6" class="text-center py-4"><div class="spinner-border spinner-border-sm text-warning"></div></td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="modalProducto" tabindex="-1" aria-labelledby="modalProductoLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form class="modal-content" id="formProducto" enctype="multipart/form-data" novalidate>
      <div class="modal-header">
        <h5 class="modal-title" id="modalProductoLabel">Nuevo producto</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="productoId">
        <div class="row g-3">
          <div class="col-md-8">
            <label for="producto" class="form-label">Producto</label>
            <input type="text" class="form-control" name="producto" id="producto" maxlength="120" required>
          </div>
          <div class="col-md-4">
            <label for="precio" class="form-label">Precio (COP)</label>
            <input type="number" class="form-control" name="precio" id="precio" min="1" step="1" required>
          </div>
          <div class="col-12">
            <label for="descripcion" class="form-label">Descripción</label>
            <textarea class="form-control" name="descripcion" id="descripcion" rows="3" maxlength="2000"></textarea>
          </div>
          <div class="col-md-5">
            <label for="producto_en" class="form-label"><i class="bi bi-translate me-1"></i>Producto en inglés <span class="text-muted-soft small">(opcional)</span></label>
            <input type="text" class="form-control" name="producto_en" id="producto_en" maxlength="120" lang="en">
          </div>
          <div class="col-md-7">
            <label for="descripcion_en" class="form-label">Descripción en inglés <span class="text-muted-soft small">(opcional)</span></label>
            <textarea class="form-control" name="descripcion_en" id="descripcion_en" rows="1" maxlength="2000" lang="en"></textarea>
          </div>
          <div class="col-md-4">
            <label for="inventario" class="form-label">Inventario</label>
            <input type="number" class="form-control" name="inventario" id="inventario" min="0" step="1" value="0">
          </div>
          <div class="col-md-4">
            <label for="categoria" class="form-label">Categoría</label>
            <input type="text" class="form-control" name="categoria" id="categoria" maxlength="60" list="categoriasSugeridas" placeholder="Ej. Juguetes">
            <datalist id="categoriasSugeridas">
              <option value="Juguetes"><option value="Retardantes"><option value="Lencería"><option value="Lubricantes">
            </datalist>
          </div>
          <div class="col-md-4">
            <label for="etiquetas" class="form-label">Etiquetas</label>
            <input type="text" class="form-control" name="etiquetas" id="etiquetas" maxlength="255" placeholder="separadas por comas">
          </div>
          <div class="col-12">
            <label for="imagen" class="form-label">Imagen <span class="text-muted-soft" id="imagenAyuda"></span></label>
            <input type="file" class="form-control" name="imagen" id="imagen" accept="image/jpeg,image/png,image/gif,image/webp">
            <img src="" alt="" id="imagenActual" class="mt-2 rounded d-none" style="max-height: 120px">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-gold"><i class="bi bi-check2 me-1"></i>Guardar</button>
      </div>
    </form>
  </div>
</div>

<script src="<?= asset('assets/js/adminSexShop.js') ?>"></script>
<?php include_once 'foot.php'; ?>
