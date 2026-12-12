// Catálogo público de modelos

const SERVICIOS = [
  ["besos", "Besos tipo novia"],
  ["anal", "Sexo anal"],
  ["posicion", "Oral mutuo"],
  ["cif", "Corrida en la cara (CIF)"],
  ["cim", "Corrida en la boca (CIM)"],
  ["handjob", "Estimulación manual"],
  ["groupSex", "Sexo en grupo"],
  ["masaje", "Masaje erótico"],
  ["striptease", "Striptease"],
  ["garganta", "Garganta profunda"],
  ["oralNatural", "Oral natural"],
  ["atencionMujeres", "Atención a mujeres"],
  ["atencionParejas", "Atención a parejas"],
  ["besoNegro", "Beso negro"],
];

const DETALLES = [
  ["edad", "Edad", (v) => (v ? t("{n} años", { n: v }) : "")],
  ["estatura", "Estatura"],
  ["contextura", "Contextura"],
  ["tallaBrasier", "Busto"],
  ["tipoBusto", "Tipo de busto"],
  ["tallaPantalon", "Pantalón"],
  ["colorCabello", "Cabello"],
  ["colorOjos", "Ojos"],
  ["colorPiel", "Piel"],
  ["tatuajes", "Tatuajes"],
  ["perforaciones", "Perforaciones", (v) => (v === "Si" ? t("Sí") : v === "No" ? t("No") : "")],
  ["pais", "Nacionalidad"],
  ["municipio", "Ciudad"],
];

let modelos = [];
const view = document.getElementById("modelsView");
const filtroNombre = document.getElementById("filtroNombre");
const filtroCiudad = document.getElementById("filtroCiudad");
const orden = document.getElementById("orden");
const contador = document.getElementById("contador");

