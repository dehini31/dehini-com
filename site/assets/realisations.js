/* Réalisations : aperçu en direct des plateformes (même domaine, taille ordinateur / tablette / téléphone)
   et lecteur PDF à feuilleter (PDF.js dessine les pages, StPageFlip les tourne comme un livre). Les deux
   bibliothèques ne sont téléchargées qu'à la première ouverture d'un document. Repris de l'ancienne page
   d'accueil ; les boutons n'apparaissent qu'avec JavaScript (sinon : liens « Visiter » et « PDF »). */
(() => {
  "use strict";
  const d = document;
  const $ = id => d.getElementById(id);
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);
  const SVG = p => `<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${p}</svg>`;
  const I_SPIN = SVG('<path d="M21 12a9 9 0 1 1-6.219-8.56"/>').replace('class="i"', 'class="i spin"');
  const I_ALERT = SVG('<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>');

  d.querySelectorAll("[data-live],[data-read]").forEach(b => { b.hidden = false; });

  /* ---------- filtre des projets (en entreprise, pour un client, projets personnels) */
  const filters = d.querySelector("[data-filters]");
  if (filters) {
    filters.hidden = false;
    filters.addEventListener("click", e => {
      const b = e.target.closest("[data-filter]");
      if (!b) return;
      filters.querySelectorAll("[data-filter]").forEach(t => t.setAttribute("aria-pressed", String(t === b)));
      d.querySelectorAll(".project[data-kind]").forEach(p => { p.hidden = b.dataset.filter !== "" && p.dataset.kind !== b.dataset.filter; });
    });
  }
  d.querySelectorAll("dialog [data-close]").forEach(b => b.addEventListener("click", () => b.closest("dialog").close()));
  d.querySelectorAll("dialog").forEach(dlg => dlg.addEventListener("click", e => { if (e.target === dlg) dlg.close(); }));

  /* ---------- aperçu en direct */
  const live = $("live"), lvFrame = $("lv-frame"), lvIframe = $("lv-iframe");
  const setDevice = dev => {
    lvFrame.dataset.dev = dev;
    live.querySelectorAll("[data-dev]").forEach(b => b.setAttribute("aria-pressed", String(b.dataset.dev === dev)));
  };
  d.addEventListener("click", e => {
    const b = e.target.closest("[data-live]");
    if (!b) return;
    const url = b.dataset.live;
    if (!/^\/[a-z0-9-]+\/$/.test(url)) return;
    $("lv-title").textContent = b.dataset.title || "";
    $("lv-url").textContent = "dehini.com" + url;
    $("lv-open").href = url;
    lvFrame.classList.remove("ok");
    lvIframe.src = url;
    setDevice(innerWidth > 720 ? (lvFrame.dataset.dev || "desktop") : "desktop");
    live.showModal();
    window.dhTrack?.("platform_preview", { platform: url });
  });
  lvIframe.addEventListener("load", () => { if (lvIframe.getAttribute("src") && lvIframe.getAttribute("src") !== "about:blank") lvFrame.classList.add("ok"); });
  live.querySelector(".lv-dev").addEventListener("click", e => { const b = e.target.closest("button"); if (b) setDevice(b.dataset.dev); });
  live.querySelector("[data-lv-reload]").addEventListener("click", () => { lvFrame.classList.remove("ok"); lvIframe.src = lvIframe.getAttribute("src"); });
  live.addEventListener("close", () => { lvIframe.src = "about:blank"; });

  /* ---------- lecteur PDF */
  const PDFJS = "https://cdn.jsdelivr.net/npm/pdfjs-dist@4.10.38";
  const PAGEFLIP = "https://cdn.jsdelivr.net/npm/page-flip@2.0.7/dist/js/page-flip.browser.js";
  let readerLibs = null;
  function loadReaderLibs() {
    return readerLibs ||= Promise.all([
      import(`${PDFJS}/legacy/build/pdf.min.mjs`).then(m => { m.GlobalWorkerOptions.workerSrc = `${PDFJS}/legacy/build/pdf.worker.min.mjs`; return m; }),
      window.St || new Promise((ok, ko) => { const s = d.createElement("script"); s.src = PAGEFLIP; s.onload = ok; s.onerror = ko; d.head.appendChild(s); }),
    ]).then(([pdfjs]) => pdfjs).catch(e => { readerLibs = null; throw e; });
  }

  const reader = $("reader"), rdShell = $("rd-shell"), rdStage = $("rd-stage"), rdMsg = $("rd-msg");
  const rdCount = $("rd-count"), rdRange = $("rd-range"), rdPrev = $("rd-prev"), rdNext = $("rd-next");
  const rdZoom = $("rd-zoom"), rdZoomView = $("rd-zoomview"), rdFull = $("rd-full");
  let RD = null, rdSeq = 0; // RD : document ouvert ; rdSeq invalide les chargements d'un document refermé

  const setMsg = html => { rdMsg.innerHTML = html; };

  // Dessine une page du PDF dans une image (JPEG) ; résultat gardé en cache.
  async function pageToUrl(R, page, width) {
    const vp = page.getViewport({ scale: width / page.getViewport({ scale: 1 }).width });
    const c = d.createElement("canvas");
    c.width = Math.ceil(vp.width); c.height = Math.ceil(vp.height);
    await page.render({ canvasContext: c.getContext("2d"), viewport: vp }).promise;
    const blob = await new Promise(ok => c.toBlob(ok, "image/jpeg", .9));
    c.width = c.height = 0;
    if (R !== RD) return null;
    const url = URL.createObjectURL(blob);
    R.urls.push(url);
    return url;
  }
  async function destIndex(doc, dest) {
    try {
      const dd = typeof dest === "string" ? await doc.getDestination(dest) : dest;
      const ref = dd && dd[0];
      return ref == null ? null : typeof ref === "number" ? ref : await doc.getPageIndex(ref);
    } catch { return null; }
  }
  function renderPage(i) {
    const R = RD;
    if (!R || !R.book || i < 0 || i >= R.n) return Promise.resolve();
    return R.cache[i] ||= (async () => {
      const page = await R.doc.getPage(i + 1);
      const url = await pageToUrl(R, page, R.px);
      if (!url) return;
      const el = R.pages[i];
      el.insertAdjacentHTML("beforeend", `<img src="${url}" alt="Page ${i + 1}">`);
      el.classList.add("ok");
      // Liens du PDF cliquables (sites, emails, renvois internes) si la page a le format du livre.
      const vp = page.getViewport({ scale: 1 });
      if (Math.abs(vp.width / vp.height - R.ratio) > .02) return;
      for (const a of await page.getAnnotations()) {
        if (a.subtype !== "Link") continue;
        const [x1, y1, x2, y2] = vp.convertToViewportRectangle(a.rect);
        const box = `left:${Math.min(x1, x2) / vp.width * 100}%;top:${Math.min(y1, y2) / vp.height * 100}%;width:${Math.abs(x2 - x1) / vp.width * 100}%;height:${Math.abs(y2 - y1) / vp.height * 100}%`;
        if (a.url && /^(https?:|mailto:|tel:)/i.test(a.url)) {
          el.insertAdjacentHTML("beforeend", `<a class="lk" style="${box}" href="${esc(a.url)}" target="_blank" rel="noopener" title="${esc(a.url)}"></a>`);
        } else if (a.dest) {
          const to = await destIndex(R.doc, a.dest);
          if (to != null) el.insertAdjacentHTML("beforeend", `<a class="lk" style="${box}" href="#" data-goto="${to}" title="Page ${to + 1}"></a>`);
        }
      }
    })().catch(() => {});
  }
  function syncReader() {
    const R = RD;
    if (!R || !R.book) return;
    const i = R.book.getCurrentPageIndex(), n = R.n;
    const two = R.book.getOrientation() === "landscape" && !(R.cover && i === 0) && i + 1 < n;
    rdCount.textContent = `${two ? `${i + 1}–${i + 2}` : i + 1} / ${n}`;
    rdRange.value = i + 1;
    rdPrev.disabled = i <= 0;
    rdNext.disabled = i >= n - (two ? 2 : 1);
    [0, 1, 2, 3, -1, -2, 4, 5].reduce((q, k) => q.then(() => renderPage(i + k)), Promise.resolve());
  }
  function closeZoom() { rdZoomView.hidden = true; rdZoomView.innerHTML = ""; rdZoom.classList.remove("on"); }
  function cleanupReader() {
    rdSeq++;
    const R = RD;
    RD = null;
    closeZoom();
    setMsg("");
    if (!R) return;
    if (R.book) { try { R.book.getRender().render = () => {}; R.book.destroy(); } catch { /* déjà détruit */ } }
    R.host?.remove();
    R.task?.destroy();
    R.urls.forEach(u => URL.revokeObjectURL(u));
  }
  // Double page seulement si deux pages tiennent presque en pleine hauteur ; sinon une page, plus lisible.
  const minPageWidth = R => R.single ? 1e5 : Math.max(120, Math.round(R.host.clientHeight * R.ratio * .9));
  addEventListener("resize", () => { if (RD?.book) RD.book.getSettings().minWidth = minPageWidth(RD); });

  async function openReader(title, pdf) {
    if (!/^\/uploads\/[A-Za-z0-9_-]+\.pdf$/i.test(pdf)) return;
    cleanupReader();
    const id = rdSeq;
    RD = { id, cache: [], urls: [] };
    $("rd-title").textContent = title || "Document";
    const dl = $("rd-dl");
    dl.href = pdf;
    dl.download = (title || "document").replace(/[\\/:*?"<>|]+/g, "-") + ".pdf";
    rdCount.textContent = ""; rdRange.max = 1; rdRange.value = 1; rdPrev.disabled = rdNext.disabled = true;
    rdRange.hidden = rdZoom.hidden = true;
    setMsg(`<div>${I_SPIN}<span id="rd-pct">Chargement du document…</span></div>`);
    if (!reader.open) reader.showModal();
    rdShell.focus();
    try {
      const pdfjs = await loadReaderLibs();
      if (id !== rdSeq) return;
      const task = RD.task = pdfjs.getDocument({ url: pdf, isEvalSupported: false, cMapUrl: `${PDFJS}/cmaps/`, cMapPacked: true, standardFontDataUrl: `${PDFJS}/standard_fonts/` });
      task.onProgress = ({ loaded, total }) => { const el = $("rd-pct"); if (el && total) el.textContent = `Chargement du document… ${Math.min(100, Math.round(loaded / total * 100))} %`; };
      const doc = await task.promise;
      if (id !== rdSeq) return;
      const base = (await doc.getPage(1)).getViewport({ scale: 1 });
      if (id !== rdSeq) return;
      const n = doc.numPages, ratio = base.width / base.height;
      const single = ratio > 1.05 || n === 1; // pages à l'italienne : une à la fois
      Object.assign(RD, { doc, n, ratio, single, cover: !single });
      RD.pages = Array.from({ length: n }, (_, k) => { const el = d.createElement("div"); el.className = "pg"; el.innerHTML = `<span class="pg-wait">${k + 1}</span>`; return el; });
      const host = RD.host = d.createElement("div");
      host.className = "rd-host";
      rdStage.appendChild(host);
      const book = new St.PageFlip(host, {
        width: Math.round(base.width), height: Math.round(base.height), size: "stretch",
        minWidth: minPageWidth(RD), maxWidth: 2000, minHeight: 100, maxHeight: 2000,
        autoSize: false, usePortrait: true, showCover: !single, mobileScrollSupport: false, maxShadowOpacity: .45, flippingTime: 750,
      });
      book.loadFromHTML(RD.pages);
      host.style.minWidth = host.style.minHeight = "";
      book.update();
      RD.book = book;
      RD.px = Math.round(Math.min(2200, Math.max(700, book.getBoundsRect().pageWidth * Math.min(devicePixelRatio || 1, 2) * 1.25)));
      book.on("flip", syncReader);
      book.on("changeOrientation", syncReader);
      rdRange.max = n;
      rdRange.hidden = n < 2;
      rdZoom.hidden = false;
      setMsg("");
      syncReader();
    } catch {
      if (id !== rdSeq) return;
      setMsg(`<div>${I_ALERT}<p>Impossible d'afficher ce document ici.</p><a class="btn btn-light" href="${esc(pdf)}" target="_blank" rel="noopener">Ouvrir le PDF</a></div>`);
    }
  }

  d.addEventListener("click", e => {
    const b = e.target.closest("[data-read]");
    if (b) openReader(b.dataset.title, b.dataset.read);
  });
  reader.addEventListener("close", () => {
    if (reader.open) return;
    if (d.fullscreenElement) d.exitFullscreen().catch(() => {});
    cleanupReader();
  });
  reader.addEventListener("cancel", e => { if (!rdZoomView.hidden) { e.preventDefault(); closeZoom(); } });
  rdPrev.onclick = () => { closeZoom(); RD?.book?.flipPrev(); };
  rdNext.onclick = () => { closeZoom(); RD?.book?.flipNext(); };
  rdRange.oninput = () => { rdCount.textContent = `${rdRange.value} / ${RD?.n || 1}`; };
  rdRange.onchange = () => { if (RD?.book) { closeZoom(); RD.book.turnToPage(+rdRange.value - 1); syncReader(); } };
  reader.addEventListener("keydown", e => {
    if (e.target === rdRange) return;
    if (e.key === "ArrowRight" || e.key === "PageDown") { e.preventDefault(); rdNext.click(); }
    else if (e.key === "ArrowLeft" || e.key === "PageUp") { e.preventDefault(); rdPrev.click(); }
  });
  rdStage.addEventListener("click", e => {
    const a = e.target.closest("a[data-goto]");
    if (a && RD?.book) { e.preventDefault(); RD.book.flip(+a.dataset.goto); }
  });
  if (!rdShell.requestFullscreen) rdFull.hidden = true;
  rdFull.onclick = () => d.fullscreenElement ? d.exitFullscreen() : rdShell.requestFullscreen().catch(() => {});
  d.addEventListener("fullscreenchange", () => rdFull.classList.toggle("on", !!d.fullscreenElement));

  // Zoom : pages affichées en haute définition, déplaçables à la souris ou au doigt
  rdZoom.onclick = async () => {
    const R = RD;
    if (!R || !R.book) return;
    if (!rdZoomView.hidden) return closeZoom();
    const i = R.book.getCurrentPageIndex();
    const idx = R.book.getOrientation() === "landscape" && !(R.cover && i === 0) && i + 1 < R.n ? [i, i + 1] : [i];
    const w = Math.round(Math.min(2400, Math.max(rdStage.clientWidth, R.book.getBoundsRect().pageWidth * 2)));
    rdZoom.classList.add("on");
    rdZoomView.hidden = false;
    rdZoomView.innerHTML = `<div class="rd-msg">${I_SPIN}</div>`;
    try {
      const urls = [];
      for (const k of idx) urls.push(await pageToUrl(R, await R.doc.getPage(k + 1), Math.min(4000, w * Math.min(devicePixelRatio || 1, 2))));
      if (R !== RD || rdZoomView.hidden) return;
      rdZoomView.innerHTML = urls.map((u, j) => `<img src="${u}" alt="Page ${idx[j] + 1}" style="width:${w}px">`).join("");
      rdZoomView.scrollLeft = (rdZoomView.scrollWidth - rdZoomView.clientWidth) / 2;
    } catch { closeZoom(); }
  };
  let pan = null;
  rdZoomView.addEventListener("pointerdown", e => {
    if (e.pointerType !== "mouse") return;
    e.preventDefault();
    pan = { x: e.clientX, y: e.clientY, l: rdZoomView.scrollLeft, t: rdZoomView.scrollTop };
    rdZoomView.classList.add("drag");
  });
  addEventListener("pointermove", e => { if (pan) { rdZoomView.scrollLeft = pan.l - (e.clientX - pan.x); rdZoomView.scrollTop = pan.t - (e.clientY - pan.y); } });
  addEventListener("pointerup", () => { pan = null; rdZoomView.classList.remove("drag"); });
})();
