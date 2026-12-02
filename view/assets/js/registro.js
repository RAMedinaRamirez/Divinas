// Registro de usuarios (página "Ingresar")

document.querySelectorAll("[data-goto]").forEach((link) => {
  link.addEventListener("click", (e) => {
    e.preventDefault();
    bootstrap.Tab.getOrCreateInstance(document.getElementById(link.dataset.goto)).show();
  });
});

document.getElementById("formRegistro").addEventListener("submit", async (e) => {
  e.preventDefault();
  const form = e.target;
  if (!form.checkValidity()) {
    form.classList.add("was-validated");
    notify(t("Revisa los campos: nombre, correo válido y contraseña de al menos 8 caracteres."), "error");
    return;
  }
  const captcha = captchaToken(form);
  if (captcha === null) {
    notify(t("Completa la verificación anti-robots."), "error");
    return;
  }
  const datos = {
    nombre: document.getElementById("nombre").value.trim(),
    correo: document.getElementById("correo").value.trim(),
    telefono: document.getElementById("telefono").value.trim(),
    password: document.getElementById("password").value,
    captcha,
  };
  try {
    await withLoading(form.querySelector('[type="submit"]'), () => api("api/users.php?insertar=1", datos));
    notify(t("Cuenta creada. Ya puedes ingresar."));
    document.getElementById("correolg").value = datos.correo;
    form.reset();
    form.classList.remove("was-validated");
    bootstrap.Tab.getOrCreateInstance(document.getElementById("login-tab")).show();
    document.getElementById("passwordlg").focus();
  } catch (err) {
    notify(err.message, "error");
  } finally {
    resetCaptcha(form);
  }
});

// El login es un envío normal del formulario: solo se comprueba que el captcha esté resuelto
document.querySelector('form[action$="login.php"]').addEventListener("submit", (e) => {
  if (captchaToken(e.target) === null) {
    e.preventDefault();
    notify(t("Completa la verificación anti-robots."), "error");
  }
});
