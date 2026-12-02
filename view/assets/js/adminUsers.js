// Panel de administración de usuarios

const tbodyUsuarios = document.getElementById("tabUsuarios");
const modalUsuario = document.getElementById("modalUsuario");
const formUsuario = document.getElementById("formUsuario");
const $u = (id) => document.getElementById(id);
let usuarios = [];

async function leerUsuarios() {
  try {
    usuarios = await api("api/users.php");
    if (!usuarios.length) {
      tbodyUsuarios.innerHTML = '<tr><td colspan="6"><div class="empty-state"><i class="bi bi-people"></i>No hay usuarios.</div></td></tr>';
      return;
    }
    tbodyUsuarios.innerHTML = usuarios.map((u) => `
      <tr>
        <td class="text-muted-soft">#${Number(u.idusuario)}</td>
        <td class="fw-medium">${esc(u.nombre)}</td>
        <td>${esc(u.correo)}</td>
        <td>${esc(u.telefono || "—")}</td>
        <td>${u.rol === "admin" ? '<span class="chip chip-gold">Admin</span>' : '<span class="text-muted-soft">Usuario</span>'}</td>
        <td class="text-end text-nowrap">
          <button type="button" class="btn btn-ghost btn-icon btn-sm" data-editar="${Number(u.idusuario)}" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></button>
          <button type="button" class="btn btn-outline-danger btn-icon btn-sm" data-borrar="${Number(u.idusuario)}" title="Borrar" aria-label="Borrar"><i class="bi bi-trash"></i></button>
        </td>
      </tr>`).join("");
  } catch (e) {
    tbodyUsuarios.innerHTML = `<tr><td colspan="6"><div class="empty-state"><i class="bi bi-exclamation-triangle"></i>${esc(e.message)}</div></td></tr>`;
  }
}

function abrirUsuario(u) {
  formUsuario.reset();
  formUsuario.classList.remove("was-validated");
  const editando = Boolean(u);
  $u("modalUsuarioLabel").textContent = editando ? "Editar usuario" : "Nuevo usuario";
  $u("idusuario").value = editando ? u.idusuario : "";
  $u("password").required = !editando;
  $u("passwordAyuda").textContent = editando ? "(déjala vacía para no cambiarla)" : "(mínimo 8 caracteres)";
  if (editando) {
    $u("nombre").value = u.nombre || "";
    $u("correo").value = u.correo || "";
    $u("telefono").value = u.telefono || "";
    $u("rol").value = u.rol === "admin" ? "admin" : "usuario";
  }
  bootstrap.Modal.getOrCreateInstance(modalUsuario).show();
}

formUsuario.addEventListener("submit", async (e) => {
  e.preventDefault();
  if (!formUsuario.checkValidity()) {
    formUsuario.classList.add("was-validated");
    notify("Revisa nombre, correo y contraseña (mínimo 8 caracteres).", "error");
    return;
  }
  const id = $u("idusuario").value;
  const datos = {
    nombre: $u("nombre").value.trim(),
    correo: $u("correo").value.trim(),
    telefono: $u("telefono").value.trim(),
    password: $u("password").value,
    rol: $u("rol").value,
  };
  const ruta = id ? "api/users.php?actualizar=" + Number(id) : "api/users.php?insertar=1";
  try {
    await withLoading(formUsuario.querySelector('[type="submit"]'), () => api(ruta, datos));
    bootstrap.Modal.getOrCreateInstance(modalUsuario).hide();
    notify(id ? "Usuario actualizado" : "Usuario creado");
    leerUsuarios();
  } catch (err) {
    notify(err.message, "error");
  }
});

tbodyUsuarios.addEventListener("click", async (e) => {
  const btnEditar = e.target.closest("[data-editar]");
  const btnBorrar = e.target.closest("[data-borrar]");
  if (btnEditar) {
    abrirUsuario(usuarios.find((u) => Number(u.idusuario) === Number(btnEditar.dataset.editar)));
  }
  if (btnBorrar) {
    const id = Number(btnBorrar.dataset.borrar);
    if (!confirm("¿Borrar este usuario?")) return;
    try {
      await api("api/users.php?borrar=" + id, {});
      notify("Usuario eliminado");
      leerUsuarios();
    } catch (err) {
      notify(err.message, "error");
    }
  }
});

$u("btnNuevoUsuario").addEventListener("click", () => abrirUsuario(null));
leerUsuarios();
