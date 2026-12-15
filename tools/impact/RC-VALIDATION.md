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
