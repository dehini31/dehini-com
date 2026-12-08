<?php
/**
 * Illustrations conceptuelles en SVG (dessinées dans le code, aucune image générée) :
 * - art_field() : le marché vu comme un champ de points ; votre valeur, un point révélé (accueil) ;
 * - art_method() : la méthode, couche par couche (une couche par étape, révélée au défilement) ;
 * - art_constat() : petits pictogrammes des constats.
 * Motif de l'identité : le point vermillon = la valeur révélée d'une entreprise.
 */
declare(strict_types=1);

/** Champ de points (accueil, bandeaux) : générateur pseudo-aléatoire fixe pour un dessin stable. */
function art_field(string $class = 'art-field', bool $animated = true): string
{
    $cols = 13; $rows = 11; $gap = 34; $ox = 26; $oy = 26;
    $seed = 7;
    $rand = function () use (&$seed): float { $seed = ($seed * 16807) % 2147483647; return $seed / 2147483647; };
    $cx = $ox + 8 * $gap; $cy = $oy + 4 * $gap; // le point révélé
    $dots = '';
    $i = 0;
    for ($r = 0; $r < $rows; $r++) {
        for ($c = 0; $c < $cols; $c++) {
            $x = $ox + $c * $gap; $y = $oy + $r * $gap;
            if ($x === $cx && $y === $cy) continue;
            $k = $rand();
            $rad = $k > .93 ? 7 : ($k > .8 ? 4.5 : 2.4);
            $cls = $k > .93 ? 'd big' : ($k > .8 ? 'd mid' : 'd');
            $dist = hypot($x - $cx, $y - $cy);
            $dots .= '<circle class="' . $cls . '" cx="' . $x . '" cy="' . $y . '" r="' . $rad . '" style="--i:' . round($dist / 34, 1) . '"/>';
            $i++;
        }
    }
    $w = $ox * 2 + ($cols - 1) * $gap; $h = $oy * 2 + ($rows - 1) * $gap;
    return '<svg class="' . e($class) . ($animated ? ' is-anim' : '') . '" viewBox="0 0 ' . $w . ' ' . $h . '" aria-hidden="true" focusable="false">'
        . '<defs><radialGradient id="glow-' . e($class) . '"><stop offset="0" stop-color="var(--accent)" stop-opacity=".35"/><stop offset="1" stop-color="var(--accent)" stop-opacity="0"/></radialGradient></defs>'
        . '<g class="dots">' . $dots . '</g>'
        . '<circle class="halo" cx="' . $cx . '" cy="' . $cy . '" r="120" fill="url(#glow-' . e($class) . ')"/>'
        . '<circle class="ring r1" cx="' . $cx . '" cy="' . $cy . '" r="30"/><circle class="ring r2" cx="' . $cx . '" cy="' . $cy . '" r="58"/><circle class="ring r3" cx="' . $cx . '" cy="' . $cy . '" r="90"/>'
        . '<path class="path" d="M' . ($ox + 2 * $gap) . ' ' . ($oy + 9 * $gap) . ' C ' . ($ox + 4 * $gap) . ' ' . ($oy + 8 * $gap) . ', ' . ($ox + 5 * $gap) . ' ' . ($oy + 5 * $gap) . ', ' . $cx . ' ' . $cy . '"/>'
        . '<circle class="core" cx="' . $cx . '" cy="' . $cy . '" r="11"/>'
        . '</svg>';
}

/** La méthode : six couches superposées autour d'un point central. */
function art_method(): string
{
    $c = 200;
    $grid = '';
    for ($y = 40; $y <= 360; $y += 40) for ($x = 40; $x <= 360; $x += 40) {
        if (hypot($x - $c, $y - $c) < 30) continue;
        $grid .= '<circle cx="' . $x . '" cy="' . $y . '" r="2.6"/>';
    }
    $nodes = [[200, 70, 'Site'], [324, 160, 'Réseaux'], [276, 306, 'Messagerie'], [124, 306, 'Suivi'], [76, 160, 'Mesure']];
    $links = ''; $n = '';
    foreach ($nodes as [$x, $y, $label]) {
        $links .= '<line x1="200" y1="200" x2="' . $x . '" y2="' . $y . '"/>';
        $n .= '<g class="node"><circle cx="' . $x . '" cy="' . $y . '" r="15"/><text x="' . $x . '" y="' . ($y + ($y < 200 ? -24 : 34)) . '">' . e($label) . '</text></g>';
    }
    $arrows = '';
    foreach ([[20, 40, 70, 82], [380, 60, 330, 100], [392, 300, 340, 280], [12, 280, 62, 262], [200, 396, 200, 346]] as [$x1, $y1, $x2, $y2]) {
        $arrows .= '<line x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '" marker-end="url(#mk-arrow)"/>';
    }
    return '<svg class="art-method" viewBox="0 0 400 400" role="img" aria-label="Schéma de la méthode : analyse du marché, positionnement, notoriété, écosystème digital, acquisition et optimisation">'
        . '<defs><marker id="mk-arrow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0 0 10 5 0 10z" fill="currentColor"/></marker></defs>'
        . '<g class="layer l1"><g class="grid">' . $grid . '</g><circle class="lens" cx="118" cy="118" r="54"/><line class="lens-h" x1="156" y1="156" x2="186" y2="186"/></g>'
        . '<g class="layer l2"><line class="cross" x1="200" y1="150" x2="200" y2="250"/><line class="cross" x1="150" y1="200" x2="250" y2="200"/><circle class="core" cx="200" cy="200" r="13"/></g>'
        . '<g class="layer l3"><circle class="ring" cx="200" cy="200" r="42"/><circle class="ring" cx="200" cy="200" r="72"/><circle class="ring" cx="200" cy="200" r="104"/></g>'
        . '<g class="layer l4"><g class="links">' . $links . '</g>' . $n . '</g>'
        . '<g class="layer l5 arrows">' . $arrows . '</g>'
        . '<g class="layer l6"><path class="loop" d="M200 22 A178 178 0 1 1 52 102" marker-end="url(#mk-arrow)"/><polyline class="trend" points="292,372 314,360 334,364 356,342 378,330"/></g>'
        . '</svg>';
}
