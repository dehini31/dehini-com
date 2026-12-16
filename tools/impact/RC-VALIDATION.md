# Impact — validation de la branche corrective (2026-12-15)

Branche locale `codex/impact-rc-remediation-20261215`, base production `033ce21`, sans déploiement. Le travail 2.6.0 indépendant est intact.

## Correctifs
- v19 additive : voix Between Us désactivée par défaut, consentement du propriétaire et deux comptes adultes vérifiés côté serveur. Âge inconnu, mineur ou invité : accès vocal refusé. Cercles : voix réservée aux adultes. Suppression autorisée à l'auteur ou au responsable même si la voix est désactivée.
- Lecture des conversations sans écriture de reçu si aucun nouveau message. Index adaptés, accès médias groupés, limite de requêtes atomique, fermeture du curseur de session avant renouvellement, suppression de compte transactionnelle.
- Sauvegarde hors racine web, fichier unique, contrôles intégrité et FK, permissions restrictives Unix, rétention facultative uniquement après vérification.
- Tests locaux reproductibles sous Windows : `tests/impact/run_local.py`, `media_local.py`, `migration_v19.py`, `benchmark_poll.py`.

## Résultats locaux
- Médias : 82 vérifications, 17 vérifications mot de passe, succès.
- 11 suites PHP : succès par suite ; library et group_pack relancées après correction du fixture admin (41 et 36 vérifications).
- Migration v18 → v19 et restauration exacte v18 : succès ; BLOB et lignes préexistants préservés, rétention ciblée vérifiée, idempotence, FK et intégrité OK. Permissions POSIX non vérifiables sous Windows.
- Comparaison A/B des lectures sans nouvelle activité, 4 workers PHP locaux, 32 requêtes en vol : 100/500/1000/2500 réussites sans erreurs dans chaque variante. Écritures de reçus avant : 100/500/1000/2500 ; après : 0. Pour 2500 requêtes : 79,24 s → 66,35 s ; p95 1796,2 → 1364,4 ms. Les mesures de latence sont sensibles à la charge de la machine ; ce n'est pas un test de 2500 utilisateurs simultanés.
- Journaux sur le PC : Downloads/Impact-UX-Clarity-Delivery/rc-*.log.

## Conditions avant production
Ne pas déployer ou fusionner sans accord du propriétaire. Sauvegarde production vérifiée en premier ; tester sur staging Linux, vérifier droits/rotation/restauration et suppression des données dans le cycle de rétention. Vérifier OPcache dans le SAPI web, Entry Processes et workers réels ; SSH refusé depuis le PC. Tester navigation web et charge progressive sur environnement autorisé, avec latence et taux d'erreur. Aucun verdict 10000 utilisateurs simultanés. Si rollback vers ancien code, couper d'abord la voix (ancienne politique non conforme) ; restauration uniquement après plan de conservation des écritures post-migration.

## 2026-12-16 - Audit production (lecture seule) et charge locale
- cPanel CloudLinux: CPU 100%, PMEM 1 GiB, EP 20, NPROC 250, IOPS 1024; 2.66/97.66 GiB disque; 747.51 MiB/488.28 GiB trafic; zero faults sur 24h affichees. Ressources partagees par tous les sites du compte.
- PHP selector 8.4, OPcache coche, mais SAPI web non verifie; display_errors off, log_errors off, uploads/post 256M. cPanel 2FA non configure; Imunify360 present, aucune entree malveillante affichee (pas de scan frais ni test WAF).
- HEAD public: HTTP /impact/ 200 sans redirection; HTTPS 200 TLS valide pour curl, nosniff, no-cache; HSTS/CSP/XFO/Referrer-Policy/Permissions-Policy absents sur cette reponse. API me HEAD 200 JSON, no-store, nosniff, referrer same-origin. config.php/config.example.php/cron.php 403, .user.ini 404, lib/ 403, /impact-data/impact.sqlite 404. Aucun secret lu. SSH refuse et terminal cPanel inutilisable: droits POSIX, sauvegarde recente, et schema prod non confirmes.
- Charge: tests/impact/load_virtual_users.py, fixture v19 de 10000 comptes, 4 workers PHP CLI locaux sur Windows, OPcache web absent, cap client 20 requetes actives, une lecture Duo authentifiee/utilisateur/20 s. Aucun trafic ou donnee production. Resultats (utilisateurs, RPS offerts, succes, abandon cap, p95 ms):
  - 100, 5, 100, 0, 66.3
  - 500, 25, 500, 0, 60.3
  - 1000, 50, 1000, 0, 245.6
  - 2500, 125, 1592, 908, 508.3
  - 5000, 250, 942, 4058, 1119.9
  - 10000, 500, 1360, 8640, 594.2
- Zero erreur sur les requetes effectivement envoyees; 0 ecriture de recu inutile; quick_check OK, FK 0. La limite est simulee cote client, pas un test LVE reel. Le p95 exclut les abandons; la baisse au palier 10000 n'est pas une amelioration. Pas de certification 10000 utilisateurs. Journal PC: Downloads/Impact-UX-Clarity-Delivery/rc-host-load-10000.log.
- Prochaines etapes: 2FA par proprietaire; HTTPS et en-tetes compatibles avec les fonctionnalites web; logs securises, verifier backups/droits/OPcache dans environnement Linux. Demander limites superieures ou environnement dedie/staging; test progressif mixte et prolonge autorise avant lancement public. Aucun deploiement ni modification de production.

## 2026-12-16 - Performance locale, base abb80a8 / Android d0573b2
Windows, PHP CLI 4 workers, OPcache off, SQLite v19, 10000 comptes fictifs, 20 s par palier,
20 slots cote generateur, demande excedentaire abandonnee avant envoi. Aucune certification production.
Duo lecture (succes avant/apres): 100 100/100, 500 500/500, 1000 986/1000, 2500 1400/2196,
5000 1377/1868, 10000 1103/1084 (autres tests en parallele). Reprise isolee 10000: 1576/2122,
p95 668.1/486.9 ms. Charge mixte (--mixed: 60% lectures, 20% pull, 10% me, 10% envois proposes):
1000 1000/1000, 2500 1067/1657, 5000 1273/1701, 10000 1426/1564; p95 ms
84.3/90.9, 842.6/443.7, 835.5/448.0, 669/721.5. Aucun echec envoye; FK 0, quick_check OK.
Pas de mesure de cadence Android dans le generateur. Journaux PC Downloads/Impact-UX-Clarity-Delivery/perf*.log.
Pull optionnel X-Impact-Answers-SHA256, contenu trie par qid, qid,valeur,t; en UTF8, null si identique,
objet complet sinon. 1000 reponses identiques: JSON reserialise 24571 -> 348 octets. Suppression validee.
Play 151, Duo 88, delete 76, media et digest 88 + password OK. Directives Apache non testees par PHP CLI.
Aucune publication. Verifier OPcache, Apache, saturation et latence soutenue sur Linux avant lancement.
