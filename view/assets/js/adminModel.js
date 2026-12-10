// Panel de administración de modelos

const CAMPOS_TEXTO = [
  "name", "firstNameModel", "secondNameModel", "firstLastNameModel", "secondLastNameModel", "birthday",
  "telefono", "correo", "sexo", "pais", "departamento", "municipio", "localidad", "documentType", "document",
  "estatura", "peso", "contextura", "colorPiel", "tallaPantalon", "tallaBrasier", "tipoBusto",
  "colorCabello", "largoCabello", "formaCabello", "colorOjos", "velloPubico", "tatuajes",
  "perforaciones", "perfil",
  "imagen0", "imagen1", "imagen2", "imagen3", "imagen4", "imagen5", "imagen6", "imagen7", "imagen8", "imagen9",
];

const CAMPOS_SERVICIO = [
  "besos", "anal", "posicion", "cif", "cim", "handjob", "groupSex", "masaje", "striptease",
  "garganta", "oralNatural", "atencionMujeres", "atencionParejas", "besoNegro",
];

const campo = (name) => document.getElementById("edit" + name);
const tbody = document.getElementById("modelos");
const buscar = document.getElementById("buscarModelo");
const filtroEstado = document.getElementById("filtroEstado");
const modalEl = document.getElementById("editModel");
const form = document.getElementById("editModelForm");
let lista = [];

function pintarTabla() {
  const texto = buscar.value.trim().toLowerCase();
  const estado = filtroEstado.value;
  const filas = lista.filter((m) =>
    (!texto || `${m.idModel} ${m.name} ${m.municipio}`.toLowerCase().includes(texto)) &&
    (estado === "" || String(Number(m.activo)) === estado)
  );

  if (!filas.length) {
    tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><i class="bi bi-inbox"></i>No hay modelos para mostrar.</div></td></tr>';
    return;
  }

  tbody.innerHTML = filas.map((m) => {
    const id = Number(m.idModel);
    const activo = Number(m.activo) === 1;
    return `
      <tr>
        <td class="text-muted-soft">#${id}</td>
        <td class="fw-medium">${esc(m.name)}</td>
        <td>${esc(formatCOP(m.money))}</td>
        <td>${esc(m.municipio || "—")}</td>
        <td>
          <div class="form-check form-switch m-0">
            <input class="form-check-input" type="checkbox" role="switch" data-activar="${id}" ${activo ? "checked" : ""} aria-label="Activar ${esc(m.name)}">
          </div>
        </td>
        <td class="text-end text-nowrap">
          <button type="button" class="btn btn-ghost btn-icon btn-sm" data-editar="${id}" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></button>
          <button type="button" class="btn btn-outline-danger btn-icon btn-sm" data-borrar="${id}" data-nombre="${esc(m.name)}" title="Borrar" aria-label="Borrar"><i class="bi bi-trash"></i></button>
        </td>
      </tr>`;
  }).join("");
}

async function leer() {
  try {
    lista = await api("api/models.php?admin=1");
    pintarTabla();
  } catch (e) {
    tbody.innerHTML = `<tr><td colspan="6"><div class="empty-state"><i class="bi bi-exclamation-triangle"></i>${esc(e.message)}</div></td></tr>`;
  }
}

async function activar(id, activo, input) {
  try {
    await api("api/models.php?activar=" + id, { activo: activo ? 1 : 0 });
    const m = lista.find((x) => Number(x.idModel) === id);
    if (m) m.activo = activo ? 1 : 0;
    notify(activo ? "Modelo publicada en el sitio" : "Modelo ocultada del sitio");
  } catch (e) {
    input.checked = !activo;
    notify(e.message, "error");
  }
}

async function borrar(id, nombre) {
  if (!confirm(`¿Borrar definitivamente a "${nombre}" (#${id})? Esta acción no se puede deshacer.`)) return;
  try {
    await api("api/models.php?borrar=" + id, {});
    lista = lista.filter((m) => Number(m.idModel) !== id);
    pintarTabla();
    notify("Modelo eliminada");
  } catch (e) {
    notify(e.message, "error");
  }
}

function actualizarPreview(i) {
  const src = campo("imagen" + i).value.trim();
  const img = document.getElementById("previewImagen" + i);
  if (src) {
    img.src = src;
    img.classList.remove("d-none");
  } else {
    img.classList.add("d-none");
  }
}

async function editar(id) {
  form.reset();
  try {
    const m = await api("api/models.php?consultar=" + id);
    campo("IdModel").value = m.idModel;
    document.getElementById("editTituloId").textContent = "#" + m.idModel;
    campo("Money").value = Number(m.money) || "";
    campo("Activo").checked = Number(m.activo) === 1;
    CAMPOS_TEXTO.forEach((f) => {
      const el = f === "name" ? campo("Name") : campo(f);
      if (!el) return;
      const valor = m[f] ?? "";
      // Si un valor guardado no está entre las opciones del select, se añade para no perderlo
      if (el.tagName === "SELECT" && valor && ![...el.options].some((o) => o.value === valor)) {
        el.add(new Option(valor, valor));
      }
      el.value = valor;
    });
    CAMPOS_SERVICIO.forEach((f) => { campo(f).checked = m[f] === "Si"; });
    for (let i = 0; i < 10; i++) actualizarPreview(i);
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  } catch (e) {
    notify(e.message, "error");
  }
}

