// Panel de administración de servicios (tarjetas del inicio)

const CARPETA_SERVICIOS = "assets/images/service/";
const tbodyServicios = document.getElementById("servicios");
const modalServicio = document.getElementById("modalServicio");
const formServicio = document.getElementById("formServicio");
let servicios = [];

async function leerServicios() {
  try {
    servicios = await api("api/services.php");
    if (!servicios.length) {
      tbodyServicios.innerHTML = '<tr><td colspan="5"><div class="empty-state"><i class="bi bi-grid"></i>Aún no hay servicios.</div></td></tr>';
      return;
    }
    tbodyServicios.innerHTML = servicios.map((s) => `
      <tr>
        <td><img class="thumb" src="${CARPETA_SERVICIOS + esc(s.imagen)}" alt=""></td>
        <td class="fw-medium">${esc(s.titulo)}</td>
        <td><div class="truncate text-muted-soft">${esc(s.descripcion)}</div></td>
        <td class="text-muted-soft">${esc(s.linkService || "—")}</td>
        <td class="text-end text-nowrap">
          <button type="button" class="btn btn-ghost btn-icon btn-sm" data-editar="${Number(s.id)}" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></button>
          <button type="button" class="btn btn-outline-danger btn-icon btn-sm" data-borrar="${Number(s.id)}" title="Borrar" aria-label="Borrar"><i class="bi bi-trash"></i></button>
        </td>
      </tr>`).join("");
  } catch (e) {
    tbodyServicios.innerHTML = `<tr><td colspan="5"><div class="empty-state"><i class="bi bi-exclamation-triangle"></i>${esc(e.message)}</div></td></tr>`;
  }
}

function abrirFormulario(servicio) {
  formServicio.reset();
  formServicio.classList.remove("was-validated");
  const editando = Boolean(servicio);
  document.getElementById("modalServicioLabel").textContent = editando ? "Editar servicio" : "Nuevo servicio";
  document.getElementById("servicioId").value = editando ? servicio.id : "";
  document.getElementById("imagen").required = !editando;
  document.getElementById("imagenAyuda").textContent = editando ? "(déjala vacía para conservar la actual)" : "";
  const actual = document.getElementById("imagenActual");
  if (editando) {
    document.getElementById("titulo").value = servicio.titulo || "";
    document.getElementById("linkService").value = servicio.linkService || "";
    document.getElementById("descripcion").value = servicio.descripcion || "";
    document.getElementById("titulo_en").value = servicio.titulo_en || "";
    document.getElementById("descripcion_en").value = servicio.descripcion_en || "";
    actual.src = CARPETA_SERVICIOS + servicio.imagen;
    actual.classList.remove("d-none");
  } else {
    actual.classList.add("d-none");
  }
  bootstrap.Modal.getOrCreateInstance(modalServicio).show();
}

formServicio.addEventListener("submit", async (e) => {
  e.preventDefault();
  if (!formServicio.checkValidity()) {
    formServicio.classList.add("was-validated");
    notify("Completa título, descripción e imagen.", "error");
    return;
  }
  const id = document.getElementById("servicioId").value;
  const ruta = id ? "api/services.php?actualizar=" + Number(id) : "api/services.php?insertar=1";
  try {
    await withLoading(formServicio.querySelector('[type="submit"]'), () => api(ruta, new FormData(formServicio)));
    bootstrap.Modal.getOrCreateInstance(modalServicio).hide();
    notify(id ? "Servicio actualizado" : "Servicio creado");
    leerServicios();
  } catch (err) {
    notify(err.message, "error");
  }
});

tbodyServicios.addEventListener("click", async (e) => {
  const btnEditar = e.target.closest("[data-editar]");
  const btnBorrar = e.target.closest("[data-borrar]");
  if (btnEditar) {
    abrirFormulario(servicios.find((s) => Number(s.id) === Number(btnEditar.dataset.editar)));
  }
  if (btnBorrar) {
    const id = Number(btnBorrar.dataset.borrar);
    if (!confirm("¿Borrar este servicio?")) return;
    try {
      await api("api/services.php?borrar=" + id, {});
      notify("Servicio eliminado");
      leerServicios();
    } catch (err) {
      notify(err.message, "error");
    }
  }
});

document.getElementById("btnNuevoServicio").addEventListener("click", () => abrirFormulario(null));
leerServicios();
