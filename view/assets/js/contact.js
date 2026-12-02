// Formulario de contacto
document.getElementById("contactForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const form = e.target;
  if (!form.checkValidity()) {
    form.classList.add("was-validated");
    notify(t("Completa tu nombre, un correo válido y tu mensaje."), "error");
    return;
  }
  const captcha = captchaToken(form);
  if (captcha === null) {
    notify(t("Completa la verificación anti-robots."), "error");
    return;
  }
  const datos = {
    nombre: document.getElementById("nombrec").value.trim(),
    correo: document.getElementById("correoc").value.trim(),
    comentario: document.getElementById("comentario").value.trim(),
    captcha,
  };
  try {
    await withLoading(form.querySelector('[type="submit"]'), () => api("api/contact.php?insertar=1", datos));
    form.reset();
    form.classList.remove("was-validated");
    notify(t("¡Gracias! Recibimos tu mensaje y te contactaremos pronto."));
  } catch (err) {
    notify(err.message, "error");
  } finally {
    resetCaptcha(form);
  }
});
