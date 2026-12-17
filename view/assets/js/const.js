// Ruta base relativa a /view: funciona en cualquier dominio o puerto.
const RUTA = "../";

/**
 * Traduce un texto escrito en español usando el diccionario que envía head.php.
 *   t("Cerrar")  ->  "Close" (en inglés)
 *   t("Foto {n}", { n: 2 })
 */
function t(texto, vars) {
  let salida = (window.I18N && window.I18N[texto]) || texto;
  if (vars) Object.keys(vars).forEach((k) => { salida = salida.split("{" + k + "}").join(vars[k]); });
  return salida;
}

/** Campo de la BD en el idioma activo (p. ej. titulo_en), con respaldo en español. */
function loc(obj, campo) {
  const lang = (window.APP && APP.lang) || "es";
  return (lang !== "es" && obj[campo + "_" + lang]) || obj[campo] || "";
}

/** Escapa texto antes de insertarlo como HTML (evita XSS). */
function esc(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

/**
 * Llama a la API y devuelve el JSON. Si el servidor responde con error,
 * lanza una excepción con el mensaje que devolvió.
 *   api("api/models.php")                         -> GET
 *   api("api/models.php?insertar=1", {data})      -> POST JSON
 *   api("api/services.php?insertar=1", formData)  -> POST multipart
 */
/** Token CSRF de la sesión (lo pone head.php en <meta name="csrf-token">). */
function csrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.content : "";
}

async function api(path, body) {
  const options = { credentials: "same-origin", headers: { Accept: "application/json", "X-CSRF-Token": csrfToken() } };
  if (body !== undefined) {
    options.method = "POST";
    if (body instanceof FormData) {
      options.body = body;
    } else {
      options.body = JSON.stringify(body);
      options.headers["Content-Type"] = "application/json";
    }
  }
  const res = await fetch(RUTA + path, options);
  let data;
  try {
    data = await res.json();
  } catch (e) {
    throw new Error(t("Respuesta inválida del servidor"));
  }
  if (!res.ok || (data && data.success === 0)) {
    throw new Error((data && data.error) || t("Error") + " " + res.status);
  }
  return data;
}

/** Notificación tipo toast. type: "success" | "error" */
function notify(message, type = "success") {
  const container = document.getElementById("toastContainer");
  if (!container || !window.bootstrap) {
    alert(message);
    return;
  }
  const icon = type === "error" ? "bi-exclamation-octagon text-danger" : "bi-check-circle text-success";
  const el = document.createElement("div");
  el.className = "toast align-items-center toast-" + type;
  el.setAttribute("role", type === "error" ? "alert" : "status");
  el.innerHTML =
    '<div class="d-flex"><div class="toast-body"><i class="bi ' + icon + ' me-2"></i>' + esc(message) +
    '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="' + esc(t("Cerrar")) + '"></button></div>';
  container.appendChild(el);
  const toast = new bootstrap.Toast(el, { delay: 4500 });
  el.addEventListener("hidden.bs.toast", () => el.remove());
  toast.show();
}

/** Enlace de WhatsApp con mensaje. */
function waLink(text) {
  return "https://wa.me/" + (window.APP ? APP.whatsapp : "") + "?text=" + encodeURIComponent(text);
}

/** Formato de precio en pesos colombianos. */
function formatCOP(value) {
  const n = Number(value);
  if (!n) return t("Consultar");
  return "$ " + n.toLocaleString("es-CO");
}

/** Edad a partir de una fecha AAAA-MM-DD. */
function getEdad(birthday) {
  if (!birthday) return null;
  const hoy = new Date();
  const nac = new Date(birthday + "T00:00:00");
  if (isNaN(nac)) return null;
  let edad = hoy.getFullYear() - nac.getFullYear();
  const m = hoy.getMonth() - nac.getMonth();
  if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) edad--;
  return edad;
}

/**
 * Token del captcha (Cloudflare Turnstile) de un formulario.
 * Devuelve null si falta resolverlo, o "" si el formulario no tiene captcha.
 */
function captchaToken(form) {
  if (!form.querySelector(".cf-turnstile")) return "";
  const input = form.querySelector('[name="cf-turnstile-response"]');
  return input && input.value ? input.value : null;
}

/** Los tokens son de un solo uso: se pide uno nuevo después de cada envío. */
function resetCaptcha(form) {
  const widget = form.querySelector(".cf-turnstile");
  if (widget && window.turnstile) {
    try { turnstile.reset(widget); } catch (e) { /* widget aún no cargado */ }
  }
}

/** Deshabilita un botón y muestra un spinner mientras se ejecuta una tarea. */
async function withLoading(button, task) {
  if (!button) return task();
  const original = button.innerHTML;
  button.disabled = true;
  button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + esc(t("Procesando..."));
  try {
    return await task();
  } finally {
    button.disabled = false;
    button.innerHTML = original;
  }
}
