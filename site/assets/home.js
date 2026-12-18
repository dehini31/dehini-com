/* Accueil et page Approche : schéma interactif « le digital comme levier » et méthode révélée étape par
   étape (le schéma de la méthode s'enrichit d'une couche à chaque étape lue). Sans JavaScript, tout est
   affiché d'emblée. */
(() => {
  "use strict";
  const d = document;

  /* ---------- levier : marché physique / espace digital */
  const lev = d.querySelector(".lev");
  if (lev) {
    const tabs = [...lev.querySelectorAll(".lev-tab")];
    const cos = [...lev.querySelectorAll(".lev-co")];
    const range = lev.querySelector("#lev-effort");
    const out = d.getElementById("lev-effort-out");
    const expl = [...lev.querySelectorAll(".lev-explain p")];
    // Libellés lus dans la page (traduits côté serveur en /en et /ar), repli en français
    const fromPage = [...lev.querySelectorAll(".lev-labels [data-min]")].map(s => [+s.dataset.min, s.textContent.trim()]);
    const LABELS = fromPage.length ? fromPage : [[0, "absente"], [20, "minimale"], [45, "en construction"], [65, "structurée"], [88, "avancée"]];
    const label = v => LABELS.filter(([min]) => v >= min).pop()[1];
    const render = () => {
      const mode = lev.dataset.mode;
      const effort = +range.value;
      cos.forEach(c => {
        let v = +(mode === "digital" ? c.dataset.visD : c.dataset.visP);
        if (mode === "digital" && c.dataset.co === "2") v = Math.round(8 + effort * .8); // l'atelier : selon sa stratégie
        c.style.setProperty("--vis", v);
      });
      tabs.forEach(t => t.setAttribute("aria-pressed", String(t.dataset.set === mode)));
      expl.forEach(p => p.classList.toggle("on", p.dataset.for === mode));
      out.textContent = label(effort);
      range.disabled = mode !== "digital";
    };
    tabs.forEach(t => t.addEventListener("click", () => { lev.dataset.mode = t.dataset.set; render(); }));
    range.addEventListener("input", render);
    lev.dataset.ready = "";
    render();
    // Première apparition : bascule douce vers l'espace digital pour montrer l'effet
    if ("IntersectionObserver" in window && !matchMedia("(prefers-reduced-motion: reduce)").matches) {
      const io = new IntersectionObserver(es => {
        if (!es[0].isIntersecting) return;
        io.disconnect();
        setTimeout(() => { if (lev.dataset.mode === "physique" && !lev.dataset.touched) { lev.dataset.mode = "digital"; render(); } }, 1800);
      }, { threshold: .55 });
      io.observe(lev);
      lev.addEventListener("pointerdown", () => { lev.dataset.touched = "1"; }, { once: true });
    }
  }

  /* ---------- méthode : l'étape lue allume les couches du schéma (grand écran) */
  const method = d.querySelector(".method");
  if (method && "IntersectionObserver" in window) {
    const steps = [...method.querySelectorAll(".mstep")];
    const n = method.querySelector(".mc-n"), t = method.querySelector(".mc-t");
    const wide = matchMedia("(min-width: 960px)");
    let io = null;
    const set = k => {
      method.dataset.step = String(k);
      steps.forEach(s => s.classList.toggle("is-on", +s.dataset.n === k));
      if (n) n.textContent = String(k).padStart(2, "0");
      if (t) t.textContent = steps[k - 1]?.querySelector(".mstep-verb")?.textContent || "";
    };
    const start = () => {
      if (io) { io.disconnect(); io = null; }
      if (!wide.matches) { method.dataset.step = "all"; return; }
      set(1);
      io = new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) set(+en.target.dataset.n); }), { rootMargin: "-45% 0px -45% 0px" });
      steps.forEach(s => io.observe(s));
    };
    wide.addEventListener("change", start);
    start();
  }
})();
