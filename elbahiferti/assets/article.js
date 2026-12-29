/* ELBAHI FERTI — article du blog : bouton « Copier le lien ». */
(() => {
  "use strict";
  document.querySelectorAll("[data-copy]").forEach(b => b.addEventListener("click", async () => {
    const text = b.getAttribute("data-copy");
    let ok = false;
    try { await navigator.clipboard.writeText(text); ok = true; } catch (e) {
      const t = document.createElement("textarea");
      t.value = text; t.setAttribute("readonly", ""); t.style.position = "fixed"; t.style.opacity = "0";
      document.body.appendChild(t); t.select();
      try { ok = document.execCommand("copy"); } catch (e2) { ok = false; }
      t.remove();
    }
    if (!ok) return;
    b.classList.add("done");
    b.setAttribute("data-tip", b.getAttribute("data-done") || "OK");
    setTimeout(() => { b.classList.remove("done"); b.removeAttribute("data-tip"); }, 1800);
  }));
})();
