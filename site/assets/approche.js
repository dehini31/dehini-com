/* Page Approche : démonstration « Qui voit-on en premier ? » (modèle « Dehini — 6 pages »). Les textes viennent
   de la page (liste cachée, traduite par le serveur) ; sans JavaScript, le scénario « sur le terrain » reste
   affiché et les boutons et le curseur sont masqués. Les barres sont illustratives, sans données mesurées. */
(() => {
  "use strict";
  const demo = document.querySelector("[data-demo]");
  if (!demo) return;
  const range = demo.querySelector("#effort");
  const bars = [...demo.querySelectorAll(".bar i")];
  const out = demo.querySelector("[data-level-out]");
  const explain = demo.querySelector("[data-explain]");
  const text = k => demo.querySelector(`[data-text="${k}"]`)?.textContent.trim() || "";
  const level = n => demo.querySelector(`[data-level="${n}"]`)?.textContent.trim() || "";
  const PHYSICAL = [91, 57, 21];
  const ONLINE = n => [80, 63, [4, 29, 72, 92][n]];
  let online = false;
  const render = () => {
    const n = Math.max(0, Math.min(3, Number(range.value) || 0));
    demo.querySelectorAll("[data-mode]").forEach(b => b.setAttribute("aria-pressed", String((b.dataset.mode === "digital") === online)));
    out.textContent = level(n);
    range.setAttribute("aria-valuetext", level(n));
    (online ? ONLINE(n) : PHYSICAL).forEach((w, i) => { if (bars[i]) bars[i].style.width = w + "%"; });
    explain.textContent = online ? text(n) : text("physical");
    demo.dataset.mode = online ? "digital" : "physical";
  };
  demo.querySelectorAll("[data-mode]").forEach(b => b.addEventListener("click", () => { online = b.dataset.mode === "digital"; render(); }));
  range.addEventListener("input", () => { online = true; render(); });
  demo.dataset.ready = "";
  render();
})();
