// Inicio: tarjetas de servicios
(async function cargarServicios() {
  const cont = document.getElementById("services");
  try {
    const servicios = await api("api/services.php");
    if (!servicios.length) {
      cont.innerHTML = `<div class="col-12 empty-state"><i class="bi bi-grid"></i>${esc(t("Pronto publicaremos nuestros servicios."))}</div>`;
      return;
    }
    cont.innerHTML = servicios.map((s) => `
      <div class="col-md-6 col-lg-4 reveal">
        <article class="glass-card service-card">
          <div class="media">
            <img src="assets/images/service/${esc(s.imagen)}" alt="${esc(loc(s, "titulo"))}" loading="lazy">
          </div>
          <div class="body">
            <h3>${esc(loc(s, "titulo"))}</h3>
            <p>${esc(loc(s, "descripcion"))}</p>
            ${s.linkService ? `<a class="btn btn-outline-gold mt-2 align-self-start" href="${esc(s.linkService)}">${esc(t("Ver más"))} <i class="bi bi-arrow-right ms-1"></i></a>` : ""}
          </div>
        </article>
      </div>`).join("");
    observeReveal(cont);
  } catch (e) {
    cont.innerHTML = `<div class="col-12 empty-state"><i class="bi bi-wifi-off"></i>${esc(t("No pudimos cargar los servicios."))}</div>`;
    console.error(e);
  }
})();
