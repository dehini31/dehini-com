# Défi Impact — application mobile (Android et iPhone)

Application native du [Défi Impact](https://dehini.com/impact/), écrite avec **Expo / React Native**
(TypeScript). Un seul code pour Android et iPhone. Elle utilise le même serveur que le site
(`impact/api.php`) : mêmes comptes, mêmes réponses, même mur, mêmes statistiques dans l'admin.

## Ce que fait l'application

| Onglet / écran | Contenu |
| --- | --- |
| **Accueil** | Question du jour (la même que sur le site), progression, compteurs, les trois univers, aperçu de l'impact mondial, derniers récits |
| **Défi** | Les 1000 questions, filtres par univers, carte à glisser (droite = positif, gauche = négatif, haut = aucun ; inversé en arabe), « Passer », « Précédente », ce qu'ont répondu les autres |
| **Résultat** | Anneau positif / aucun / négatif, lecture du profil, univers, liste des réponses (modifiables), raconter un impact positif, partager, recommencer |
| **Le mur** | Derniers impacts positifs publiés, j'aime / je n'aime pas, signaler, chargement en continu |
| **Compte** | Inscription, connexion, mot de passe oublié, emails de rappel, mes récits, langue, déconnexion, **suppression du compte** (exigée par Google Play et l'App Store) |
| **Question** | Votre réponse, la répartition mondiale, les expériences positives des autres |
| **Récit** | Écrire / modifier / supprimer son impact positif (compte requis, brouillon gardé sur le téléphone) |
| **Impact mondial** | Pouls du monde, « vous et le monde », univers, classements, pays |

- **Trois langues** (français, arabe, anglais), textes repris du site ; l'arabe s'affiche de droite à gauche.
- **Sans compte et hors ligne** : les réponses sont gardées sur le téléphone et partent au serveur dès que
  le réseau revient. À l'inscription, elles rejoignent le compte.
- **Session sécurisée** : le jeton de connexion est rangé dans le stockage chiffré du téléphone
  (Keychain / Keystore) et envoyé dans l'en-tête `X-Impact-Token` (pas de cookie).
- **Statistiques** : chaque ouverture compte dans l'admin (Statistiques → « Application mobile
  (ouvertures) »), et les personnes dans l'application apparaissent dans « en ligne en ce moment ».

## Prérequis côté serveur

L'application a besoin de la version de `impact/api.php` qui accepte `X-Impact-Token` (livrée avec
l'application). Déployer le site **avant** de distribuer l'application :

```bash
cd ~/dehini-com && git pull -q && cp -rf impact ~/public_html/
```

Sans cette mise à jour, le défi marche, mais pas la connexion aux comptes.

## Essayer sur votre téléphone (5 minutes)

À faire **sur votre ordinateur** (Windows, Mac ou Linux), pas sur le serveur cPanel : le téléphone doit
pouvoir joindre l'ordinateur.

1. Installer **Node.js 22 LTS** (ou plus récent) depuis [nodejs.org](https://nodejs.org). Les versions
   18 et 20 ne marchent pas avec cette application. Vérifier avec `node -v` (il faut v22.13 ou plus).
2. Récupérer le code : `git clone https://github.com/dehini31/dehini-com.git`, ou sur GitHub
   **Code → Download ZIP**, puis décompresser.
3. Dans un terminal, ouvert dans le dossier `dehini-com/impact-app` :

```bash
npm install
```

```bash
npx expo start
```

4. Installer **Expo Go** à jour (Play Store / App Store) sur le téléphone, puis scanner le QR code
   (Android : depuis Expo Go ; iPhone : avec l'appareil photo). L'application s'ouvre et utilise le vrai
   site dehini.com. Chaque modification du code se voit tout de suite sur le téléphone.

En cas de problème :

| Message | Solution |
| --- | --- |
| `'&&' n'est pas un séparateur d'instruction valide` (PowerShell) | Taper les commandes une par une |
| `npm` ou `node` introuvable, ou `Unsupported engine` / erreurs à l'installation | Installer Node.js 22 LTS, fermer et rouvrir le terminal |
| Le téléphone tourne puis « Could not connect » / délai dépassé | Téléphone et ordinateur sur le même Wi-Fi ; sinon lancer `npx expo start --tunnel` |
| « Project is incompatible with this version of Expo Go » | Mettre à jour Expo Go depuis le store (il faut le SDK 58) |
| Écran rouge dans l'application | Envoyer une capture : le message dit quel fichier est en cause |

Tester contre un autre serveur (copie de test) :

```bash
EXPO_PUBLIC_API_URL=https://exemple.com/impact/api.php npx expo start
```

## Fabriquer l'application (sans Android Studio ni Mac)

La fabrication se fait dans le cloud d'Expo (gratuit pour quelques builds par mois). Une fois :

```bash
npm install -g eas-cli
eas login
eas init
```

(`eas init` relie le projet à votre compte Expo et ajoute son identifiant dans `app.json`.)

**APK Android à installer directement** (pour tester ou partager le fichier) :

```bash
eas build -p android --profile preview
```

Le lien de téléchargement de l'APK s'affiche à la fin.

**Google Play** (fichier `.aab`) :

```bash
eas build -p android --profile production
```

Puis dans la [Google Play Console](https://play.google.com/console) (compte développeur, 25 $ une
fois) : créer l'application « Défi Impact », envoyer le `.aab` (ou `eas submit -p android`), remplir la
fiche (description, captures, politique de confidentialité, questionnaire sur les données collectées :
adresse email et nom pour les comptes, réponses et récits).

**iPhone / App Store** : compte Apple Developer (99 $ par an), puis :

```bash
eas build -p ios --profile production
eas submit -p ios
```

EAS crée les certificats Apple tout seul ; pas besoin de Mac.

Identifiants de l'application : `com.dehini.impact` (Android et iOS). À chaque nouvelle version
publiée sur les stores, augmenter `version` dans `app.json` (le numéro de build s'incrémente seul).

## Organisation du code

```
impact-app/
  app.json            nom, icônes, identifiants, adresse de l'API (extra.apiUrl)
  eas.json            profils de fabrication (preview = APK, production = stores)
  assets/             icône, icône adaptative Android, écran de démarrage
  scripts/sync-from-site.mjs   reprend les textes et les questions du site
  src/
    app/              écrans (Expo Router : un fichier = un écran)
      (tabs)/         les 5 onglets
      question/[id].tsx, story/[qid].tsx, auth.tsx, monde.tsx
    components/       éléments d'interface (boutons, réponses, récits…)
    lib/
      api.ts          appels au serveur (jeton, CSRF, ETag des questions)
      store.tsx       état de l'application, envoi des réponses, comptes
      i18n.ts         textes fr / ar / en, pluriels, nombres
      theme.ts        couleurs et polices du site
    data/             textes et questions du site (générés par npm run sync)
```

Quand des textes du site changent : `npm run sync` (les questions, elles, se mettent à jour toutes
seules dans l'application : elle les télécharge au démarrage).

Vérifications avant de publier : `npx tsc --noEmit`, `npx expo lint`, `npx expo-doctor`.
