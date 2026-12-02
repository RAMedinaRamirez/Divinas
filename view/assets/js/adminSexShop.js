// Panel de administración del Sex Shop

const CARPETA_PRODUCTOS = "assets/images/sexShop/";
const tbodyProductos = document.getElementById("productos");
const modalProducto = document.getElementById("modalProducto");
const formProducto = document.getElementById("formProducto");
const $p = (id) => document.getElementById(id);
let productos = [];

async function leerProductos() {
  try {
    productos = await api("api/sexShop.php");
    if (!productos.length) {
      tbodyProductos.innerHTML = '<tr><td colspan="6"><div class="empty-state"><i class="bi bi-bag"></i>Aún no hay productos.</div></td></tr>';
      return;
    }
    tbodyProductos.innerHTML = productos.map((p) => `
      <tr>
        <td><img class="thumb" src="${CARPETA_PRODUCTOS + esc(p.imagenProducto)}" alt=""></td>
        <td class="fw-medium">${esc(p.producto)}</td>
        <td>${esc(formatCOP(p.precio))}</td>
        <td>${Number(p.inventario) || 0}</td>
        <td class="text-muted-soft">${esc(p.categoria || "—")}</td>
        <td class="text-end text-nowrap">
          <button type="button" class="btn btn-ghost btn-icon btn-sm" data-editar="${Number(p.idProducto)}" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></button>
          <button type="button" class="btn btn-outline-danger btn-icon btn-sm" data-borrar="${Number(p.idProducto)}" title="Borrar" aria-label="Borrar"><i class="bi bi-trash"></i></button>
        </td>
      </tr>`).join("");
  } catch (e) {
    tbodyProductos.innerHTML = `<tr><td colspan="6"><div class="empty-state"><i class="bi bi-exclamation-triangle"></i>${esc(e.message)}</div></td></tr>`;
  }
}

function abrirProducto(p) {
  formProducto.reset();
  formProducto.classList.remove("was-validated");
  const editando = Boolean(p);
  $p("modalProductoLabel").textContent = editando ? "Editar producto" : "Nuevo producto";
  $p("productoId").value = editando ? p.idProducto : "";
  $p("imagen").required = !editando;
  $p("imagenAyuda").textContent = editando ? "(déjala vacía para conservar la actual)" : "";
  const actual = $p("imagenActual");
  if (editando) {
    ["producto", "precio", "descripcion", "inventario", "categoria", "etiquetas", "producto_en", "descripcion_en"].forEach((f) => {
      $p(f).value = p[f] ?? "";
    });
    actual.src = CARPETA_PRODUCTOS + p.imagenProducto;
    actual.classList.remove("d-none");
  } else {
    actual.classList.add("d-none");
  }
  bootstrap.Modal.getOrCreateInstance(modalProducto).show();
}

formProducto.addEventListener("submit", async (e) => {
  e.preventDefault();
  if (!formProducto.checkValidity()) {
    formProducto.classList.add("was-validated");
    notify("Completa nombre, precio e imagen.", "error");
    return;
  }
  const id = $p("productoId").value;
  const ruta = id ? "api/sexShop.php?actualizar=" + Number(id) : "api/sexShop.php?insertar=1";
  try {
    await withLoading(formProducto.querySelector('[type="submit"]'), () => api(ruta, new FormData(formProducto)));
    bootstrap.Modal.getOrCreateInstance(modalProducto).hide();
    notify(id ? "Producto actualizado" : "Producto creado");
    leerProductos();
  } catch (err) {
    notify(err.message, "error");
  }
});

tbodyProductos.addEventListener("click", async (e) => {
  const btnEditar = e.target.closest("[data-editar]");
  const btnBorrar = e.target.closest("[data-borrar]");
  if (btnEditar) {
    abrirProducto(productos.find((p) => Number(p.idProducto) === Number(btnEditar.dataset.editar)));
  }
  if (btnBorrar) {
    const id = Number(btnBorrar.dataset.borrar);
    if (!confirm("¿Borrar este producto?")) return;
    try {
      await api("api/sexShop.php?borrar=" + id, {});
      notify("Producto eliminado");
      leerProductos();
    } catch (err) {
      notify(err.message, "error");
    }
  }
});

$p("btnNuevoProducto").addEventListener("click", () => abrirProducto(null));
leerProductos();
