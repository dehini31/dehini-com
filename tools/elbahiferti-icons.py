#!/usr/bin/env python3
"""
Génère elbahiferti/lib/icons.php : les icônes Lucide (licence ISC) utilisées par ELBAHI FERTI,
en SVG inline (aucun script externe, compatible avec la Content-Security-Policy du site).

Usage (une seule fois, ou pour ajouter une icône à la liste NAMES) :
    npm pack lucide-static@0.460.0 && tar -xzf lucide-static-0.460.0.tgz   # → package/icons/*.svg
    python3 tools/elbahiferti-icons.py <dossier package/icons>
"""
import re, sys, pathlib

NAMES = """
activity arrow-down arrow-left arrow-right arrow-up-right award baby badge-check ban bell book-open briefcase-medical
building-2 calendar calendar-check calendar-clock calendar-days check chevron-down chevron-left chevron-right chevron-up
circle-alert circle-check circle-help circle-x clipboard-check clipboard-list clock copy download droplets external-link
eye eye-off file-text filter hand-heart heart heart-handshake heart-pulse house image info key-round languages
layers layout-dashboard leaf link list lock log-in log-out mail map-pin menu message-circle microscope moon moon-star
navigation newspaper notebook-pen pencil phone plus refresh-cw rotate-ccw save scale scan-search search send settings
share-2 shield shield-check sparkles stethoscope sunrise tag test-tube thermometer timer trash-2 user user-check
user-plus user-x users x cigarette-off apple brain smile
""".split()

src = pathlib.Path(sys.argv[1] if len(sys.argv) > 1 else 'package/icons')
out = []
for n in NAMES:
    svg = (src / f'{n}.svg').read_text()
    inner = svg.split('>', 2)[2] if svg.startswith('<!--') else svg.split('>', 1)[1]
    inner = inner.rsplit('</svg>', 1)[0]
    inner = re.sub(r'\s*\n\s*', ' ', inner).strip()
    inner = inner.replace(' />', '/>')
    out.append(f"    '{n}' => '{inner}',")

whatsapp = ("M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075"
            "-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298"
            ".298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074"
            "-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227"
            " 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87"
            " 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03"
            " 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335"
            ".157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821"
            " 11.821 0 00-3.48-8.413Z")

php = """<?php
/**
 * Icônes Lucide v0.460.0 (licence ISC, https://lucide.dev) en SVG inline, et le logo WhatsApp
 * (Simple Icons, CC0). Fichier généré par tools/elbahiferti-icons.py — ne pas modifier à la main.
 */
declare(strict_types=1);

const ICONS = [
""" + "\n".join(out) + """
];

const WHATSAPP_PATH = '""" + whatsapp + """';

/** <svg> d'une icône Lucide (trait) ; « whatsapp » donne le logo plein. */
function icon(string $name, string $cls = ''): string
{
    $c = 'ico' . ($cls !== '' ? ' ' . $cls : '');
    if ($name === 'whatsapp') {
        return '<svg class="' . $c . ' ico-wa" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="' . WHATSAPP_PATH . '"/></svg>';
    }
    $inner = ICONS[$name] ?? ICONS['circle-help'];
    return '<svg class="' . $c . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
}

/** Sous-ensemble des icônes pour le JavaScript (bloc JSON de la page). */
function icons_for_js(array $names): array
{
    $out = [];
    foreach ($names as $n) {
        if ($n === 'whatsapp') $out[$n] = WHATSAPP_PATH;
        elseif (isset(ICONS[$n])) $out[$n] = ICONS[$n];
    }
    return $out;
}
"""
dest = pathlib.Path(__file__).resolve().parent.parent / 'elbahiferti' / 'lib' / 'icons.php'
dest.write_text(php)
print('OK', dest, len(NAMES), 'icônes')
