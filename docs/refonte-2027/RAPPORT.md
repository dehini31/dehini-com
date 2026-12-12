# Refonte de dehini.com — version 2027 : rapport de livraison

*8 décembre 2026 — Claude Code (session cloud). Branche **`claude/confident-hamilton-t99rbn`**, partie de `main` @ `31083fa`.*

> **Rien n'est en production.** La nouvelle version vit uniquement sur cette branche. Fusionner la branche dans
> `main` ne met **pas** le nouveau site en ligne (voir § 10) : il ne s'affiche qu'après le remplacement de la ligne
> cron par `deploy.sh`, à faire par vous après validation.

## 1. Ce que vous avez à valider

1. **Le rendu** : captures bureau et mobile (§ 12) ou, mieux, la version de test (§ 12, « Consulter la version »).
2. **Les textes** (positionnement, constat, approche, expertises, secteurs, études de cas, à propos) : écrits à partir
   de votre parcours réel (`data.json`, README) — **aucun chiffre, témoignage ou résultat inventé**. Relisez
   surtout les études de cas (§ 2.4) et la classification d'ELBAHI FERTI en « prestation client ».
3. **Les deux articles Insights** livrés **en brouillon** (admin → Insights) : à relire, puis publier ou supprimer.
4. **Les points ouverts du § 11** (durées de conservation, photos, prise de rendez-vous, identifiants de mesure…).
5. **La mise en production** (§ 10) : fusion de la branche, puis remplacement de la ligne cron.

**Maquette** : la demande mentionnait une « maquette jointe » ; **aucune maquette n'a été reçue** dans cette session.
La direction artistique a donc été définie à partir du brief (studio créatif premium, typographie expressive,
illustrations conceptuelles). Si vous avez une maquette, envoyez-la : les couleurs et la typographie sont
centralisées (variables CSS en tête de `site/assets/site.css`).

## 2. Ce qui a été fait

### 2.1 Architecture

| Avant | Après |
|---|---|
| Une page `index.html` (102 Ko) qui construit tout son contenu **dans le navigateur** à partir de `data.json` : sans JavaScript, ou si `data.json` ne charge pas, la page reste presque vide (79 mots, H1 vide dans le HTML) | Site **rendu côté serveur** en PHP 8 (`index.php` + `site/`), 33 pages indexables. `data.json` est lu côté serveur, avec des valeurs de secours : une erreur de `data.json` ne laisse jamais une page vide |
| Polices Google Fonts, icônes Lucide (jsDelivr), images Unsplash | Tout est servi depuis dehini.com : polices **Fraunces** et **Manrope** auto-hébergées (licence OFL), icônes SVG en ligne, images WebP locales. Aucun service tiers avant consentement. Seule exception : le lecteur PDF de `/realisations` (PDF.js, comme avant), chargé depuis jsDelivr uniquement quand un visiteur ouvre un PDF |
| Pas de formulaire : contact par email / WhatsApp uniquement | Formulaire de collaboration, diagnostic interactif, page de confirmation, demandes enregistrées et suivies dans l'admin |

- Aucune étape de build, aucun gestionnaire de paquets (règle R1 du dépôt). Base SQLite hors `public_html` :
  `~/dehini-data/site.sqlite` (demandes, diagnostics, articles, réglages), migrations additives (`PRAGMA user_version`).
- **Amélioration progressive** : tous les formulaires sont de vrais formulaires HTML (POST → page de confirmation) ;
  le JavaScript ne fait qu'améliorer (étapes du diagnostic, validation, animations). Testé sans JavaScript.
- **Les autres projets du domaine ne sont pas touchés** : `/impact/`, `/metakpis/`, `/swanbida/`, `/marketing/`,
  `/maillage/`, `/studioma/`, `/elbahiferti/`, `/.well-known/`, `/admin/`, `/uploads/`, `/img/` sont exclus du
  routage du nouveau site (bloc `.htaccess`, vérifié par les tests).

### 2.2 Pages

