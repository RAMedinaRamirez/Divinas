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

// "?m=" = versión de la marca de agua (WATERMARK_VERSION en config/app.php): obliga a
// navegadores y CDN a pedir de nuevo las fotos cuando cambia la marca.
const MARCA = "?m=1";

// La portada es imagen1; se muestra primero y sin repetir fotos
function imagenes(m) {
  const orden = [1, 0, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
  return [...new Set(orden.map((i) => m["imagen" + i]))].filter((src) => src && src !== "n/a").map((src) => src + MARCA);
}

function videos(m) {
  return [m.video0, m.video1, m.video2].filter((src) => src && src !== "n/a");
}

function portada(m) {
  return imagenes(m)[0] || "";
}

// Si la portada no existe en el servidor, prueba con la siguiente foto; si no queda ninguna, muestra el ícono
function otraPortada(img) {
  const m = modelos.find((x) => Number(x.idModel) === Number(img.dataset.model));
  const fotos = m ? imagenes(m) : [];
  const sig = fotos.indexOf(img.getAttribute("src")) + 1;
  if (sig > 0 && sig < fotos.length) img.src = fotos[sig];
  else img.remove();
}
// El evento "error" de una imagen no burbujea: se escucha en fase de captura
// (sin onerror="..." en el HTML, que la política de seguridad CSP bloquea)
view.addEventListener("error", (e) => {
  if (e.target instanceof HTMLImageElement && e.target.dataset.model) otraPortada(e.target);
}, true);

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
          ${img ? `<img src="${esc(img)}" alt="${esc(m.name)}" loading="lazy" draggable="false" data-model="${Number(m.idModel)}">` : ""}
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
    const detalles = DETALLES.map(([key, label, fmt]) => {
      const valor = fmt ? fmt(m[key]) : t(String(m[key] ?? "").trim()); // los valores se guardan en español
      return valor ? `<div class="detail-item"><span>${esc(t(label))}</span><strong>${esc(valor)}</strong></div>` : "";
    }).join("");

    const servicios = SERVICIOS.filter(([key]) => m[key] === "Si")
      .map(([, label]) => `<span class="chip"><i class="bi bi-check2"></i>${esc(t(label))}</span>`).join("");

    modalView.innerHTML = `
      <div class="modal-body">
        <button type="button" class="pg-close" data-bs-dismiss="modal" aria-label="${esc(t("Cerrar"))}"><i class="bi bi-x-lg"></i></button>
        <div class="row g-0">
          <div class="col-lg-7">
            <div class="pg" id="perfilGaleria"></div>
          </div>
          <div class="col-lg-5">
            <div class="model-details">
              <div class="model-head">
                <span class="eyebrow mb-1">${esc(t("Perfil"))}</span>
                <h2 id="modelModalTitle">${esc(m.name)}</h2>
                ${m.municipio ? `<span class="text-muted-soft"><i class="bi bi-geo-alt me-1"></i>${esc(m.municipio)}</span>` : ""}
              </div>
              <div class="mt-3"><span class="chip chip-gold"><i class="bi bi-clock"></i>${esc(formatCOP(m.money))} / ${esc(t("hora"))}</span></div>
              ${detalles ? `<div class="detail-grid">${detalles}</div>` : ""}
              ${servicios ? `<h3 class="subheading">${esc(t("Servicios"))}</h3><div class="services-list">${servicios}</div>` : ""}
              ${m.perfil ? `<h3 class="subheading">${esc(t("Algo sobre mí"))}</h3><p class="bio">${esc(m.perfil)}</p>` : ""}
              <div class="model-cta d-flex flex-column flex-sm-row gap-2">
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
    galeria = new GaleriaPerfil(document.getElementById("perfilGaleria"), m);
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

// ---------- Galería del perfil ----------
// Visor grande con flechas, contador y pantalla completa; pestañas Fotos / Videos;
// tira de miniaturas abajo. Se navega con clic, flechas del teclado o deslizando el dedo.

let galeria = null;

class GaleriaPerfil {
  constructor(root, m) {
    this.root = root;
    this.nombre = m.name;
    this.items = {
      fotos: imagenes(m).map((src) => ({ src, video: false })),
      videos: videos(m).map((src) => ({ src, video: true })),
    };
    this.tab = this.items.fotos.length ? "fotos" : "videos";
    this.i = 0;
    this.render();

    root.addEventListener("click", (e) => {
      const b = e.target.closest("[data-pg]");
      if (!b) return;
      const accion = b.dataset.pg;
      if (accion === "prev") this.ir(this.i - 1);
      if (accion === "next") this.ir(this.i + 1);
      if (accion === "thumb") this.ir(Number(b.dataset.i));
      if (accion === "tab") this.cambiarTab(b.dataset.tab);
      if (accion === "full") this.pantallaCompleta();
    });

    // Si una foto o video no existe en el servidor, se quita de la galería en vez de mostrar un hueco
    // (los eventos "error" no burbujean: se escuchan en fase de captura)
    root.addEventListener("error", (e) => {
      const el = e.target;
      if (el.tagName === "IMG" || el.tagName === "VIDEO") this.quitarRota((el.getAttribute("src") || "").replace(/#.*$/, ""));
    }, true);

    // Deslizar con el dedo en celulares (no en videos, para no chocar con sus controles)
    const stage = root.querySelector(".pg-stage");
    let x0 = null;
    stage.addEventListener("touchstart", (e) => {
      x0 = e.target.closest("video") ? null : e.touches[0].clientX;
    }, { passive: true });
    stage.addEventListener("touchend", (e) => {
      if (x0 === null) return;
      const dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 40) this.ir(this.i + (dx < 0 ? 1 : -1));
      x0 = null;
    });
  }

  get lista() {
    return this.items[this.tab];
  }

  etiqueta(it, i) {
    return t(it.video ? "Video {n}" : "Foto {n}", { n: i + 1 });
  }

  ir(i) {
    const n = this.lista.length;
    if (!n) return;
    this.i = (i + n) % n; // al pasar la última vuelve a la primera
    this.pintarVisor();
    this.marcarMiniatura();
  }

  quitarRota(src) {
    const actual = this.lista[this.i];
    let cambio = false;
    for (const tab of ["fotos", "videos"]) {
      const antes = this.items[tab].length;
      this.items[tab] = this.items[tab].filter((it) => it.src !== src);
      cambio = cambio || this.items[tab].length !== antes;
    }
    if (!cambio) return;
    if (!this.lista.length) this.tab = this.items.fotos.length ? "fotos" : "videos";
    const pos = actual ? this.lista.indexOf(actual) : -1;
    this.i = pos >= 0 ? pos : Math.min(this.i, Math.max(0, this.lista.length - 1));
    this.render();
  }

  cambiarTab(tab) {
    if (tab === this.tab || !this.items[tab].length) return;
    this.tab = tab;
    this.i = 0;
    this.render();
  }

  pantallaCompleta() {
    const stage = this.root.querySelector(".pg-stage");
    if (document.fullscreenElement) document.exitFullscreen();
    else if (stage.requestFullscreen) stage.requestFullscreen().catch(() => {});
  }

  pausar() {
    this.root.querySelectorAll("video").forEach((v) => v.pause());
  }

  render() {
    const { fotos, videos: vids } = this.items;
    if (!fotos.length && !vids.length) {
      this.root.innerHTML = `<div class="pg-empty"><i class="bi bi-image"></i>${esc(t("Sin fotos por ahora"))}</div>`;
      return;
    }
    const tab = (id, icono, texto, n) => `
      <button type="button" class="pg-tab ${this.tab === id ? "active" : ""}" data-pg="tab" data-tab="${id}"
              role="tab" aria-selected="${this.tab === id}" ${n ? "" : "disabled"}>
        <i class="bi ${icono}"></i>${esc(t(texto))}<span class="pg-tab-count">${n}</span>
      </button>`;
    const varios = this.lista.length > 1;

    this.root.innerHTML = `
      ${vids.length ? `<div class="pg-tabs" role="tablist" aria-label="${esc(t("Galería"))}">
        ${tab("fotos", "bi-images", "Fotos", fotos.length)}
        ${tab("videos", "bi-play-circle-fill", "Videos", vids.length)}
      </div>` : ""}
      <div class="pg-stage">
        <div class="pg-media"></div>
        ${varios ? `
          <button type="button" class="pg-nav pg-prev" data-pg="prev" aria-label="${esc(t("Anterior"))}"><i class="bi bi-chevron-left"></i></button>
          <button type="button" class="pg-nav pg-next" data-pg="next" aria-label="${esc(t("Siguiente"))}"><i class="bi bi-chevron-right"></i></button>` : ""}
        <span class="pg-counter" aria-live="polite"></span>
        <button type="button" class="pg-full" data-pg="full" aria-label="${esc(t("Pantalla completa"))}" title="${esc(t("Pantalla completa"))}"><i class="bi bi-arrows-fullscreen"></i></button>
      </div>
      ${varios ? `<div class="pg-thumbs">${this.lista.map((it, i) => `
        <button type="button" class="pg-thumb" data-pg="thumb" data-i="${i}" aria-label="${esc(this.etiqueta(it, i))}">
          ${it.video
            ? `<video src="${esc(it.src)}#t=0.5" preload="metadata" muted playsinline tabindex="-1"></video><span class="pg-play"><i class="bi bi-play-fill"></i></span>`
            : `<img src="${esc(it.src)}" alt="" loading="lazy" draggable="false">`}
        </button>`).join("")}</div>` : ""}`;
    this.pintarVisor();
    this.marcarMiniatura();
  }

  pintarVisor() {
    const it = this.lista[this.i];
    const media = this.root.querySelector(".pg-media");
    const alt = `${this.nombre} - ${this.etiqueta(it, this.i)}`;
    media.innerHTML = it.video
      ? `<video src="${esc(it.src)}" controls controlslist="nodownload" playsinline preload="metadata" aria-label="${esc(alt)}"></video>`
      : `<img src="${esc(it.src)}" alt="${esc(alt)}" draggable="false">`;
    this.root.querySelector(".pg-stage").classList.toggle("is-video", it.video);
    media.classList.remove("pg-fade");
    void media.offsetWidth; // reinicia la animación
    media.classList.add("pg-fade");
    this.root.querySelector(".pg-counter").textContent = `${this.i + 1} / ${this.lista.length}`;
    // Precarga la siguiente foto para que el cambio sea instantáneo
    const sig = this.lista[(this.i + 1) % this.lista.length];
    if (sig && !sig.video) new Image().src = sig.src;
  }

  marcarMiniatura() {
    this.root.querySelectorAll(".pg-thumb").forEach((b, i) => {
      const activa = i === this.i;
      b.classList.toggle("active", activa);
      b.setAttribute("aria-current", activa ? "true" : "false");
      if (activa) b.scrollIntoView({ block: "nearest", inline: "center", behavior: "smooth" });
    });
  }
}

const perfilModal = document.getElementById("modelModal");
// Flechas del teclado mientras el perfil está abierto
document.addEventListener("keydown", (e) => {
  if (!galeria || !perfilModal.classList.contains("show")) return;
  if (["INPUT", "TEXTAREA", "SELECT", "VIDEO"].includes(e.target.tagName)) return;
  if (e.key === "ArrowLeft") galeria.ir(galeria.i - 1);
  if (e.key === "ArrowRight") galeria.ir(galeria.i + 1);
});
// Al cerrar el perfil se detiene cualquier video
perfilModal.addEventListener("hidden.bs.modal", () => {
  if (galeria) galeria.pausar();
  galeria = null;
});

view.addEventListener("click", (e) => {
  const card = e.target.closest(".model-card");
  if (card) abrirModelo(card.dataset.id);
});
[filtroNombre, filtroCiudad, orden].forEach((el) => el.addEventListener("input", render));

cargarModelos();
