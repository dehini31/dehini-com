/* Diagnostic : le questionnaire (formulaire classique, utilisable sans JavaScript) devient un parcours pas à
   pas — une dimension par écran, barre de progression, retour possible. Le résultat est calculé et affiché
   par le serveur (seule source du score). */
(() => {
  "use strict";
  const d = document;
  const form = d.querySelector("form[data-diag]");
  if (!form) return;
  const steps = [...form.querySelectorAll(".dq-step")];
  const prev = form.querySelector("[data-prev]"), next = form.querySelector("[data-next]"), submit = form.querySelector("[data-submit]");
  const prog = form.querySelector(".diag-progress"), bar = prog.querySelector(".dp-bar span"), txt = prog.querySelector(".dp-txt");
  const live = form.querySelector("[data-diag-live]");
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const hex = n => [...crypto.getRandomValues(new Uint8Array(n))].map(b => b.toString(16).padStart(2, "0")).join("");
  let cur = 0, started = false;

  const names = step => [...new Set([...step.querySelectorAll("input[type=radio][required]")].map(r => r.name))];
  const missing = step => names(step).filter(n => !step.querySelector(`input[name="${n}"]:checked`));

  function show(k, focus = true) {
    cur = Math.max(0, Math.min(steps.length - 1, k));
    steps.forEach((s, j) => s.classList.toggle("is-on", j === cur));
    prev.hidden = cur === 0;
    next.hidden = cur === steps.length - 1;
    submit.hidden = cur !== steps.length - 1;
    bar.style.setProperty("--p", (cur / (steps.length - 1)).toFixed(3));
    txt.textContent = cur === 0 ? "Profil" : `Dimension ${cur} / ${steps.length - 1}`;
    const legend = steps[cur].querySelector(".dq-legend");
    live.textContent = (cur === 0 ? "" : `Dimension ${cur} sur ${steps.length - 1} : `) + legend.textContent.replace(/^\d+/, "").trim();
    if (focus) {
      const top = form.getBoundingClientRect().top + scrollY - 90;
      if (scrollY > top) scrollTo({ top, behavior: reduce ? "auto" : "smooth" });
      legend.setAttribute("tabindex", "-1");
      legend.focus({ preventScroll: true });
    }
  }
  function flag(step) {
    const m = missing(step);
    step.querySelectorAll(".dq").forEach(q => {
      const n = q.querySelector("input[type=radio]")?.name;
      q.classList.toggle("is-missing", m.includes(n));
    });
    let p = step.querySelector(".f-err.js");
    if (m.length) {
      if (!p) { p = d.createElement("p"); p.className = "f-err js"; p.setAttribute("role", "alert"); step.appendChild(p); }
      p.textContent = m.length > 1 ? "Répondez aux deux questions pour continuer." : "Répondez à la question pour continuer.";
      step.querySelector(`input[name="${m[0]}"]`)?.focus();
    } else p?.remove();
    return !m.length;
  }

  prev.addEventListener("click", () => show(cur - 1));
  next.addEventListener("click", () => { if (flag(steps[cur])) show(cur + 1); });
  form.addEventListener("change", e => {
    if (e.target.type !== "radio") return;
    if (!started && e.target.required) { started = true; window.dhTrack?.("diagnostic_start", {}); }
    const step = e.target.closest(".dq-step");
    if (step.querySelector(".f-err.js") && !missing(step).length) flag(step);
    e.target.closest(".dq")?.classList.remove("is-missing");
  });
  form.addEventListener("submit", e => {
    // Entrée dans une étape intermédiaire : on avance au lieu d'envoyer.
    if (cur < steps.length - 1) { e.preventDefault(); if (flag(steps[cur])) show(cur + 1); return; }
    const bad = steps.findIndex(s => missing(s).length);
    if (bad >= 0) { e.preventDefault(); show(bad); flag(steps[bad]); return; }
    const ev = form.querySelector("[data-attr=event_id]");
    if (ev) ev.value = "dh.diagnosticcomplete." + hex(8);
    submit.disabled = true;
    setTimeout(() => { submit.disabled = false; }, 8000);
  });

  form.classList.add("is-steps");
  prog.hidden = false;
  // Retour du serveur avec un message (réponses incomplètes) : reprendre à la première étape incomplète.
  const firstMissing = steps.findIndex((s, j) => j > 0 && missing(s).length);
  const answered = steps.some(s => s.querySelector("input[type=radio][required]:checked"));
  show(answered && firstMissing > 0 ? firstMissing : 0, false);
})();
