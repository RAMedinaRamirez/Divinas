// Comportamiento común a todas las páginas

(function ageGate() {
  const gate = document.getElementById("ageGate");
  if (!gate) return;
  let ok = false;
  try {
    ok = localStorage.getItem("divinas_mayor_edad") === "1";
  } catch (e) { /* almacenamiento no disponible */ }
  if (ok) return;

  gate.classList.add("show");
  document.body.style.overflow = "hidden";
  document.getElementById("ageGateYes").addEventListener("click", () => {
    try {
      localStorage.setItem("divinas_mayor_edad", "1");
    } catch (e) { /* ignorar */ }
    gate.classList.remove("show");
    document.body.style.overflow = "";
  });
})();

// Animación suave al aparecer elementos con la clase .reveal
const revealObserver = "IntersectionObserver" in window
  ? new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
          revealObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 })
  : null;

function observeReveal(root = document) {
  root.querySelectorAll(".reveal:not(.is-visible)").forEach((el) => {
    if (revealObserver) revealObserver.observe(el);
    else el.classList.add("is-visible");
  });
}

observeReveal();

// Evitar descargar fotos con clic derecho en las galerías
document.addEventListener("contextmenu", (e) => {
  if (e.target.closest(".model-card, .model-gallery")) e.preventDefault();
});
