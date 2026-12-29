<?php
/**
 * Réglages locaux facultatifs du site dehini.com — copier ce fichier en site/config.php (jamais dans Git).
 * Sans ce fichier, les valeurs par défaut de site/lib/bootstrap.php s'appliquent (production dehini.com).
 *
 * Les identifiants publics de mesure (GA4, GTM, Pixel Meta), le numéro WhatsApp, le lien de prise de
 * rendez-vous et l'email d'alerte se règlent dans l'admin (/admin → « Réglages du site »), pas ici.
 * Le jeton de l'API Conversions de Meta n'est JAMAIS dans le code : il se dépose dans
 * ~/dehini-data/meta-token.txt (lisible par PHP seulement), voir README « Site dehini.com ».
 */
declare(strict_types=1);

// define('DH_SITE_URL', 'https://dehini.com');                 // adresse officielle (canonical, sitemap)
// define('DH_DATA_DIR', '/home/<compte>/dehini-data');          // demandes, diagnostics, articles (hors public_html)
// define('DH_MAIL_FROM', 'no-reply@dehini.com');                // expéditeur des alertes email
// define('DH_FORCE_HTTPS', true);                               // redirection HTTPS + en-tête HSTS
// define('DH_TRUST_PROXY', false);                              // true derrière Cloudflare : IP du visiteur lue dans l'en-tête du proxy

// Développement et tests uniquement : écrire emails et événements Meta dans des fichiers au lieu de les envoyer.
// define('DH_MAIL_LOG', '/tmp/dehini-mail.jsonl');
// define('DH_META_LOG', '/tmp/dehini-meta.jsonl');