| Adresse | Contenu |
|---|---|
| `/` | Hero (« Révéler votre valeur. Construire votre place sur le marché. », CTA « Demander un diagnostic » et « Découvrir mon approche »), Le constat (6 freins), Le digital comme levier de compétitivité (démonstration interactive : la même entreprise avant / après une présence structurée), Mon approche (6 étapes), 4 expertises, études de cas, à propos, Insights, bandeau diagnostic |
| `/approche` | Méthode en 6 étapes (Comprendre → Révéler → Structurer → Activer → Mesurer → Faire évoluer), livrables de chaque étape |
| `/services` + 4 pages | Stratégie & Branding, Écosystème digital, Marketing & Acquisition, IA & Automatisation : problèmes traités, interventions, livrables, déroulé, études de cas liées. **Aucune grille tarifaire** |
| `/secteurs` + 4 pages | Promotion immobilière, Industrie & B2B, Commerce & distribution, Santé & laboratoires : enjeux du secteur, leviers, expérience réelle dans le secteur |
| `/realisations` + 10 études de cas | Vitrine des plateformes en ligne (aperçu en direct, lecteur PDF des projets de l'admin conservés), puis études de cas classées par nature (§ 2.4) |
| `/a-propos` | Parcours (repris de `data.json`), photo réelle, compétences, formation |
| `/insights` (+ `/insights/<slug>`, filtres par catégorie) | Articles publiés depuis l'admin, adresses propres, JSON-LD Article. Les 2 premiers articles sont en brouillon |
| `/diagnostic` | Diagnostic de maturité digitale (§ 2.3) |
| `/contact` | Formulaire de collaboration (besoins, objectifs, échéance, préférence de contact), WhatsApp, email, prise de rendez-vous si un lien est réglé |
| `/merci` | Confirmation (non indexée), conversion déclenchée une seule fois |
| `/confidentialite` | Politique de confidentialité (données collectées, finalités, durées, mesure d'audience, droits — loi 18-07) |
| 404 | Page « introuvable » utile (liens vers les pages principales), vrai statut 404 |

### 2.3 Diagnostic de maturité digitale

- **8 dimensions, 16 questions** (positionnement, visibilité, site, réseaux sociaux, acquisition, conversion et suivi,
  données et mesure, automatisation et IA), profil facultatif (secteur, taille, clientèle), environ 4 minutes.
- Résultat immédiat **sans coordonnées** : score indicatif sur 100, niveau, détail par dimension, **3 axes
  prioritaires** avec recommandations. Le texte précise que c'est une **auto-évaluation indicative, pas une
  certification ni une mesure de performance**.
- Contact **volontaire** après le résultat (« recevoir une analyse approfondie »). Diagnostic anonyme sinon,
  supprimé automatiquement après deux ans. Le calcul est fait **côté serveur** (pas de score falsifiable dans le
  navigateur) ; fonctionne sans JavaScript (questionnaire complet sur une page).
- Statut et provenance suivis : chaque diagnostic garde sa source (UTM, page d'arrivée), chaque demande liée reprend
  le score et le détail.

### 2.4 Études de cas : nature clairement distinguée

Chaque étude de cas porte une étiquette visible et un texte qui ne présente rien d'autre que ce que vous avez fait :

| Nature | Études de cas |
|---|---|
| **Expérience professionnelle** (en poste) | YINVESTI, BUILD PROM, TWO-B Textile |
| **Projet propre** (vos marques et plateformes) | Rotinia, Swanbida, Dowaya Manager, Studioma, Maillage, Défi Impact |
| **Prestation client** | ELBAHI FERTI *(classification à confirmer)* |

Images : uniquement vos captures réelles des plateformes en ligne (`img/projets/`, refaites en WebP), votre photo
(`portrait`) et la photo du stand YINVESTI déjà présente sur le site. Aucune image générée n'est présentée comme vos
locaux ou vos réalisations ; les illustrations sont des compositions graphiques abstraites (points, cercles),
clairement décoratives.

### 2.5 Conversion

- CTA principal « Demander un diagnostic » partout (en-tête, hero, bandeaux), CTA secondaire vers la méthode.
- Formulaire de collaboration + WhatsApp (bouton flottant, numéro réglable dans l'admin) + email ; bouton « Réserver
  un appel » affiché seulement si un lien de prise de rendez-vous est réglé (aucun n'existe aujourd'hui).
- **Provenance** : paramètres UTM, page d'arrivée et site d'origine de la première visite gardés dans le navigateur
  et joints à la demande (rien n'est envoyé tant que la personne n'envoie pas de formulaire).
- **Alerte email** à chaque demande (réponse directe au prospect), référence `MD-XXXXXX`.
- **Admin** (`/admin/`, même mot de passe qu'avant) : nouveaux onglets *Demandes* (filtres, statut : nouvelle →
  contactée → qualifiée → proposition → gagnée / perdue / spam, notes privées, historique, export CSV, WhatsApp et
  email en un clic), *Diagnostics* (statistiques par dimension, niveau, secteur, provenance), *Insights* (articles en
  Markdown, image de couverture, brouillon / publié), *Réglages du site* (WhatsApp, email d'alerte, prise de
  rendez-vous, GTM, GA4, Pixel Meta, code de test CAPI, Search Console). Les onglets existants (`data.json`) sont
  inchangés.

### 2.6 Direction artistique

Papier chaud `#f4f0e8`, encre `#121212`, accent orange `#ff5a1f` (texte accentué `#b4360a`, contraste AA) ; titres
en Fraunces (italique pour les mots-clés), texte en Manrope. Illustrations SVG conceptuelles (« votre valeur, enfin
visible »), révélations au défilement, étapes de la méthode qui se suivent au scroll, sections sombres arrondies.
Animations désactivées si le visiteur a demandé « réduire les animations ».

## 3. Audit initial (site en ligne, 8 décembre 2026)

- Contenu rendu dans le navigateur : HTML initial quasi vide pour les robots qui n'exécutent pas JavaScript et pour
  les aperçus de partage ; dépendance critique à `data.json` (chargé sans cache à chaque visite).
- Une seule page : une seule adresse à positionner, plan du site de 6 adresses (dont 5 plateformes).
- Mise en page qui bouge au chargement : **CLS 0,644 sur bureau** (contenu injecté après coup).
- Trois services tiers bloquants ou critiques (Google Fonts, jsDelivr, Unsplash) avant tout consentement.
- Aucun parcours de conversion mesurable : pas de formulaire, pas de suivi de provenance, pas de stockage des
  demandes.
- Points positifs conservés : balises de partage (Open Graph), JSON-LD Person/WebSite, admin `data.json`, vitrine des
  plateformes avec aperçu en direct, projets avec PDF interactif.

## 4. Lighthouse avant / après

Lighthouse 12, throttling simulé (mobile : Moto G, 4G lente ; bureau : preset desktop). Rapports HTML complets livrés
avec les captures.

**Même serveur, mêmes conditions** (PHP local, compression activée comme sur l'hébergement) — page d'accueil :

| | Ancien site, mobile | **Nouveau, mobile** | Ancien site, bureau | **Nouveau, bureau** |
|---|---|---|---|---|
| Performance | 70 | **100** | 76 | **100** |
| Accessibilité | 93 | **100** | 96 | **100** |
| Bonnes pratiques | 100 | **100** | 100 | **100** |
| SEO | 100 | **100** | 100 | **100** |
| FCP | 2,0 s | **0,9 s** | 0,6 s | **0,2 s** |
| LCP | 3,2 s | **1,8 s** | 0,9 s | **0,4 s** |
| TBT (indicateur de l'INP en labo) | 70 ms | **30 ms** | 0 ms | **0 ms** |
| CLS | 0,539 | **0** | 0,616 | **0** |
| Poids | 548 Ko | **140 Ko** | 882 Ko | **140 Ko** |

**Site en ligne aujourd'hui** (https://dehini.com, mesuré depuis le conteneur de travail) : mobile performance 81,
accessibilité 96, LCP 4,2 s, CLS 0, 461 Ko ; bureau performance 61, LCP 1,9 s, **CLS 0,644**, 787 Ko.

**Nouveau site, toutes les pages principales** (même serveur local) :

| Page | Mobile perf / a11y / BP / SEO | LCP mobile | CLS | Bureau perf / a11y / BP / SEO |
|---|---|---|---|---|
| Accueil | 100 / 100 / 100 / 100 | 1,8 s | 0 | 100 / 100 / 100 / 100 |
| Diagnostic | 100 / 100 / 100 / 100 | 1,8 s | 0 | 100 / 100 / 100 / 100 |
| Réalisations | 99 / 100 / 100 / 100 | 2,2 s | 0 | 100 / 100 / 100 / 100 |
| Service (Stratégie & Branding) | 100 / 100 / 100 / 100 | 1,7 s | 0 | 100 / 100 / 100 / 100 |
| Étude de cas (YINVESTI) | 99 / 100 / 100 / 100 | 2,0 s | 0 | 100 / 100 / 100 / 100 |
| À propos | 99 / 100 / 100 / 100 | 2,0 s | 0 | 100 / 100 / 100 / 100 |
| Contact | 99 / 100 / 100 / 100 | 1,8 s | 0 | 100 / 100 / 100 / 100 |

**Limites — ce ne sont pas des résultats de production** :
- mesures sur un serveur local (temps de réponse du serveur quasi nul) ; l'hébergement réel ajoutera son temps de
  réponse ;
- la compression gzip et le cache longue durée des fichiers statiques sont déclarés dans `site/assets/.htaccess`
  (mod_deflate, mod_expires) ; leur activation sur l'hébergement **n'a pas pu être vérifiée** ;
- l'INP ne se mesure pas en laboratoire (TBT donné à titre indicatif) : il faudra le lire dans Search Console /
  PageSpeed Insights (données réelles) quelques semaines après la mise en ligne ;
- **à refaire après déploiement** : PageSpeed Insights sur `/`, `/diagnostic`, `/realisations`, `/contact`.

Objectifs demandés (mobile perf ≥ 90, SEO ≥ 95, accessibilité ≥ 95, LCP ≤ 2,5 s, CLS ≤ 0,1, INP ≤ 200 ms) :
**atteints en local** pour tout ce qui se mesure en laboratoire ; INP et valeurs de production à confirmer.

## 5. Rapport SEO

- **33 adresses** dans `/sitemap.xml` (généré, articles publiés inclus automatiquement), `robots.txt` déclare le
  plan, exclut `/admin/`, `/api/` et `/merci`.
- Chaque page : **un seul H1**, titre et description uniques (vérifié par les tests sur toutes les pages du plan),
  `canonical` absolu, Open Graph + Twitter Card, image de partage 1200×630, `lang="fr"`, fil d'Ariane visible.
- HTML sémantique complet sans JavaScript : 1 474 mots visibles sur l'accueil (contre 79), 56 liens internes.
- **JSON-LD** : `Person`, `ProfessionalService` (zone : Algérie), `WebSite`, `WebPage` / `AboutPage`,
  `BreadcrumbList`, `Service` + `OfferCatalog` sur les pages expertises, `CreativeWork` sur les études de cas,
  `Article` sur les articles.
- **Redirections 301** : `/index.html` et `/index.php` → `/`, barre oblique finale retirée, `http` → `https`.
  L'ancien site n'avait qu'une adresse : aucune autre redirection nécessaire ; les 6 adresses de l'ancien plan
  répondent toujours (vérifié).
- `/merci` en `noindex`. Vraie page 404 (statut 404).
- **hreflang** : non utilisé (le site n'est publié qu'en français ; l'architecture prévoit l'arabe et l'anglais).
- **Search Console** : champ « code de validation » dans l'admin → balise `google-site-verification`. Après la mise
  en ligne : valider la propriété, soumettre `https://dehini.com/sitemap.xml`.
- Images : `alt` descriptifs, dimensions déclarées, `srcset` WebP, chargement différé hors écran.

## 6. Accessibilité

- axe-core : **0 violation** sur 17 pages × 2 tailles d'écran (34 combinaisons) et sur la page de résultat du
  diagnostic ; Lighthouse accessibilité 100 sur toutes les pages mesurées.
- Lien d'évitement, focus visible, navigation clavier (menu mobile, diagnostic, fenêtres d'aperçu), libellés de
  formulaires et messages d'erreur reliés aux champs, contrastes AA, `prefers-reduced-motion` respecté.

## 7. Tests fonctionnels

`tests/site/run.sh` construit un faux hébergement cPanel neuf (déployé par `deploy.sh`) et lance :

- **54 tests unitaires** (`tests/site/unit.php`) : déploiement (fusion du `.htaccess`, idempotence, fichiers
  jamais touchés), calcul du score, jetons anti-robot, validation des formulaires, réglages, images et PDF locaux,
  adresses d'articles, Markdown sans HTML exécutable, règles éditoriales (aucun chiffre inventé, pas de grille
  tarifaire, pas de « certification »).
- **98 tests de bout en bout** (`tests/site/e2e.js`, Playwright) : SEO de toutes les pages du plan, redirections,
  404, fichiers interdits (`site/lib`, `config.php`, `deploy.sh`, `HANDOFF.md`…), plateformes intactes, protections
  des formulaires (robot, envoi trop rapide, jeton), diagnostic sans JavaScript, connexion admin et CSRF,
  consentement (aucun traceur avant accord), provenance UTM, parcours de contact, alerte email, événements Meta sans
  données personnelles, diagnostic pas à pas, suivi des demandes, export CSV, articles, aperçu en direct, lecteur
  PDF, écrans de l'admin, ancien cookie de session en double, mobile (aucun débordement, menu), limite d'envois.

**Résultat du 8 décembre 2026 : 54/54 et 96/96 réussis ; le 12 décembre, après la correction du cookie : 54/54 et
98/98.**

Vérifié aussi à la main : la **transition** — avec l'ancienne ligne cron (qui ne copie pas les nouveaux fichiers),
l'admin actuelle fonctionne toujours (connexion, lecture et enregistrement de `data.json`), les onglets du nouveau
site affichent « Disponible une fois le nouveau site déployé ».

## 8. Sécurité et données personnelles

- Validation **côté serveur** de tous les champs (longueurs, listes fermées, email, téléphone), requêtes préparées,
  échappement de tout contenu affiché, Markdown des articles sans HTML.
- Anti-spam : champ piège, jeton horodaté signé (envoi refusé s'il est trop rapide ou trop ancien), **limites par
  adresse IP** (6 demandes et 30 diagnostics par heure), 10 essais de connexion admin par quart d'heure.
- En-têtes : Content-Security-Policy stricte (aucun script en ligne), HSTS, `X-Frame-Options`, `Referrer-Policy`,
  `Permissions-Policy`, `nosniff`. Redirection HTTPS. Cookie admin `HttpOnly`, `Secure`, `SameSite=Lax`,
  chemin `/` car partagé avec les autres plateformes (correction du 12 décembre) ; un ancien cookie du même nom
  resté en double dans le navigateur est écarté puis effacé (cause de « Impossible de charger le contenu » le
  12 décembre) ; jeton CSRF sur toute écriture. *(Correction du 9 décembre 2026 :
  limité d'abord à `/admin/`, il n'atteignait plus les administrations d'Impact, Studioma, Maillage,
  Marketing et Stats Meta KPIs, qui lisent la même session — décision S13 ; voir `HANDOFF.md`.)*
- Code, bibliothèques et vues inaccessibles depuis le web (`site/lib`, `site/views`, `config.php`, `deploy.sh`,
  documents du dépôt) ; base de données hors `public_html`.
- **Aucun secret dans le code ni dans le navigateur** : le jeton de l'API Conversions Meta se dépose dans
  `~/dehini-data/meta-token.txt` (jamais saisi dans l'admin, jamais renvoyé par l'API).
- Données conservées : demandes (suivi de la relation, puis au plus 3 ans — **suppression manuelle** depuis l'admin),
  diagnostics anonymes (supprimés automatiquement après 2 ans). Export CSV pour vos sauvegardes.
- Sauvegarde : la base `~/dehini-data/site.sqlite` n'est pas encore dans la sauvegarde nocturne (voir § 11).

## 9. Mesure d'audience et consentement

- Bandeau de consentement (mesure d'audience / publicité séparées) affiché **seulement si** un identifiant GTM, GA4
  ou Pixel est réglé ; **aucun script Google ou Meta chargé avant l'accord** (vérifié par les tests).
- Événements (GA4 / GTM → Meta Pixel) : `collaboration_request` ou `contact_request` + `generate_lead` → `Lead`
  (demande envoyée, une seule fois, sur la page de confirmation) ; `diagnostic_start` → `DiagnosticStart` ;
  `diagnostic_complete` → `DiagnosticComplete` ; `service_view` → `ViewContent` (pages expertises et secteurs) ;
  `whatsapp_click` → `Contact` ; `booking_click` → `Schedule` ; `email_click`, `diagnostic_cta_click`,
  `service_contact_click` (GA4 seulement). Avec GTM, les mêmes noms arrivent dans le `dataLayer`.
- **API Conversions Meta** côté serveur : seulement avec l'accord publicité du visiteur, avec le même identifiant
  d'événement que le Pixel (pas de double comptage), et **sans nom, email ni téléphone** (navigateur, IP, cookies
  `_fbp` / `_fbc` uniquement).

## 10. Mise en production (après votre validation)

1. **Fusionner** la branche dans `main` (pull request). Effet immédiat par le cron actuel : seuls
   `admin/index.html`, `admin/api.php` (sécurité de connexion renforcée) et `robots.txt` changent ; le site public
   reste l'ancien. Vérifié en simulation.
2. Dans **cPanel → Tâches Cron**, remplacer la longue commande actuelle par :

   ```bash
   cd ~/dehini-com && bash deploy.sh 2>> ~/deploy-dehini.log
   ```

   Au passage suivant (≤ 5 minutes), `deploy.sh` copie le nouveau site, ajoute le bloc `# BEGIN dehini.com` à
   `~/public_html/.htaccess` (copie de sécurité `.htaccess.avant-dehini`) et continue de déployer toutes les
   plateformes comme avant. `~/deploy-dehini.log` vide = tout va bien.
3. Vérifier : `https://dehini.com/`, `/diagnostic`, `/contact` (envoyer une demande de test, la retrouver dans
   l'admin, recevoir l'alerte email), puis `/impact/`, `/studioma/`, `/swanbida/`, `/maillage/`, `/admin/`.
4. Admin → Réglages du site : email d'alerte, identifiants GA4 / GTM / Pixel, code Search Console.
5. Facultatif : déposer le jeton CAPI dans `~/dehini-data/meta-token.txt` (`chmod 600`).

**Retour arrière** (sans perte de données) : restaurer `~/public_html/.htaccess.avant-dehini` en `.htaccess`
(ou supprimer le bloc `# BEGIN dehini.com … # END dehini.com`) — l'ancienne page `index.html`, jamais supprimée,
redevient la page d'accueil. Remettre l'ancienne ligne cron si besoin.

## 11. Problèmes restants et points ouverts

| # | Point | Action proposée |
|---|---|---|
| 1 | Maquette annoncée mais **non reçue** | Me l'envoyer si elle existe ; ajustements visuels ensuite |
| 2 | Le `.htaccess` racine et ceux de `site/` n'ont **pas pu être testés sur un vrai Apache** (installation refusée dans l'environnement de test) ; leur comportement est reproduit par le routeur de test | Vérifier les adresses du § 10.3 juste après l'activation ; retour arrière immédiat possible |
| 3 | Compression / cache (mod_deflate, mod_expires) non vérifiés sur l'hébergement | PageSpeed Insights après déploiement |
| 4 | **Peu de photos réelles** : portrait, stand YINVESTI et captures des plateformes ; pas de photos de missions ou d'équipes | Me fournir des photos réelles (réunions, ateliers, événements, produits) pour les études de cas |
| 5 | ELBAHI FERTI classé en **prestation client** | Confirmer (sinon « projet propre ») |
| 6 | Durées de conservation (demandes 3 ans, diagnostics 2 ans) et texte de confidentialité **non relus par un juriste** | Confirmer ; la suppression des demandes est manuelle |
| 7 | Pas de lien de **prise de rendez-vous** | Créer un Calendly / Google Agenda et le coller dans l'admin (sinon le bouton reste masqué) |
| 8 | Identifiants **GA4 / GTM / Pixel / Search Console** à régler ; jeton CAPI à déposer | Après déploiement (§ 10.4) |
| 9 | 2 articles Insights en **brouillon** | Relire et publier |
| 10 | `~/dehini-data/` pas encore dans la **sauvegarde nocturne** (celle de Studioma) | Ajouter une copie de `site.sqlite` à la tâche de sauvegarde |
| 11 | Envoi des alertes par la fonction `mail()` de l'hébergement (comme les autres plateformes) : délivrabilité non testée en réel | Envoyer une demande de test après déploiement ; vérifier les indésirables |
| 12 | Versions arabe / anglaise : architecture prête, **non traduites** | À décider |
| 13 | Mesures réelles (INP, LCP terrain) indisponibles avant la mise en ligne | Search Console → Signaux Web essentiels après quelques semaines |

## 12. Consulter la version et les captures

- **Captures** : 28 images pleine page (14 pages × bureau 1440 px et mobile 390 px ×2), envoyées dans la
  conversation (archive ZIP + sélection). Elles se refont avec `tools/site-captures.js` (en-tête du fichier).
- **Version consultable** sur votre ordinateur (PHP 8 avec pdo_sqlite) :

  ```bash
  git fetch origin && git switch claude/confident-hamilton-t99rbn
  tests/site/setup.sh /tmp/dehini-apercu 8095
  php -S 127.0.0.1:8095 -t /tmp/dehini-apercu/public_html tests/site/router.php
  ```

  puis ouvrir `http://127.0.0.1:8095/` (admin : `/admin/`, mot de passe de test `mot-de-passe-test`).
- **Tests** : `tests/site/run.sh` (environ 1 minute).
