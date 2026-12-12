# Données d'import — bibliothèque de questions 2.2.0

`impact-2.2.0-questions.json` : copie exacte de `docs/impact-2.2.0-questions.json` du dépôt
`dehini31/impact-challenge-android`, commit `66722e3` (branche `docs/impact-2.2.0-spec`), lui-même une
transcription de l'issue GitHub #2 de ce dépôt (texte + commentaires BANQUE 1/3, 2/3, 3/3). Cahier des
charges complet et banques éditoriales : `docs/IMPACT_2_2_0_SPEC.md` et `docs/IMPACT_2_2_0_QUESTIONS.md`
du même dépôt/commit (pas dupliqués ici ; c'est un dépôt séparé, source de vérité pour l'Android).

150 modèles de questions, trois langues (ar/fr/en), 460 options traduites. Lu par
`impact_seed_library()` (`impact/lib/bootstrap.php`), appelée à la migration v9 et par l'action admin
`mod_lib_reimport`. Contenu éditorial public (aucune donnée personnelle) ; protégé par le `.htaccess` de
ce dossier uniquement pour éviter un accès direct inutile, pas pour sa confidentialité.

Ne pas éditer ce fichier à la main pour corriger un modèle déjà importé : une version dont l'origine est
`admin` n'est jamais réécrite par le réimport, donc corriger directement en base (admin bibliothèque,
à livrer) plutôt que par ce fichier.
