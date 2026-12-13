<?php
/**
 * Modèle de configuration du défi Impact — NE PAS remplir ce fichier ni le committer.
 *
 * Sur le serveur, copie-le en impact/config.php (exclu de Git, bloqué par .htaccess)
 * et renseigne au minimum le compte email d'envoi. Tout ce qui n'est pas défini
 * garde sa valeur par défaut (voir lib/bootstrap.php).
 */

// Adresse publique de la page (sert aux liens des emails envoyés par le cron).
define('IMPACT_SITE_URL', 'https://dehini.com/impact/');

// Compte email créé dans cPanel → Comptes de messagerie (ex. impact@dehini.com).
define('IMPACT_MAIL_FROM', 'impact@dehini.com');
define('IMPACT_SMTP_HOST', 'mail.dehini.com');   // vide = fonction mail() de PHP
define('IMPACT_SMTP_PORT', 465);
define('IMPACT_SMTP_SECURE', 'ssl');            // ssl (465) | tls (587) | none
define('IMPACT_SMTP_USER', 'impact@dehini.com');
define('IMPACT_SMTP_PASS', 'mot-de-passe-du-compte-email');

// Recommandé pour arriver en boîte de réception (et pas en spam) : envoyer par Brevo.
// Plus simple : coller la clé dans l'admin (onglet Emails → Brevo), qui est prioritaire sur celle-ci.
// Clé API créée dans Brevo → SMTP & API → Clés API. Quand elle est renseignée, le SMTP ci-dessus
// n'est plus utilisé (voir README, « 12. Emails »). Ne jamais committer la vraie clé.
// define('IMPACT_BREVO_KEY', 'xkeysib-…');

// Modération des récits : 'auto' (publiés tout de suite, les liens/numéros
// passent en attente) ou 'manual' (tout récit est validé dans admin.html).
define('IMPACT_MODERATION', 'auto');
// Reçoit un email quand un récit attend une validation ou qu'un soutien est payé (vide = aucun).
define('IMPACT_NOTIFY_EMAIL', 'ton-adresse@example.com');

// La connexion Google et le paiement SofizPay se règlent dans admin.html (onglets
// « Réglages » et « Soutiens ») : rien à mettre ici.

// Rythme des emails.
define('IMPACT_DAILY_HOUR', 9);     // la question du jour part à partir de 9 h (heure d'Alger)
define('IMPACT_DIGEST_DAYS', 7);    // au plus un email « impacts positifs » par semaine
define('IMPACT_MAIL_BATCH', 80);    // emails max par passage du cron

// Impact Challenge 2.2.0 (« Between Us ») : désactivé par défaut ; à activer seulement selon
// docs/impact-2.2.0-activation.md (sauvegarde, vérifications, retour arrière). Active duo_*, lib_*, notify_*
// et play_draft_from_pack ; l'import/réimport admin (mod_lib_reimport) marche toujours, flag ou pas.
// define('IMPACT_BETWEEN_US_ENABLED', true);
// « Our Impact » (ourimpact_*) : reporté à une version ultérieure, laisser éteint. N'a d'effet qu'avec
// IMPACT_BETWEEN_US_ENABLED.
// define('IMPACT_OUR_IMPACT_ENABLED', false);

// 2.5.0: bounded photo upload and private voice notes (enable only after tests).
// define('IMPACT_MEDIA_ENABLED', true);
