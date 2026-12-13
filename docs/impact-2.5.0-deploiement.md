# Impact Challenge 2.5.0 : serveur d'abord

Branche codex/impact-2-5-0-sound, base main 7946bf1 (2.4.0/v16).
AAB Android 2.5.0 / versionCode 10 construit non signé. Ne pas publier avant recette.

## Avant fusion (propriétaire)
- Terminal cPanel : php ~/dehini-com/tools/impact/sauvegarde.php. Vérifier integrity_check : ok et conserver le chemin, la version et l'empreinte. Ne pas fusionner si la sauvegarde échoue.
- Contrôler PHP sur l'hébergement : php -v ; php -m. PDO SQLite, SQLite3, GD, mbstring, curl, openssl et fileinfo. Vérifier GD et post_max_size (au moins 2M) aussi pour le SAPI web.
- Examiner les tests. Migration additive v17, deux nouvelles tables profile_photos et voice_notes. Aucun changement des lignes historiques dans le test de migration. Tests locaux confirmés : 53 médias + 17 mots de passe + 12 migration/rollback + 151 jeu/cercles/profils. Le test Google est bloqué par la configuration OpenSSL du CLI Windows (pas un échec fonctionnel du serveur vérifié). Les autres suites Linux/browser et la recette à deux appareils ne sont pas encore confirmées.
- Le propriétaire fusionne la PR dans main. Le cron de déploiement actuel copie le code ; ne jamais modifier la branche ni les fichiers du clone de production.

## Après fusion
Vérifier le journal ~/deploy-dehini.log et l'API GET me. Contrôler en lecture seule PRAGMA user_version = 17 et integrity_check. Le changement de mot de passe est disponible avec la nouvelle API.
Les médias sont désactivés par défaut. Une fois PHP/GD et l'API vérifiés, dans le fichier privé ~/public_html/impact/config.php, à l'intérieur du PHP, ajouter (ou modifier la définition existante) :
    define('IMPACT_MEDIA_ENABLED', true);
Ne pas toucher aux autres paramètres ni mettre config.php dans Git. Contrôler la syntaxe avec php -l.
Tester avec deux comptes de test : changement de mot de passe, révocation des autres sessions, photo et suppression, enregistrement/lecture/envoi, refus d'accès à un tiers et signalement. Cercles : l'option voix doit être autorisée. Between Us : deux comptes enregistrés, envoi après révélation ou fin. Aucun mot de passe réel ni courriel de récupération sans action du propriétaire.
Pour suspendre les médias, définir IMPACT_MEDIA_ENABLED à false. Le rollback du code est possible sur la base v17. Restaurer la sauvegarde seulement sur décision explicite (perte des écritures postérieures).
Le catalogue musical distant/Admin et les appels en direct restent hors périmètre.
