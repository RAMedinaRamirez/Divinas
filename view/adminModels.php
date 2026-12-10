<?php
require_once __DIR__ . '/admin_guard.php';
$pageTitle = 'Administrar modelos';
include_once 'head.php';
require_once __DIR__ . '/form_helpers.php';
$o = OPCIONES_MODELO;
?>

<div class="container pb-5">
  <div class="admin-header">
    <div>
      <span class="eyebrow mb-1">Panel</span>
      <h1>Modelos</h1>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <div class="input-group" style="max-width: 260px">
        <span class="input-group-text bg-transparent"><i class="bi bi-search"></i></span>
        <input type="search" class="form-control" id="buscarModelo" placeholder="Buscar..." aria-label="Buscar modelo">
      </div>
      <select class="form-select" id="filtroEstado" style="max-width: 180px" aria-label="Filtrar por estado">
        <option value="">Todas</option>
        <option value="1">Activas</option>
        <option value="0">Pendientes / inactivas</option>
      </select>
    </div>
  </div>

  <div class="glass-card table-card">
    <div class="table-responsive">
      <table class="table table-dark-custom table-hover">
        <thead>
          <tr>
            <th scope="col">ID</th>
            <th scope="col">Nombre</th>
            <th scope="col">Precio / hora</th>
            <th scope="col">Ciudad</th>
            <th scope="col">Activa</th>
            <th scope="col" class="text-end">Acciones</th>
          </tr>
        </thead>
        <tbody id="modelos">
          <tr><td colspan="6" class="text-center py-4"><div class="spinner-border spinner-border-sm text-warning"></div></td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal de edición -->