form.addEventListener("submit", async (e) => {
  e.preventDefault();
  if (!campo("Name").value.trim()) {
    campo("Name").focus();
    notify("El nombre artístico es obligatorio", "error");
    return;
  }
  const id = Number(campo("IdModel").value);
  const datos = {
    activo: campo("Activo").checked ? 1 : 0,
    money: Number(campo("Money").value) || 0,
  };
  CAMPOS_TEXTO.forEach((f) => {
    const el = f === "name" ? campo("Name") : campo(f);
    datos[f] = el ? el.value.trim() : "";
  });
  CAMPOS_SERVICIO.forEach((f) => { datos[f] = campo(f).checked ? "Si" : "No"; });

  try {
    await withLoading(form.querySelector('[type="submit"]'), () => api("api/models.php?actualizar=" + id, datos));
    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    notify("Datos actualizados");
    leer();
  } catch (err) {
    notify(err.message, "error");
  }
});

tbody.addEventListener("click", (e) => {
  const btnEditar = e.target.closest("[data-editar]");
  const btnBorrar = e.target.closest("[data-borrar]");
  if (btnEditar) editar(Number(btnEditar.dataset.editar));
  if (btnBorrar) borrar(Number(btnBorrar.dataset.borrar), btnBorrar.dataset.nombre);
});

tbody.addEventListener("change", (e) => {
  const sw = e.target.closest("[data-activar]");
  if (sw) activar(Number(sw.dataset.activar), sw.checked, sw);
});

for (let i = 0; i < 10; i++) {
  campo("imagen" + i).addEventListener("change", () => actualizarPreview(i));
}

// ---------- Subir / reemplazar / quitar fotos ----------

async function subirArchivos(files) {
  const fd = new FormData();
  files.forEach((f) => fd.append("files[]", f));
  const res = await fetch("uploadimages.php", { method: "POST", body: fd, credentials: "same-origin" });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || "No se pudieron subir las fotos");
  if (data.errors && data.errors.length) notify("Algunas fotos no se subieron: " + data.errors.join(" · "), "error");
  return data.files || [];
}

function ponerImagen(i, ruta) {
  campo("imagen" + i).value = ruta;
  actualizarPreview(i);
}

async function conCarga(fn) {
  modalEl.classList.add("pe-none");
  modalEl.style.opacity = "0.7";
  try {
    await fn();
  } catch (e) {
    notify(e.message || "Error al subir las fotos", "error");
  } finally {
    modalEl.classList.remove("pe-none");
    modalEl.style.opacity = "";
  }
}

// Varias fotos a la vez: ocupan los espacios vacíos (empezando por la portada, imagen 1)
const inputSubirFotos = document.getElementById("editSubirFotos");
inputSubirFotos.addEventListener("change", () => conCarga(async () => {
  const orden = [1, 0, 2, 3, 4, 5, 6, 7, 8, 9];
  const libres = orden.filter((i) => !campo("imagen" + i).value.trim());
  const files = Array.from(inputSubirFotos.files || []);
  inputSubirFotos.value = "";
  if (!files.length) return;
  if (!libres.length) {
    notify("No hay espacios libres: quita o reemplaza alguna foto.", "error");
    return;
  }
  if (files.length > libres.length) notify(`Solo hay ${libres.length} espacio(s) libre(s); se subirán las primeras.`, "error");
  const rutas = await subirArchivos(files.slice(0, libres.length));
  rutas.forEach((ruta, k) => ponerImagen(libres[k], ruta));
  if (rutas.length) notify(`${rutas.length} foto(s) agregada(s). Pulsa “Guardar cambios” para aplicarlas.`);
}));

form.addEventListener("change", (e) => {
  const input = e.target.closest("input[type=file][data-slot]");
  if (!input) return;
  const i = Number(input.dataset.slot);
  const files = Array.from(input.files || []);
  input.value = "";
  if (!files.length) return;
  conCarga(async () => {
    const rutas = await subirArchivos(files.slice(0, 1));
    if (rutas.length) {
      ponerImagen(i, rutas[0]);
      notify(`Imagen ${i} actualizada. Pulsa “Guardar cambios” para aplicarla.`);
    }
  });
});

form.addEventListener("click", (e) => {
  const btn = e.target.closest("[data-quitar]");
  if (btn) ponerImagen(Number(btn.dataset.quitar), "");
});
[buscar, filtroEstado].forEach((el) => el.addEventListener("input", pintarTabla));

leer();
