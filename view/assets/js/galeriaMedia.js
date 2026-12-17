// Fotos y videos de una modelo: subida, miniaturas, portada y borrado.
// Lo usan el formulario "Trabaja con nosotras" (workus.js) y el panel de administración (adminModel.js).
//
//   const galeria = new GaleriaMedia(document.getElementById("galeria"));
//   galeria.cargar(modelo);          // rutas ya guardadas (panel)
//   galeria.valores();               // { imagen0..imagen11, video0..video2 } para enviar a la API
//   galeria.ocupada();               // true mientras se sube algún archivo
//
// El HTML del contenedor lo genera media_uploader() en form_helpers.php.

const MEDIA = Object.assign({
  maxFotos: 12,
  maxVideos: 3,
  maxFoto: 5 * 1024 * 1024,
  maxVideo: 50 * 1024 * 1024,
  tiposFoto: ["image/jpeg", "image/png", "image/gif", "image/webp"],
  tiposVideo: ["video/mp4", "video/webm", "video/quicktime"],
}, window.MEDIA_LIMITS || {});

// Se añade a las URLs de las miniaturas (no a las rutas guardadas): así el navegador no muestra
// copias antiguas de su caché y se ve solo lo que de verdad existe en el servidor.
const MEDIA_VERSION = "?m=1";

// La portada histórica es imagen1: la primera foto de la lista se guarda ahí
const ORDEN_FOTOS = [1, 0, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];