<div class="modal fade" id="editModel" tabindex="-1" aria-labelledby="editModelLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <form class="modal-content" id="editModelForm" novalidate>
      <div class="modal-header">
        <h5 class="modal-title" id="editModelLabel"><i class="bi bi-pencil-square text-warning me-2"></i>Editar modelo <span class="text-muted-soft" id="editTituloId"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="editIdModel">

        <div class="glass-card form-card">
          <h6 class="form-section-title"><i class="bi bi-megaphone"></i>Publicación</h6>
          <div class="row g-3 align-items-end">
            <?php
            text_field('editName', 'Nombre artístico', 'col-md-5', 'text', 'maxlength="60" required');
            text_field('editMoney', 'Precio por hora (COP)', 'col-md-4', 'number', 'min="0" step="1000"');
            ?>
            <div class="col-md-3">
              <label class="form-check form-switch switch-tile mb-0" for="editActivo">
                <input class="form-check-input" type="checkbox" role="switch" id="editActivo">
                <span class="form-check-label">Visible en el sitio</span>
              </label>
            </div>
          </div>
        </div>

        <div class="glass-card form-card">
          <h6 class="form-section-title"><i class="bi bi-person-vcard"></i>Datos personales <small class="text-muted-soft fw-normal ms-2">(privados)</small></h6>
          <div class="row g-3">
            <?php
            text_field('editfirstNameModel', 'Primer nombre', 'col-md-6 col-lg-3', 'text', 'maxlength="60"');
            text_field('editsecondNameModel', 'Segundo nombre', 'col-md-6 col-lg-3', 'text', 'maxlength="60"');
            text_field('editfirstLastNameModel', 'Primer apellido', 'col-md-6 col-lg-3', 'text', 'maxlength="60"');
            text_field('editsecondLastNameModel', 'Segundo apellido', 'col-md-6 col-lg-3', 'text', 'maxlength="60"');
            text_field('editbirthday', 'Fecha de nacimiento', 'col-md-6 col-lg-3', 'date');
            text_field('edittelefono', 'Teléfono', 'col-md-6 col-lg-3', 'tel', 'maxlength="30"');
            text_field('editcorreo', 'Correo', 'col-md-6 col-lg-3', 'email', 'maxlength="120"');
            select_field('editsexo', 'Sexo', $o['sexo']);
            text_field('editpais', 'País de nacimiento', 'col-md-6 col-lg-3', 'text', 'maxlength="60"');
            text_field('editdepartamento', 'Departamento', 'col-md-6 col-lg-3', 'text', 'maxlength="80"');
            text_field('editmunicipio', 'Ciudad', 'col-md-6 col-lg-3', 'text', 'maxlength="80"');
            text_field('editlocalidad', 'Localidad', 'col-md-6 col-lg-3', 'text', 'maxlength="80"');
            select_field('editdocumentType', 'Tipo de documento', $o['documentType'], 'col-md-6');
            text_field('editdocument', 'Número de documento', 'col-md-6', 'text', 'maxlength="20"');
            ?>
          </div>
        </div>

        <div class="glass-card form-card">
          <h6 class="form-section-title"><i class="bi bi-person-arms-up"></i>Cuerpo</h6>
          <div class="row g-3">
            <?php
            text_field('editestatura', 'Estatura', 'col-md-4', 'text', 'maxlength="20"');
            text_field('editpeso', 'Peso', 'col-md-4', 'text', 'maxlength="20"');
            text_field('edittallaPantalon', 'Talla del pantalón', 'col-md-4', 'text', 'maxlength="20"');
            select_field('editcolorPiel', 'Color de piel', $o['colorPiel'], 'col-md-4');
            select_field('editcontextura', 'Contextura', $o['contextura'], 'col-md-4');
            text_field('edittallaBrasier', 'Talla del brasier', 'col-md-4', 'text', 'maxlength="20"');
            select_field('edittipoBusto', 'Tipo de busto', $o['tipoBusto'], 'col-md-4');
            select_field('editcolorCabello', 'Color del cabello', $o['colorCabello'], 'col-md-4');
            select_field('editlargoCabello', 'Largo del cabello', $o['largoCabello'], 'col-md-4');
            select_field('editformaCabello', 'Forma del cabello', $o['formaCabello'], 'col-md-4');
            select_field('editcolorOjos', 'Color de ojos', $o['colorOjos'], 'col-md-4');
            select_field('editvelloPubico', 'Vello púbico', $o['velloPubico'], 'col-md-4');
            select_field('edittatuajes', 'Tatuajes', $o['tatuajes'], 'col-md-4');
            select_field('editperforaciones', 'Perforaciones', $o['perforaciones'], 'col-md-4');
            ?>
          </div>
        </div>

        <div class="glass-card form-card">
          <h6 class="form-section-title"><i class="bi bi-heart"></i>Servicios</h6>
          <?php service_switches('edit'); ?>
        </div>

        <div class="glass-card form-card">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h6 class="form-section-title mb-0"><i class="bi bi-images"></i>Imágenes <small class="text-muted-soft fw-normal ms-2">(la imagen 1 es la portada)</small></h6>
            <label class="btn btn-gold btn-sm mb-0" for="editSubirFotos" id="btnSubirFotos">
              <i class="bi bi-cloud-arrow-up me-1"></i>Agregar fotos
              <input type="file" id="editSubirFotos" class="d-none" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
            </label>
          </div>
          <p class="small text-muted-soft">“Agregar fotos” llena los espacios vacíos. Con los botones de cada imagen puedes reemplazarla o quitarla. Los cambios se guardan al pulsar “Guardar cambios”. JPG, PNG, GIF o WEBP de máximo 5 MB.</p>
          <div class="row g-3">
            <?php for ($i = 0; $i < 10; $i++): ?>
              <div class="col-md-6">
                <div class="d-flex gap-2 align-items-center">
                  <img src="" alt="" class="d-none flex-shrink-0 border" id="previewImagen<?= $i ?>" style="width:48px;height:48px;object-fit:cover;border-radius:8px">
                  <div class="flex-fill">
                    <label for="editimagen<?= $i ?>" class="form-label mb-1">Imagen <?= $i ?></label>
                    <div class="input-group input-group-sm">
                      <input type="text" class="form-control" id="editimagen<?= $i ?>" maxlength="255" placeholder="assets/images/models/...">
                      <label class="btn btn-ghost mb-0" for="editArchivo<?= $i ?>" title="Subir / reemplazar foto" aria-label="Subir o reemplazar imagen <?= $i ?>">
                        <i class="bi bi-upload"></i>
                        <input type="file" id="editArchivo<?= $i ?>" class="d-none" data-slot="<?= $i ?>" accept="image/jpeg,image/png,image/gif,image/webp">
                      </label>
                      <button type="button" class="btn btn-outline-danger" data-quitar="<?= $i ?>" title="Quitar foto" aria-label="Quitar imagen <?= $i ?>"><i class="bi bi-x-lg"></i></button>
                    </div>
                  </div>
                </div>
              </div>
            <?php endfor; ?>
          </div>
        </div>

        <div class="glass-card form-card mb-0">
          <h6 class="form-section-title"><i class="bi bi-chat-quote"></i>Biografía</h6>
          <label for="editperfil" class="visually-hidden">Biografía</label>
          <textarea class="form-control" id="editperfil" rows="6" maxlength="3000"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-gold"><i class="bi bi-check2 me-1"></i>Guardar cambios</button>
      </div>
    </form>
  </div>
</div>

<script src="assets/js/adminModel.js"></script>
<?php include_once 'foot.php'; ?>
