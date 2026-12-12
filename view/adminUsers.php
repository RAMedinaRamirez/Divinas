<?php
require_once __DIR__ . '/admin_guard.php';
$pageTitle = 'Administrar usuarios';
include_once 'head.php';
?>

<div class="container pb-5">
  <div class="admin-header">
    <div>
      <span class="eyebrow mb-1">Panel</span>
      <h1>Usuarios</h1>
    </div>
    <button type="button" class="btn btn-gold" id="btnNuevoUsuario"><i class="bi bi-person-plus me-1"></i>Nuevo usuario</button>
  </div>

  <div class="glass-card table-card">
    <div class="table-responsive">
      <table class="table table-dark-custom table-hover">
        <thead>
          <tr>
            <th scope="col">ID</th>
            <th scope="col">Nombre</th>
            <th scope="col">Correo</th>
            <th scope="col">Teléfono</th>
            <th scope="col">Rol</th>
            <th scope="col" class="text-end">Acciones</th>
          </tr>
        </thead>
        <tbody id="tabUsuarios">
          <tr><td colspan="6" class="text-center py-4"><div class="spinner-border spinner-border-sm text-warning"></div></td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="modalUsuario" tabindex="-1" aria-labelledby="modalUsuarioLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="formUsuario" novalidate>
      <div class="modal-header">
        <h5 class="modal-title" id="modalUsuarioLabel">Nuevo usuario</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="idusuario">
        <div class="mb-3">
          <label for="nombre" class="form-label">Nombre</label>
          <input type="text" class="form-control" id="nombre" maxlength="80" required>
        </div>
        <div class="mb-3">
          <label for="correo" class="form-label">Correo</label>
          <input type="email" class="form-control" id="correo" maxlength="120" required>
        </div>
        <div class="mb-3">
          <label for="telefono" class="form-label">Teléfono</label>
          <input type="tel" class="form-control" id="telefono" maxlength="30">
        </div>
        <div class="mb-3">
          <label for="rol" class="form-label">Rol</label>
          <select class="form-select" id="rol">
            <option value="usuario">Usuario</option>
            <option value="admin">Administrador</option>
          </select>
        </div>
        <div class="mb-1">
          <label for="password" class="form-label">Contraseña <span class="text-muted-soft" id="passwordAyuda"></span></label>
          <input type="password" class="form-control" id="password" minlength="8" autocomplete="new-password">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-gold"><i class="bi bi-check2 me-1"></i>Guardar</button>
      </div>
    </form>
  </div>
</div>

<script src="<?= asset('assets/js/adminUsers.js') ?>"></script>
<?php include_once 'foot.php'; ?>
