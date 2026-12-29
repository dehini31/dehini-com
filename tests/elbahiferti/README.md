# Tests d'ELBAHI FERTI

```bash
tests/elbahiferti/run.sh [dossier] [port]   # par défaut : dossier temporaire, port 8099
```

- `setup.sh` construit un faux hébergement el-bahi.com dans le dossier : `public_html/` = contenu de `elbahiferti/`
  (site à la racine du domaine), `elbahiferti-data/` à côté, et un `config.php` qui écrit les e-mails dans
  `mail.jsonl` au lieu de les envoyer.
- `router.php` reproduit `elbahiferti/.htaccess` pour le serveur PHP intégré (`lib/`, `templates/`, `config.php`,
  bases SQLite et `.md` interdits ; toute adresse qui n'est pas un fichier réel → `index.php`).
- `e2e.js` (Node 20 + Playwright/Chromium) : pages fr/ar à 1280 px et 375 px (pas de défilement horizontal, aucune
  erreur JavaScript ni ressource manquante), copie en lecture seule (autre nom de domaine), API des rendez-vous
  (accord, validations, champ piège, origine), demande par formulaire, demande par WhatsApp (l'adresse `wa.me` est
  interceptée et le message vérifié), installation de l'administration avec le code, liste et fiche des demandes,
  statut / date / note / historique, CSRF, export CSV, inscription d'un médecin → validation → connexion → patient
  adressé → isolement des données, compte clinique créé par l'admin, rôle « accueil », réglages, blog (Markdown,
  HTML neutralisé, brouillon caché), envoi d'image de couverture et `media.php`.

Si Playwright est installé globalement : `NODE_PATH=$(npm root -g) tests/elbahiferti/run.sh`.
Aucun service réel n'est contacté (Google Fonts et WhatsApp sont interceptés).
