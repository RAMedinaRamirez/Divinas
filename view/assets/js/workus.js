// Formulario "Trabaja con nosotras"

const CAMPOS_TEXTO = [
  "firstNameModel", "secondNameModel", "firstLastNameModel", "secondLastNameModel", "birthday",
  "telefono", "correo", "sexo", "pais", "municipio", "localidad", "documentType", "document",
  "estatura", "peso", "contextura", "colorPiel", "tallaPantalon", "tallaBrasier", "tipoBusto",
  "colorCabello", "largoCabello", "formaCabello", "colorOjos", "velloPubico", "tatuajes",
  "perforaciones", "perfil",
];

const CAMPOS_SERVICIO = [
  "besos", "anal", "posicion", "cif", "cim", "handjob", "groupSex", "masaje", "striptease",
  "garganta", "oralNatural", "atencionMujeres", "atencionParejas", "besoNegro",
];

const $ = (id) => document.getElementById(id);
let fotosSubidas = [];

// ---------- Departamentos y municipios ----------

async function cargarDepartamentos() {
  const sel = $("departamento");
  try {
    const deps = await api("api/departamentos.php");
    sel.innerHTML = `<option value="" selected>${esc(t("Seleccionar departamento"))}</option>` +
      deps.map((d) => `<option value="${Number(d.id_departamento)}">${esc(d.departamento)}</option>`).join("");
  } catch (e) {
    sel.innerHTML = `<option value="">${esc(t("No disponible"))}</option>`;
    console.error(e);
  }
}

async function cargarMunicipios() {
  const dep = $("departamento").value;
  const sel = $("municipio");
  sel.disabled = true;
  if (!dep) {
    sel.innerHTML = `<option value="" selected>${esc(t("Selecciona un departamento"))}</option>`;
    return;
  }
  sel.innerHTML = `<option value="" selected>${esc(t("Cargando..."))}</option>`;
  try {
    const muns = await api("api/municipios.php?departamento=" + encodeURIComponent(dep));
    sel.innerHTML = `<option value="" selected>${esc(t("Seleccionar ciudad"))}</option>` +
      muns.map((m) => `<option value="${esc(m.municipio)}">${esc(m.municipio)}</option>`).join("");
    sel.disabled = false;
  } catch (e) {
    sel.innerHTML = `<option value="">${esc(t("No disponible"))}</option>`;
    console.error(e);
  }
}

$("departamento").addEventListener("change", cargarMunicipios);
cargarDepartamentos();

// ---------- Fotos ----------

const dropzone = $("dropzone");
const inputArchivos = $("archivos");

["dragenter", "dragover"].forEach((ev) => dropzone.addEventListener(ev, (e) => {
  e.preventDefault();
  dropzone.classList.add("is-dragover");
}));
["dragleave", "drop"].forEach((ev) => dropzone.addEventListener(ev, (e) => {
  e.preventDefault();
  dropzone.classList.remove("is-dragover");
}));
dropzone.addEventListener("drop", (e) => subirFotos(e.dataTransfer.files));
inputArchivos.addEventListener("change", () => subirFotos(inputArchivos.files));

async function subirFotos(files) {
  const lista = Array.from(files || []);
  if (!lista.length) return;
  const espacio = 10 - fotosSubidas.length;
  if (espacio <= 0) {
    notify(t("Ya subiste el máximo de 10 fotos."), "error");
    return;
  }
  const fd = new FormData();
  lista.slice(0, espacio).forEach((f) => fd.append("files[]", f));

  dropzone.style.pointerEvents = "none";
  dropzone.style.opacity = "0.6";
  try {
    const res = await fetch("uploadimages.php", { method: "POST", body: fd, credentials: "same-origin" });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || t("No se pudieron subir las fotos"));
    fotosSubidas = fotosSubidas.concat(data.files || []).slice(0, 10);
    pintarFotos();
    if (data.errors && data.errors.length) notify(t("Algunas fotos no se subieron:") + " " + data.errors.join(" · "), "error");
    else notify(t("Fotos subidas correctamente."));
  } catch (e) {
    notify(e.message || t("Error al subir las fotos"), "error");
  } finally {
    dropzone.style.pointerEvents = "";
    dropzone.style.opacity = "";
    inputArchivos.value = "";
  }
}

function pintarFotos() {
  $("fotos").innerHTML = fotosSubidas.map((src, i) =>
    `<li><img src="${esc(src)}" alt="${esc(t("Foto {n}", { n: i + 1 }))}"></li>`).join("");
}

// ---------- Envío ----------

$("workusForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const form = e.target;

  if (!form.checkValidity()) {
    form.classList.add("was-validated");
    const primero = form.querySelector(":invalid");
    if (primero) primero.focus();
    notify(t("Revisa los campos obligatorios marcados."), "error");
    return;
  }

  const edad = getEdad($("birthday").value);
  if (edad === null || edad < window.EDAD_MINIMA) {
    $("birthday").focus();
    notify(t("Debes ser mayor de {edad} años para registrarte.", { edad: window.EDAD_MINIMA }), "error");
    return;
  }

  const datos = {};
  CAMPOS_TEXTO.forEach((id) => { datos[id] = $(id).value.trim(); });
  datos.name = $("name").value.trim();
  datos.money = Math.max(0, Math.round(Number($("money").value) || 0));
  CAMPOS_SERVICIO.forEach((id) => { datos[id] = $(id).checked ? "Si" : "No"; });
  // Se guarda el nombre del departamento (no su id) para que sea legible en el panel
  const dep = $("departamento");
  datos.departamento = dep.value ? dep.options[dep.selectedIndex].text : "";
  for (let i = 0; i < 10; i++) datos["imagen" + i] = fotosSubidas[i] || "";
  // La portada histórica es imagen1: si solo hay una foto, se usa también como portada
  if (!datos.imagen1 && datos.imagen0) datos.imagen1 = datos.imagen0;
  datos.autorizaDatos = $("autorizaDatos").checked;
  datos.captcha = captchaToken(form);
  if (datos.captcha === null) {
    notify(t("Completa la verificación anti-robots."), "error");
    return;
  }

  try {
    await withLoading(form.querySelector('[type="submit"]'), () => api("api/models.php?insertar=1", datos));
    notify(t("¡Perfil enviado! Lo revisaremos y te contactaremos pronto."));
    setTimeout(() => { location.href = "inicio.php"; }, 2200);
  } catch (err) {
    notify(err.message, "error");
    resetCaptcha(form);
  }
});
