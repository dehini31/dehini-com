/* Formulaires (contact, diagnostic, demande d'analyse) : provenance de la visite et consentement publicitaire
   copiés dans les champs cachés, vérification avant envoi (le serveur revérifie tout), identifiant
   d'événement partagé entre le Pixel et l'API Conversions, conversion mémorisée pour la page /merci. */
(() => {
  "use strict";
  const d = document;
  const hex = n => [...crypto.getRandomValues(new Uint8Array(n))].map(b => b.toString(16).padStart(2, "0")).join("");
  const attr = window.dhAttr ? window.dhAttr() : { page: location.pathname };
  const consent = window.dhConsent ? window.dhConsent() : { m: false };

  d.querySelectorAll("form").forEach(f => {
    f.querySelectorAll("[data-attr]").forEach(i => {
      const k = i.dataset.attr;
      if (k === "consent_ads") i.value = consent.m ? "1" : "";
      else if (k !== "event_id" && attr[k] != null) i.value = String(attr[k]).slice(0, 300);
    });
  });

  const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  function setErr(field, msg) {
    if (!field) return;
    field.classList.toggle("has-err", !!msg);
    let p = field.querySelector(".f-err.js");
    if (!msg) { p?.remove(); return; }
    if (!p) { p = d.createElement("p"); p.className = "f-err js"; p.id = "err-js-" + Math.random().toString(36).slice(2, 8); field.appendChild(p); }
    p.textContent = msg;
    const input = field.querySelector("input, select, textarea");
    if (input) { input.setAttribute("aria-invalid", "true"); input.setAttribute("aria-describedby", p.id); }
  }
  function check(f) {
    let first = null;
    const fail = (el, msg) => { setErr(el.closest(".field"), msg); if (!first) first = el; };
    f.querySelectorAll(".field").forEach(fl => setErr(fl, ""));
    f.querySelectorAll("input[required]:not([type=checkbox]):not([type=radio]), select[required]").forEach(i => {
      if (!i.value.trim()) fail(i, i.tagName === "SELECT" ? "Choisissez une option." : "Ce champ est obligatoire.");
    });
    const email = f.querySelector("input[type=email]");
    if (email && email.value.trim() && !EMAIL.test(email.value.trim())) fail(email, "Adresse email invalide.");
    const needs = f.querySelectorAll("input[name='needs[]']");
    if (needs.length && ![...needs].some(c => c.checked)) fail(needs[0], "Cochez au moins un besoin.");
    const pref = f.querySelector("input[name=contact_pref]:checked"), phone = f.querySelector("input[name=phone]");
    if (pref && phone && /phone|whatsapp/.test(pref.value) && !phone.value.trim()) fail(phone, "Indiquez un numéro pour être rappelé.");
    const ok = f.querySelector("input[name=consent]");
    if (ok && !ok.checked) fail(ok, "Votre accord est nécessaire pour que je puisse vous répondre.");
    if (first) { first.focus({ preventScroll: true }); first.closest(".field")?.scrollIntoView({ block: "center", behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" }); }
    return !first;
  }

  d.querySelectorAll("form[data-lead]").forEach(f => {
    f.addEventListener("submit", e => {
      if (f.classList.contains("is-sending")) { e.preventDefault(); return; }
      if (!check(f)) { e.preventDefault(); return; }
      const id = "dh.lead." + hex(8);
      const ev = f.querySelector("[data-attr=event_id]");
      if (ev) ev.value = id;
      const kind = f.querySelector("input[name=kind]")?.value || "contact";
      try { sessionStorage.setItem("dh_conv", JSON.stringify({ type: kind, id })); } catch { /* navigation privée */ }
      f.classList.add("is-sending");
      setTimeout(() => f.classList.remove("is-sending"), 8000); // en cas de retour arrière
    });
    f.addEventListener("change", e => { const fl = e.target.closest(".field.has-err"); if (fl) setErr(fl, ""); });
  });
})();
