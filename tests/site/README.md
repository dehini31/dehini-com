# Tests du site dehini.com (version 2027)

```bash
tests/site/run.sh [dossier] [port]    # par défaut : dossier temporaire, port 8095
```

- `setup.sh` construit un faux hébergement cPanel (`public_html/`, `dehini-data/`, `admin/config.php` avec le mot
  de passe de test `mot-de-passe-test`, `site/config.php` qui écrit emails et événements Meta dans `mail.jsonl` et
  `meta.jsonl`) et y déploie le dépôt **avec `deploy.sh`** (fusion du `.htaccess` comprise).
- `unit.php` — 54 tests : déploiement, score du diagnostic, jetons anti-robot, validation, réglages, images et PDF
  locaux, adresses d'articles, Markdown, règles éditoriales (aucun chiffre inventé, pas de grille tarifaire).
- `e2e.js` — 98 tests (Playwright + Chromium) : SEO de chaque page du plan, redirections, fichiers interdits,
  plateformes intactes, formulaires et anti-spam, consentement, UTM, API Conversions sans données personnelles,
  diagnostic, admin (demandes, articles, réglages, écrans, cookie de session en double), lecteur PDF, sans JavaScript, mobile, limites d'envoi.
- `router.php` — routeur du serveur PHP intégré qui reproduit les `.htaccess` (bloc racine, `site/.htaccess`,
  `site/assets/.htaccess` : accès refusés, contrôleur, compression et cache des fichiers statiques).

Rien n'est envoyé à l'extérieur : aucun email, aucun appel à Meta ou Google.
