<?php
/**
 * Versions anglaise (/en/…) et arabe (/ar/…, de droite à gauche) des pages de DH_I18N_ROUTES.
 * Les vues restent écrites en français : la page rendue est traduite texte par texte (nœuds de texte et
 * attributs lisibles : content, alt, aria-label, title, placeholder), par correspondance exacte avec le
 * dictionnaire site/lib/i18n/<langue>.json (« texte français » : « traduction »). Un texte absent du dictionnaire reste en français : ajouter la
 * phrase telle qu'elle s'affiche pour la traduire. Corrections possibles dans l'admin (onglet Traductions).
 */
declare(strict_types=1);

/** Adresse d'une route dans une langue donnée. */
function lang_url(string $lang, string $route = ''): string
{
    return '/' . ($lang === 'fr' ? '' : $lang . ($route !== '' ? '/' : '')) . ltrim($route, '/');
}

function i18n_dict(string $lang): array
{
    static $d = [];
    if (!isset($d[$lang])) {
        $d[$lang] = array_merge(i18n_base($lang), i18n_overrides($lang));
    }
    return $d[$lang];
}

/** Dictionnaire livré avec le code (site/lib/i18n/<langue>.json). */
function i18n_base(string $lang): array
{
    $f = __DIR__ . '/i18n/' . basename($lang) . '.json';
    return is_file($f) ? (array) json_decode((string) file_get_contents($f), true) : [];
}

/** Corrections saisies dans l'admin (onglet Traductions), gardées hors du code : ~/dehini-data/i18n-<langue>.json. */
function i18n_overrides_path(string $lang): string
{
    return DH_DATA_DIR . '/i18n-' . basename($lang) . '.json';
}
function i18n_overrides(string $lang): array
{
    $f = i18n_overrides_path($lang);
    $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    return is_array($d) ? array_filter($d, 'is_string') : [];
}

/** Traduction d'un texte isolé (sinon le texte français). */
function tr(string $fr): string
{
    $lang = current_lang();
    return $lang === 'fr' ? $fr : (i18n_dict($lang)[$fr] ?? $fr);
}

function i18n_apply(string $html, string $lang): string
{
    $d = i18n_dict($lang);
    if (!$d) return $html;
    $one = function (string $raw) use ($d): ?string {
        $txt = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $k = trim(preg_replace('/\s+/u', ' ', $txt) ?? $txt);
        if ($k === '' || !isset($d[$k])) return null;
        preg_match('/^\s*/u', $txt, $a);
        preg_match('/\s*$/u', $txt, $b);
        return $a[0] . htmlspecialchars($d[$k], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $b[0];
    };
    $html = preg_replace_callback('~>([^<>]+)<~u', fn($m) => '>' . ($one($m[1]) ?? $m[1]) . '<', $html) ?? $html;
    return preg_replace_callback('~\s(content|alt|aria-label|title|placeholder)="([^"]*)"~u', fn($m) => ' ' . $m[1] . '="' . ($one($m[2]) ?? $m[2]) . '"', $html) ?? $html;
}