// La portada es imagen1; se muestra primero y sin repetir fotos
function imagenes(m) {
  const orden = [1, 0, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
  return [...new Set(orden.map((i) => m["imagen" + i]))].filter((src) => src && src !== "n/a");
}

function videos(m) {
  return [m.video0, m.video1, m.video2].filter((src) => src && src !== "n/a");
}

function portada(m) {
  return imagenes(m)[0] || "";
}

function render() {
  const texto = filtroNombre.value.trim().toLowerCase();
  const ciudad = filtroCiudad.value;
  let lista = modelos.filter((m) =>
    (!texto || String(m.name).toLowerCase().includes(texto)) &&
    (!ciudad || m.municipio === ciudad)
  );

  const sorters = {
    "precio-asc": (a, b) => (Number(a.money) || Infinity) - (Number(b.money) || Infinity),
    "precio-desc": (a, b) => (Number(b.money) || 0) - (Number(a.money) || 0),
    "edad-asc": (a, b) => (a.edad || 99) - (b.edad || 99),
  };
  if (sorters[orden.value]) lista = [...lista].sort(sorters[orden.value]);

  contador.textContent = t(lista.length === 1 ? "{n} modelo" : "{n} modelos", { n: lista.length });

  if (!lista.length) {
    view.innerHTML = `<div class="col-12 empty-state"><i class="bi bi-search-heart"></i>${esc(t("No hay modelos que coincidan con tu búsqueda."))}</div>`;
    return;
  }

  view.innerHTML = lista.map((m) => {
    const img = portada(m);
    return `
      <div class="col-6 col-md-4 col-xl-3">
        <button type="button" class="model-card" data-id="${Number(m.idModel)}" aria-label="${esc(t("Ver perfil de {nombre}", { nombre: m.name }))}">
          <span class="no-photo"><i class="bi bi-person"></i></span>
          ${img ? `<img src="${esc(img)}" alt="${esc(m.name)}" loading="lazy" draggable="false" onerror="this.remove()">` : ""}
          ${Number(m.money) ? `<span class="chip chip-gold price-tag">${esc(formatCOP(m.money))}</span>` : ""}
          ${videos(m).length ? `<span class="chip video-tag" title="${esc(t("Tiene videos"))}"><i class="bi bi-camera-video-fill"></i>${videos(m).length}</span>` : ""}
          <div class="overlay-info">
            <h3 class="model-name">${esc(m.name)}</h3>
            <div class="meta">
              ${m.municipio ? `<span><i class="bi bi-geo-alt"></i>${esc(m.municipio)}</span>` : ""}
              ${m.edad ? `<span><i class="bi bi-calendar-heart"></i>${esc(t("{n} años", { n: m.edad }))}</span>` : ""}
            </div>
          </div>
        </button>
      </div>`;
  }).join("");
}

async function cargarModelos() {
  try {
    modelos = await api("api/models.php");
    const ciudades = [...new Set(modelos.map((m) => m.municipio).filter(Boolean))].sort();
    filtroCiudad.insertAdjacentHTML("beforeend", ciudades.map((c) => `<option value="${esc(c)}">${esc(c)}</option>`).join(""));
    render();
  } catch (e) {
    console.error(e);
    view.innerHTML = `<div class="col-12 empty-state"><i class="bi bi-wifi-off"></i>${esc(t("No pudimos cargar las modelos. Intenta de nuevo más tarde."))}</div>`;
  }
}

async function abrirModelo(id) {
  const modalEl = document.getElementById("modelModal");
  const modalView = document.getElementById("modalView");
  modalView.innerHTML = `<div class="p-5 text-center"><div class="spinner-border text-warning" role="status"><span class="visually-hidden">${esc(t("Cargando..."))}</span></div></div>`;
  bootstrap.Modal.getOrCreateInstance(modalEl).show();

  try {
    const m = await api("api/models.php?consultar=" + Number(id));
    // Fotos primero y luego los videos, todos en el mismo carrusel
    const fotos = imagenes(m);
    const imgs = fotos.map((src) => ({ src, video: false })).concat(videos(m).map((src) => ({ src, video: true })));
    const etiqueta = (it, i) => it.video
      ? t("Video {n}", { n: i - fotos.length + 1 })
      : t("Foto {n}", { n: i + 1 });
    const slides = imgs.map((it, i) => `
      <div class="carousel-item ${i === 0 ? "active" : ""}">
        ${it.video
          ? `<video src="${esc(it.src)}" controls playsinline preload="metadata" aria-label="${esc(m.name)} - ${esc(etiqueta(it, i))}"></video>`
          : `<img src="${esc(it.src)}" alt="${esc(m.name)} - ${esc(etiqueta(it, i))}" draggable="false">`}
      </div>`).join("");
    const indicadores = imgs.length > 1
      ? `<div class="carousel-indicators">${imgs.map((it, i) => `<button type="button" data-bs-target="#galeriaModelo" data-bs-slide-to="${i}" ${i === 0 ? 'class="active" aria-current="true"' : ""} aria-label="${esc(etiqueta(it, i))}"></button>`).join("")}</div>`
      : "";
    const controles = imgs.length > 1
      ? `<button class="carousel-control-prev" type="button" data-bs-target="#galeriaModelo" data-bs-slide="prev"><span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">${esc(t("Anterior"))}</span></button>
         <button class="carousel-control-next" type="button" data-bs-target="#galeriaModelo" data-bs-slide="next"><span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">${esc(t("Siguiente"))}</span></button>`
      : "";

    const detalles = DETALLES.map(([key, label, fmt]) => {
      const valor = fmt ? fmt(m[key]) : t(String(m[key] ?? "").trim()); // los valores se guardan en español
      return valor ? `<div class="detail-item"><span>${esc(t(label))}</span><strong>${esc(valor)}</strong></div>` : "";
    }).join("");

    const servicios = SERVICIOS.filter(([key]) => m[key] === "Si")
      .map(([, label]) => `<span class="chip"><i class="bi bi-check2"></i>${esc(t(label))}</span>`).join("");

    modalView.innerHTML = `
      <div class="modal-body">
        <div class="row g-0">
          <div class="col-lg-6">
            <div class="model-gallery">
              ${imgs.length
                ? `<div id="galeriaModelo" class="carousel slide" data-bs-ride="false">${indicadores}<div class="carousel-inner">${slides}</div>${controles}</div>`
                : '<div class="h-100 d-flex align-items-center justify-content-center text-muted-soft" style="min-height:inherit"><i class="bi bi-image" style="font-size:3rem"></i></div>'}
            </div>
          </div>
          <div class="col-lg-6">
            <div class="model-details">
              <div class="d-flex justify-content-between align-items-start gap-3">
                <div>
                  <span class="eyebrow mb-1">${esc(t("Perfil"))}</span>
                  <h2 id="modelModalTitle">${esc(m.name)}</h2>
                  ${m.municipio ? `<span class="text-muted-soft"><i class="bi bi-geo-alt me-1"></i>${esc(m.municipio)}</span>` : ""}
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="${esc(t("Cerrar"))}"></button>
              </div>
              <div class="mt-3"><span class="chip chip-gold"><i class="bi bi-clock"></i>${esc(formatCOP(m.money))} / ${esc(t("hora"))}</span></div>
              ${detalles ? `<div class="detail-grid">${detalles}</div>` : ""}
              ${servicios ? `<h3 class="subheading">${esc(t("Servicios"))}</h3><div class="services-list">${servicios}</div>` : ""}
              ${m.perfil ? `<h3 class="subheading">${esc(t("Algo sobre mí"))}</h3><p class="bio">${esc(m.perfil)}</p>` : ""}
              <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                <a class="btn btn-whatsapp flex-fill" target="_blank" rel="noopener"
                   href="${esc(waLink(t("Hola {nombre}, te encontré en divinasvip.com y me gustaría reservar contigo un servicio", { nombre: m.name })))}">
                  <i class="bi bi-whatsapp me-2"></i>${esc(t("Reservar por WhatsApp"))}
                </a>
                <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">${esc(t("Cerrar"))}</button>
              </div>
            </div>
          </div>
        </div>
      </div>`;
  } catch (e) {
    console.error(e);
    modalView.innerHTML = `
      <div class="modal-body p-5 text-center">
        <i class="bi bi-exclamation-circle text-warning" style="font-size:2.5rem"></i>
        <p class="mt-3">${esc(t("No pudimos cargar este perfil."))}</p>
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">${esc(t("Cerrar"))}</button>
      </div>`;
  }
}

// Un video deja de sonar al pasar a otra diapositiva o al cerrar el perfil
const pausarVideos = () => document.querySelectorAll("#modelModal video").forEach((v) => v.pause());
document.getElementById("modelModal").addEventListener("slide.bs.carousel", pausarVideos);
document.getElementById("modelModal").addEventListener("hidden.bs.modal", pausarVideos);

view.addEventListener("click", (e) => {
  const card = e.target.closest(".model-card");
  if (card) abrirModelo(card.dataset.id);
});
[filtroNombre, filtroCiudad, orden].forEach((el) => el.addEventListener("input", render));

cargarModelos();
