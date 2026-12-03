/* ELBAHI FERTI — page « Nos analyses » : anneau du cycle de 28 jours (quand doser chaque hormone). */
(() => {
  "use strict";
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const node = document.getElementById("ef-data");
  const data = node ? JSON.parse(node.textContent || "{}") : {};
  const lang = data.lang === "ar" ? "ar" : "fr";
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
  const icon = n => data.icons && data.icons[n] ? `<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${data.icons[n]}</svg>` : "";
  const ring = $("#ringSvg");
  if (!ring) return;

  const RANGE = { fsh: [2, 5], lh: [2, 5], e2: [2, 5], amh: "all", prl: "all", prog: [20, 22], tsh: "all" };
  const H = {
    fr: {
      fsh: { n: "FSH", full: "Hormone folliculo-stimulante", role: "Stimule le développement des follicules dans les ovaires.", when: "Début de cycle, entre J2 et J5" },
      lh: { n: "LH", full: "Hormone lutéinisante", role: "Déclenche l'ovulation et participe à l'équilibre du cycle.", when: "Début de cycle, entre J2 et J5" },
      e2: { n: "Œstradiol", full: "Principal œstrogène", role: "Reflète l'activité des ovaires en début de cycle.", when: "Début de cycle, entre J2 et J5" },
      amh: { n: "AMH", full: "Hormone anti-müllérienne", role: "Reflète la réserve ovarienne, c'est-à-dire le stock de follicules.", when: "N'importe quel jour du cycle" },
      prl: { n: "Prolactine", full: "Hormone de la lactation", role: "Un taux élevé peut perturber l'ovulation.", when: "N'importe quel jour, de préférence le matin et au repos" },
      prog: { n: "Progestérone", full: "Hormone de la phase lutéale", role: "Permet de vérifier que l'ovulation a bien eu lieu.", when: "Phase lutéale, vers J21 (cycle de 28 jours)" },
      tsh: { n: "TSH", full: "Hormone thyréostimulante", role: "Évalue le fonctionnement de la thyroïde, qui influence la fertilité.", when: "N'importe quel jour du cycle" }
    },
    ar: {
      fsh: { n: "FSH", full: "الهرمون المنبّه للجريب", role: "يحفّز نمو الجريبات في المبيضين.", when: "بداية الدورة، بين اليوم 2 واليوم 5" },
      lh: { n: "LH", full: "الهرمون اللوتيني", role: "يُحفّز الإباضة ويساهم في توازن الدورة.", when: "بداية الدورة، بين اليوم 2 واليوم 5" },
      e2: { n: "إستراديول", full: "الإستروجين الرئيسي", role: "يعكس نشاط المبيضين في بداية الدورة.", when: "بداية الدورة، بين اليوم 2 واليوم 5" },
      amh: { n: "AMH", full: "الهرمون المضاد لمولر", role: "يعكس المخزون المبيضي، أي عدد الجريبات المتبقية.", when: "في أي يوم من الدورة" },
      prl: { n: "البرولاكتين", full: "هرمون الحليب", role: "قد يؤدي ارتفاعه إلى اضطراب الإباضة.", when: "في أي يوم، ويُفضّل صباحًا وفي حالة راحة" },
      prog: { n: "البروجسترون", full: "هرمون المرحلة الأصفرية", role: "يسمح بالتأكد من حدوث الإباضة.", when: "المرحلة الأصفرية، حوالي اليوم 21 (دورة 28 يومًا)" },
      tsh: { n: "TSH", full: "الهرمون المنبّه للغدة الدرقية", role: "يقيّم وظيفة الغدة الدرقية التي تؤثر على الخصوبة.", when: "في أي يوم من الدورة" }
    }
  };
  const PHASES = {
    fr: { m: "Règles", f: "Phase folliculaire", o: "Ovulation", l: "Phase lutéale", all: "Tout le cycle" },
    ar: { m: "الحيض", f: "المرحلة الجريبية", o: "الإباضة", l: "المرحلة الأصفرية", all: "طوال الدورة" }
  };
  const DAYS = 28, CX = 160, R1 = 102, R2 = 140;
  const phaseOf = d => (d <= 5 ? "m" : d < 14 ? "f" : d === 14 ? "o" : "l");
  const PHASE_COLOR = { m: "#f9d4e3", f: "#e6eaf3", o: "#f39abd", l: "#d5deef" };

  function arc(d) {
    const step = 360 / DAYS, gap = 1.6;
    const a0 = (-90 + (d - 1) * step + gap / 2) * Math.PI / 180, a1 = (-90 + d * step - gap / 2) * Math.PI / 180;
    const p = (r, a) => `${(CX + r * Math.cos(a)).toFixed(2)} ${(CX + r * Math.sin(a)).toFixed(2)}`;
    return `M${p(R2, a0)} A${R2} ${R2} 0 0 1 ${p(R2, a1)} L${p(R1, a1)} A${R1} ${R1} 0 0 0 ${p(R1, a0)} Z`;
  }
  let s = "";
  for (let d = 1; d <= DAYS; d++) s += `<path class="seg" data-d="${d}" style="--k:${d}" d="${arc(d)}" fill="${PHASE_COLOR[phaseOf(d)]}"/>`;
  [1, 7, 14, 21, 28].forEach(d => {
    const a = (-90 + (d - .5) * 360 / DAYS) * Math.PI / 180;
    s += `<text class="daynum" x="${(CX + 154 * Math.cos(a)).toFixed(1)}" y="${(CX + 154 * Math.sin(a) + 4).toFixed(1)}" text-anchor="middle">${d}</text>`;
  });
  ring.innerHTML = s;
  $("#legend").innerHTML = ["m", "f", "o", "l"].map(k => `<span><i style="background:${PHASE_COLOR[k]}"></i>${PHASES[lang][k]}</span>`).join("");

  function select(key) {
    const range = RANGE[key], h = H[lang][key];
    $$("#hselect button").forEach(b => b.setAttribute("aria-pressed", b.dataset.h === key));
    $$(".seg", ring).forEach(seg => {
      const d = +seg.dataset.d, on = range === "all" || (d >= range[0] && d <= range[1]);
      seg.setAttribute("fill", on ? (range === "all" ? "#ef6aa0" : "#E72F78") : PHASE_COLOR[phaseOf(d)]);
      seg.style.opacity = on ? 1 : .55;
    });
    const name = $("#ringName"), when = $("#ringWhen");
    name.textContent = h.n;
    name.classList.toggle("long", h.n.length > 6);
    when.textContent = key === "prog" ? (lang === "ar" ? "حوالي اليوم 21" : "Vers J21")
      : range === "all" ? PHASES[lang].all : (lang === "ar" ? `اليوم ${range[0]} – ${range[1]}` : `J${range[0]} – J${range[1]}`);
    $("#hinfo").innerHTML = `<h3 class="h4">${esc(h.n)} <small>· ${esc(h.full)}</small></h3><p>${esc(h.role)}</p>`
      + `<p class="when">${icon(key === "prl" ? "sunrise" : "calendar-days")}<span>${esc(h.when)}</span></p>`;
  }
  $$("#hselect button").forEach(b => b.addEventListener("click", () => select(b.dataset.h)));
  $$("#hormChips button").forEach(b => b.addEventListener("click", () => {
    select(b.dataset.h);
    $("#cycle").scrollIntoView({ behavior: reduce ? "auto" : "smooth", block: "center" });
  }));
  select("fsh");
  // Lien direct vers une hormone : /analyses#cycle-amh
  const m = location.hash.match(/^#cycle-(\w+)$/);
  if (m && RANGE[m[1]]) select(m[1]);
})();
