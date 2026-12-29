/* ELBAHI FERTI — comportements communs à toutes les pages publiques : en-tête, menu mobile,
   barre de progression, apparition au défilement, bouton WhatsApp flottant, parcours, accueil. */
(() => {
  "use strict";
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  document.documentElement.classList.add("js");

  /* En-tête, progression, bouton flottant, ligne du parcours */
  const head = $("#siteHead"), progress = $("#progress"), fab = $("#fab"), steps = $("#steps");
  const stepEls = steps ? $$(".step", steps) : [];
  function updateSteps() {
    if (!steps) return;
    const r = steps.getBoundingClientRect(), vh = innerHeight;
    const p = Math.min(1, Math.max(0, (vh * .72 - r.top) / (r.height * .9)));
    steps.style.setProperty("--prog", p.toFixed(3));
    stepEls.forEach((s, i) => s.classList.toggle("on", p >= (i + .15) / stepEls.length || p >= .999));
  }
  let ticking = false;
  function onScroll() {
    ticking = false;
    const y = scrollY, max = document.documentElement.scrollHeight - innerHeight;
    if (head && !head.classList.contains("solid")) head.classList.toggle("scrolled", y > 10);
    if (progress) progress.style.transform = `scaleX(${max > 0 ? y / max : 0})`;
    if (fab) fab.classList.toggle("show", y > 480);
    updateSteps();
  }
  addEventListener("scroll", () => { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
  addEventListener("resize", onScroll, { passive: true });
  onScroll();

  /* Menu mobile */
  const nav = $("#nav"), burger = $("#burger");
  if (nav && burger) {
    const close = () => { nav.classList.remove("open"); burger.setAttribute("aria-expanded", "false"); document.body.classList.remove("menu-open"); };
    burger.addEventListener("click", () => {
      const open = !nav.classList.contains("open");
      nav.classList.toggle("open", open);
      burger.setAttribute("aria-expanded", open);
      document.body.classList.toggle("menu-open", open);
    });
    $$("a", nav).forEach(a => a.addEventListener("click", close));
    addEventListener("keydown", e => { if (e.key === "Escape" && nav.classList.contains("open")) { close(); burger.focus(); } });
  }

  /* Apparition au défilement */
  const els = $$("[data-reveal]");
  if ("IntersectionObserver" in window && !reduce) {
    const io = new IntersectionObserver(entries => entries.forEach(e => {
      if (e.isIntersecting) { e.target.classList.add("in"); io.unobserve(e.target); }
    }), { threshold: .12, rootMargin: "0px 0px -40px 0px" });
    els.forEach(el => io.observe(el));
  } else els.forEach(el => el.classList.add("in"));

  /* Accordéons des analyses */
  $$(".item-btn").forEach(btn => btn.addEventListener("click", () => {
    const item = btn.closest(".item"), open = !item.classList.contains("open");
    item.classList.toggle("open", open);
    btn.setAttribute("aria-expanded", open);
  }));

  /* Accueil : parallaxe du symbole et cœurs au toucher du bébé */
  const stage = $("#stage"), hero = $("#hero"), mark = $("#mark");
  if (stage && hero && matchMedia("(pointer:fine)").matches && !reduce) {
    hero.addEventListener("pointermove", e => {
      const r = stage.getBoundingClientRect();
      stage.style.setProperty("--mx", (((e.clientX - r.left) / r.width - .5) * 2).toFixed(3));
      stage.style.setProperty("--my", (((e.clientY - r.top) / r.height - .5) * 2).toFixed(3));
    });
    hero.addEventListener("pointerleave", () => { stage.style.setProperty("--mx", 0); stage.style.setProperty("--my", 0); });
  }
  if (stage && mark) {
    const HEART = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 3 4.5 6.7 4.5c2 0 3.6 1.1 4.3 2.6.7-1.5 2.3-2.6 4.3-2.6 3.7 0 5.8 3.9 4.3 7.3C19.5 16.4 12 21 12 21z"/></svg>';
    mark.addEventListener("click", e => {
      if (reduce) return;
      const r = stage.getBoundingClientRect();
      const x = (e.clientX || r.left + r.width / 2) - r.left, y = (e.clientY || r.top + r.height / 2) - r.top;
      for (let i = 0; i < 7; i++) {
        const h = document.createElement("span"), size = 14 + Math.random() * 18;
        h.className = "heart";
        h.innerHTML = HEART;
        h.style.left = (x - size / 2) + "px";
        h.style.top = (y - size / 2) + "px";
        h.style.width = h.style.height = size + "px";
        h.style.setProperty("--dx", ((Math.random() - .5) * 160) + "px");
        h.style.setProperty("--rot", ((Math.random() - .5) * 50) + "deg");
        h.style.animationDelay = (i * 70) + "ms";
        h.style.color = i % 3 ? "#E72F78" : "#173775";
        stage.appendChild(h);
        setTimeout(() => h.remove(), 2200 + i * 70);
      }
    });
  }
})();
