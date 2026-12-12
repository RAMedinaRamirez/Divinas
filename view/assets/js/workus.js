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

// ---------- Fotos y videos ----------

const galeria = new GaleriaMedia($("galeria"));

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
  if (galeria.ocupada()) {
    notify(t("Espera a que terminen de subirse tus fotos y videos."), "error");
    return;
  }
  Object.assign(datos, galeria.valores());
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