class GaleriaMedia {
  constructor(root) {
    this.root = root;
    this.input = root.querySelector("input[type=file]");
    this.dropzone = root.querySelector(".dropzone");
    this.listaFotos = root.querySelector("[data-lista=fotos]");
    this.listaVideos = root.querySelector("[data-lista=videos]");
    this.contador = root.querySelector("[data-contador]");
    this.fotos = [];   // { path, nuevo }  nuevo = subido ahora y aún sin guardar en la modelo
    this.videos = [];
    this.subiendo = []; // { id, nombre, tipo, progreso }
    this.cola = Promise.resolve();

    ["dragenter", "dragover"].forEach((ev) => this.dropzone.addEventListener(ev, (e) => {
      e.preventDefault();
      this.dropzone.classList.add("is-dragover");
    }));
    ["dragleave", "drop"].forEach((ev) => this.dropzone.addEventListener(ev, (e) => {
      e.preventDefault();
      this.dropzone.classList.remove("is-dragover");
    }));
    this.dropzone.addEventListener("drop", (e) => this.agregar(e.dataTransfer.files));
    this.input.addEventListener("change", () => {
      this.agregar(this.input.files);
      this.input.value = "";
    });
    root.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-accion]");
      if (!btn) return;
      e.preventDefault();
      const lista = btn.dataset.tipo === "video" ? this.videos : this.fotos;
      const i = Number(btn.dataset.i);
      if (btn.dataset.accion === "quitar") this.quitar(lista, i);
      if (btn.dataset.accion === "portada") this.hacerPortada(i);
    });
    this.render();
  }

  /** Carga las fotos y videos guardados de una modelo (sin duplicados ni "n/a"). */
  cargar(m) {
    const limpiar = (rutas) => [...new Set(rutas.map((r) => String(r || "").trim()))]
      .filter((r) => r && r !== "n/a")
      .map((path) => ({ path, nuevo: false }));
    this.fotos = limpiar(ORDEN_FOTOS.map((i) => m["imagen" + i])).slice(0, MEDIA.maxFotos);
    this.videos = limpiar([0, 1, 2].map((i) => m["video" + i])).slice(0, MEDIA.maxVideos);
    this.subiendo = [];
    this.render();
  }

  valores() {
    const datos = {};
    ORDEN_FOTOS.forEach((slot, k) => { datos["imagen" + slot] = this.fotos[k] ? this.fotos[k].path : ""; });
    for (let i = 0; i < MEDIA.maxVideos; i++) datos["video" + i] = this.videos[i] ? this.videos[i].path : "";
    return datos;
  }

  ocupada() {
    return this.subiendo.length > 0;
  }

  /** Revisa tipo, tamaño y cupo; luego sube los archivos de uno en uno. */
  agregar(fileList) {
    const archivos = Array.from(fileList || []);
    if (!archivos.length) return;
    let libresFotos = MEDIA.maxFotos - this.fotos.length - this.subiendo.filter((s) => s.tipo === "imagen").length;
    let libresVideos = MEDIA.maxVideos - this.videos.length - this.subiendo.filter((s) => s.tipo === "video").length;
    const errores = [];

    archivos.forEach((f) => {
      const esVideo = MEDIA.tiposVideo.includes(f.type) || /\.(mp4|webm|mov)$/i.test(f.name);
      const esFoto = !esVideo && (MEDIA.tiposFoto.includes(f.type) || /\.(jpe?g|png|gif|webp)$/i.test(f.name));
      if (!esVideo && !esFoto) return errores.push(t("{archivo}: formato no permitido", { archivo: f.name }));
      if (esFoto && f.size > MEDIA.maxFoto) return errores.push(t("{archivo}: la foto supera los 5 MB", { archivo: f.name }));
      if (esVideo && f.size > MEDIA.maxVideo) return errores.push(t("{archivo}: el video supera los 50 MB", { archivo: f.name }));
      if (esFoto && libresFotos <= 0) return errores.push(t("{archivo}: ya tienes el máximo de {n} fotos", { archivo: f.name, n: MEDIA.maxFotos }));
      if (esVideo && libresVideos <= 0) return errores.push(t("{archivo}: ya tienes el máximo de {n} videos", { archivo: f.name, n: MEDIA.maxVideos }));
      if (esFoto) libresFotos--; else libresVideos--;

      const tarea = { id: Math.random().toString(36).slice(2), nombre: f.name, tipo: esVideo ? "video" : "imagen", progreso: 0 };
      this.subiendo.push(tarea);
      this.cola = this.cola.then(() => this.subir(f, tarea));
    });

    if (errores.length) notify(errores.join(" · "), "error");
    this.render();
  }

  /** Sube un archivo mostrando el porcentaje (XMLHttpRequest permite ver el progreso). */
  subir(file, tarea) {
    return new Promise((resolve) => {
      const fd = new FormData();
      fd.append("files[]", file);
      const xhr = new XMLHttpRequest();
      xhr.open("POST", "uploadimages.php");
      xhr.withCredentials = true;
      xhr.setRequestHeader("X-CSRF-Token", csrfToken());
      xhr.upload.addEventListener("progress", (e) => {
        if (!e.lengthComputable) return;
        tarea.progreso = Math.round((e.loaded / e.total) * 100);
        const barra = this.root.querySelector(`[data-tarea="${tarea.id}"] .media-progress span`);
        if (barra) barra.style.width = tarea.progreso + "%";
      });
      xhr.addEventListener("loadend", () => {
        let data = {};
        try { data = JSON.parse(xhr.responseText); } catch (e) { /* respuesta no JSON */ }
        this.subiendo = this.subiendo.filter((s) => s !== tarea);
        if (xhr.status >= 200 && xhr.status < 300) {
          (data.files || []).forEach((f) => {
            const lista = f.tipo === "video" ? this.videos : this.fotos;
            lista.push({ path: f.path, nuevo: true });
          });
          if (data.errors && data.errors.length) notify(data.errors.join(" · "), "error");
        } else {
          notify(tarea.nombre + ": " + (data.error || t("No se pudo subir el archivo")), "error");
        }
        this.render();
        resolve();
      });
      xhr.send(fd);
    });
  }

  /** Quita una foto o video. Si se acaba de subir, también se borra del servidor. */
  quitar(lista, i) {
    const item = lista[i];
    if (!item) return;
    lista.splice(i, 1);
    if (item.nuevo) {
      const fd = new FormData();
      fd.append("borrar", item.path);
      fetch("uploadimages.php", { method: "POST", body: fd, credentials: "same-origin", headers: { "X-CSRF-Token": csrfToken() } }).catch(() => {});
    }
    this.render();
  }

  /** Tras guardar: lo subido ya pertenece a la modelo. */
  confirmar() {
    this.fotos.concat(this.videos).forEach((it) => { it.nuevo = false; });
  }

  /** Al cancelar: borra del servidor lo que se subió y no se guardó. */
  descartarNuevos() {
    [this.fotos, this.videos].forEach((lista) => {
      for (let i = lista.length - 1; i >= 0; i--) if (lista[i].nuevo) this.quitar(lista, i);
    });
  }

  hacerPortada(i) {
    if (i <= 0 || !this.fotos[i]) return;
    this.fotos.unshift(this.fotos.splice(i, 1)[0]);
    this.render();
  }

  render() {
    const pendientes = (tipo) => this.subiendo.filter((s) => s.tipo === tipo).map((s) => `
      <li class="media-thumb is-loading" data-tarea="${s.id}">
        <div class="media-loading"><div class="spinner-border spinner-border-sm text-warning" role="status"></div>
          <small>${esc(s.nombre)}</small></div>
        <div class="media-progress"><span style="width:${s.progreso}%"></span></div>
      </li>`).join("");

    this.listaFotos.innerHTML = this.fotos.map((f, i) => `
      <li class="media-thumb">
        <img src="${esc(f.path + MEDIA_VERSION)}" alt="${esc(t("Foto {n}", { n: i + 1 }))}" loading="lazy">
        ${i === 0
          ? `<span class="media-badge"><i class="bi bi-star-fill"></i> ${esc(t("Portada"))}</span>`
          : `<button type="button" class="media-btn media-btn-cover" data-accion="portada" data-tipo="imagen" data-i="${i}" title="${esc(t("Usar como portada"))}" aria-label="${esc(t("Usar la foto {n} como portada", { n: i + 1 }))}"><i class="bi bi-star"></i></button>`}
        <button type="button" class="media-btn media-btn-delete" data-accion="quitar" data-tipo="imagen" data-i="${i}" title="${esc(t("Borrar"))}" aria-label="${esc(t("Borrar la foto {n}", { n: i + 1 }))}"><i class="bi bi-trash"></i></button>
      </li>`).join("") + pendientes("imagen");

    this.listaVideos.innerHTML = this.videos.map((v, i) => `
      <li class="media-thumb">
        <video src="${esc(v.path + MEDIA_VERSION)}#t=0.5" preload="metadata" muted playsinline controls></video>
        <span class="media-badge"><i class="bi bi-camera-video-fill"></i> ${i + 1}</span>
        <button type="button" class="media-btn media-btn-delete" data-accion="quitar" data-tipo="video" data-i="${i}" title="${esc(t("Borrar"))}" aria-label="${esc(t("Borrar el video {n}", { n: i + 1 }))}"><i class="bi bi-trash"></i></button>
      </li>`).join("") + pendientes("video");

    const nFotos = this.fotos.length;
    const nVideos = this.videos.length;
    this.root.querySelector("[data-titulo=fotos]").classList.toggle("d-none", !nFotos && !this.subiendo.some((s) => s.tipo === "imagen"));
    this.root.querySelector("[data-titulo=videos]").classList.toggle("d-none", !nVideos && !this.subiendo.some((s) => s.tipo === "video"));
    this.contador.textContent = t("{f} de {mf} fotos · {v} de {mv} videos", { f: nFotos, mf: MEDIA.maxFotos, v: nVideos, mv: MEDIA.maxVideos });
  }
}
