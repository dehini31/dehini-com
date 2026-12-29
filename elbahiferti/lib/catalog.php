<?php
/**
 * Catalogue des analyses du laboratoire (une seule source pour le site, l'espace pro, l'admin et
 * les messages WhatsApp), statuts des rendez-vous et listes de choix.
 */
declare(strict_types=1);

/** Analyses proposées : groupe (homme, femme, hormone, couple, autre), noms en français et en arabe. */
const ANALYSES = [
    'sg'    => ['g' => 'homme', 'fr' => 'Spermogramme', 'ar' => 'تحليل السائل المنوي'],
    'sc'    => ['g' => 'homme', 'fr' => 'Spermocytogramme', 'ar' => 'تحليل خلايا السائل المنوي'],
    'cu'    => ['g' => 'homme', 'fr' => 'Spermoculture', 'ar' => 'زرع السائل المنوي'],
    'tms'   => ['g' => 'homme', 'fr' => 'TMS — Test de Migration et de Survie', 'ar' => 'TMS — اختبار حركة وبقاء الحيوانات المنوية'],
    'tpc'   => ['g' => 'femme', 'fr' => 'TPC — Test Post-Coïtal', 'ar' => 'TPC — اختبار ما بعد الجماع'],
    'bh'    => ['g' => 'femme', 'fr' => 'Bilan hormonal', 'ar' => 'التحاليل الهرمونية'],
    'fsh'   => ['g' => 'hormone', 'fr' => 'FSH', 'ar' => 'FSH'],
    'lh'    => ['g' => 'hormone', 'fr' => 'LH', 'ar' => 'LH'],
    'e2'    => ['g' => 'hormone', 'fr' => 'Œstradiol', 'ar' => 'إستراديول'],
    'amh'   => ['g' => 'hormone', 'fr' => 'AMH', 'ar' => 'AMH'],
    'prl'   => ['g' => 'hormone', 'fr' => 'Prolactine', 'ar' => 'البرولاكتين'],
    'prog'  => ['g' => 'hormone', 'fr' => 'Progestérone', 'ar' => 'البروجسترون'],
    'tsh'   => ['g' => 'hormone', 'fr' => 'TSH', 'ar' => 'TSH'],
    'cp'    => ['g' => 'couple', 'fr' => 'Consultation spécialisée (couple)', 'ar' => 'استشارة متخصصة (الزوجان)'],
    'autre' => ['g' => 'autre', 'fr' => 'Autre analyse (précisée dans le message)', 'ar' => 'تحليل آخر (موضّح في الرسالة)'],
];

const HORMONE_KEYS = ['fsh', 'lh', 'e2', 'amh', 'prl', 'prog', 'tsh'];

/** Statuts d'un rendez-vous, dans l'ordre du parcours. */
const APPT_STATUSES = ['new', 'confirmed', 'done', 'cancelled', 'no_show'];
const APPT_STATUS_LABELS = [
    'new'       => ['fr' => 'Nouvelle demande', 'ar' => 'طلب جديد'],
    'confirmed' => ['fr' => 'Confirmé', 'ar' => 'مؤكَّد'],
    'done'      => ['fr' => 'Réalisé', 'ar' => 'تمّ'],
    'cancelled' => ['fr' => 'Annulé', 'ar' => 'ملغى'],
    'no_show'   => ['fr' => 'Absent', 'ar' => 'لم يحضر'],
];
/** Origine d'une demande : formulaire du site, bouton WhatsApp du site, espace pro, saisie à l'accueil. */
const APPT_SOURCES = ['site', 'whatsapp', 'pro', 'admin'];
const WHO = [
    'homme'  => ['fr' => 'Homme', 'ar' => 'رجل'],
    'femme'  => ['fr' => 'Femme', 'ar' => 'امرأة'],
    'couple' => ['fr' => 'Couple', 'ar' => 'الزوجان'],
];
const SLOTS = [
    'matin'      => ['fr' => 'Matin', 'ar' => 'صباحًا'],
    'apres-midi' => ['fr' => 'Après-midi', 'ar' => 'مساءً'],
];

/** Comptes professionnels. */
const PRO_KINDS = ['medecin' => 'Médecin', 'clinique' => 'Clinique / centre'];
const PRO_STATUSES = ['pending', 'active', 'suspended', 'rejected'];
const PRO_SPECIALTIES = [
    'Gynécologue-obstétricien', 'Urologue', 'Andrologue', 'Endocrinologue', 'Médecin généraliste',
    'Spécialiste en PMA', 'Sage-femme', 'Autre',
];

/** Ordre d'affichage des analyses. */
function analysis_keys(): array
{
    return array_keys(ANALYSES);
}

function analysis_name(string $k, string $lang = 'fr'): string
{
    return ANALYSES[$k][$lang === 'ar' ? 'ar' : 'fr'] ?? $k;
}

/**
 * Liste d'analyses reçue (tableau ou « sg,tms ») → clés connues, sans doublon, dans l'ordre du catalogue.
 * Une hormone cochée implique le bilan hormonal.
 */
function analyses_clean($in): array
{
    if (is_string($in)) $in = explode(',', $in);
    if (!is_array($in)) return [];
    $set = [];
    foreach ($in as $k) {
        $k = strtolower(trim((string) $k));
        if (isset(ANALYSES[$k])) $set[$k] = true;
    }
    foreach (HORMONE_KEYS as $h) {
        if (isset($set[$h])) { $set['bh'] = true; break; }
    }
    return array_values(array_filter(analysis_keys(), fn($k) => isset($set[$k])));
}

/** Lignes lisibles : « Spermogramme », « Bilan hormonal : FSH, LH »… */
function analyses_lines(array $keys, string $lang = 'fr'): array
{
    $horm = array_values(array_intersect(HORMONE_KEYS, $keys));
    $out = [];
    foreach ($keys as $k) {
        if (in_array($k, HORMONE_KEYS, true)) continue;
        $line = analysis_name($k, $lang);
        if ($k === 'bh' && $horm) {
            $line .= ($lang === 'ar' ? ': ' : ' : ') . implode(', ', array_map(fn($h) => analysis_name($h, $lang), $horm));
        }
        $out[] = $line;
    }
    return $out;
}

/** Catalogue transmis au JavaScript (noms dans les deux langues). */
function catalog_for_js(): array
{
    $out = [];
    foreach (ANALYSES as $k => $a) $out[] = ['k' => $k, 'g' => $a['g'], 'fr' => $a['fr'], 'ar' => $a['ar']];
    return $out;
}
