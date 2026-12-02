// Tienda pública del Sex Shop

const RUTA_IMG_PRODUCTOS = "assets/images/sexShop/";
const shopView = document.getElementById("shopView");
const buscarProducto = document.getElementById("buscarProducto");
const categoriasEl = document.getElementById("categorias");
let productosTienda = [];
let categoriaActiva = "";

function pintarCategorias() {
  const cats = [...new Set(productosTienda.map((p) => (p.categoria || "").trim()).filter(Boolean))].sort();
  categoriasEl.innerHTML = ["", ...cats].map((c) =>
    `<button type="button" class="btn btn-ghost btn-sm ${c === categoriaActiva ? "active" : ""}" data-cat="${esc(c)}">${c ? esc(t(c)) : esc(t("Todos"))}</button>`
  ).join("");
}

function pintarProductos() {
  const texto = buscarProducto.value.trim().toLowerCase();
  const lista = productosTienda.filter((p) =>
    (!categoriaActiva || (p.categoria || "").trim() === categoriaActiva) &&
    (!texto || `${p.producto} ${loc(p, "producto")} ${p.etiquetas} ${loc(p, "descripcion")}`.toLowerCase().includes(texto))
  );
  if (!lista.length) {
    shopView.innerHTML = `<div class="col-12 empty-state"><i class="bi bi-bag-x"></i>${esc(t("No encontramos productos."))}</div>`;
    return;
  }
  shopView.innerHTML = lista.map((p) => `
    <div class="col-6 col-md-4 col-lg-3 reveal">
      <article class="glass-card product-card">
        <div class="media"><img src="${RUTA_IMG_PRODUCTOS + esc(p.imagenProducto)}" alt="${esc(loc(p, "producto"))}" loading="lazy"></div>
        <div class="body">
          <h3>${esc(loc(p, "producto"))}</h3>
          <div class="price">${esc(formatCOP(p.precio))}</div>
          <button type="button" class="btn btn-outline-gold btn-sm" data-producto="${Number(p.idProducto)}">${esc(t("Ver detalles"))}</button>
        </div>
      </article>
    </div>`).join("");
  observeReveal(shopView);
}

function verDetalle(id) {
  const p = productosTienda.find((x) => Number(x.idProducto) === id);
  if (!p) return;
  document.getElementById("detalleProducto").innerHTML = `
    <div class="modal-header">
      <h5 class="modal-title" id="detproductLabel">${esc(loc(p, "producto"))}</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="${esc(t("Cerrar"))}"></button>
    </div>
    <div class="modal-body">
      <div class="row g-4 align-items-center">
        <div class="col-md-6"><img src="${RUTA_IMG_PRODUCTOS + esc(p.imagenProducto)}" alt="${esc(loc(p, "producto"))}" class="w-100 rounded bg-white"></div>
        <div class="col-md-6">
          <div class="price fs-3 text-gold fw-semibold mb-2">${esc(formatCOP(p.precio))}</div>
          ${p.categoria ? `<span class="chip mb-3"><i class="bi bi-tag"></i>${esc(t(p.categoria))}</span>` : ""}
          <p class="text-muted-soft" style="white-space: pre-line">${esc(loc(p, "descripcion"))}</p>
          <p class="small ${Number(p.inventario) > 0 ? "text-success" : "text-danger"}">
            ${esc(t(Number(p.inventario) > 0 ? "Disponible" : "Agotado"))}
          </p>
          <a class="btn btn-whatsapp w-100" target="_blank" rel="noopener"
             href="${esc(waLink(t("Hola, me interesa el producto \"{producto}\" que vi en divinasvip.com", { producto: loc(p, "producto") })))}">
            <i class="bi bi-whatsapp me-2"></i>${esc(t("Pedir por WhatsApp"))}
          </a>
        </div>
      </div>
    </div>`;
  bootstrap.Modal.getOrCreateInstance(document.getElementById("detproduct")).show();
}

categoriasEl.addEventListener("click", (e) => {
  const btn = e.target.closest("[data-cat]");
  if (!btn) return;
  categoriaActiva = btn.dataset.cat;
  pintarCategorias();
  pintarProductos();
});
shopView.addEventListener("click", (e) => {
  const btn = e.target.closest("[data-producto]");
  if (btn) verDetalle(Number(btn.dataset.producto));
});
buscarProducto.addEventListener("input", pintarProductos);

(async function () {
  try {
    productosTienda = await api("api/sexShop.php");
    pintarCategorias();
    pintarProductos();
  } catch (e) {
    console.error(e);
    shopView.innerHTML = `<div class="col-12 empty-state"><i class="bi bi-wifi-off"></i>${esc(t("No pudimos cargar la tienda."))}</div>`;
  }
})();
