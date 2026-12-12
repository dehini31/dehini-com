<?php
/** Charge tout le code du site (pages publiques et API ; l'admin charge aussi ce fichier). */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/profile.php';
require_once __DIR__ . '/view.php';
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/markdown.php';
require_once __DIR__ . '/posts.php';
require_once __DIR__ . '/leads.php';
require_once __DIR__ . '/diagnostic.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/meta.php';
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/i18n.php';
require_once DH_SITE . '/views/_art.php';
require_once DH_SITE . '/views/_parts.php';
