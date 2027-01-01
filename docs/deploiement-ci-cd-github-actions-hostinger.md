# Déploiement continu de GauDev avec GitHub Actions et Hostinger

Ce guide décrit le pipeline CI/CD du dépôt GauDev, depuis une modification dans VS Code jusqu’à sa mise en production sur Hostinger. Un push sur la branche **main** déclenche les contrôles automatiques. Le déploiement attend la réussite de la matrice CI PHP 8.4/8.5; GitHub Actions met ensuite à jour le code sur Hostinger, installe les dépendances PHP de production, applique les migrations, transfère les assets Vite et optimise Laravel.

Le serveur garde son propre fichier **.env**. Le pipeline ne copie pas la configuration locale ni les secrets applicatifs vers Hostinger.

## Initialiser le compte administrateur et les données

Le déploiement automatique applique les migrations, mais ne lance pas `db:seed`. Pour initialiser une base vide, configure d’abord dans le fichier **.env** de Hostinger, à la racine Laravel (le dossier qui contient `artisan`) :

```dotenv
GAUDEV_ADMIN_NAME="Administrateur GauDev"
GAUDEV_ADMIN_EMAIL="votre-adresse-administrateur@example.com"
GAUDEV_ADMIN_PASSWORD="un-secret-unique-d-au-moins-16-caracteres"
```

Le nom est facultatif. Utilise une adresse que tu contrôles et un mot de passe unique d’au moins 16 caractères. Saisis ces valeurs dans le `.env` du serveur, jamais dans le dépôt ou les secrets GitHub Actions : ces derniers ne sont pas injectés dans l’application par ce workflow.

Après déploiement du code, connecte-toi au serveur par SSH, place-toi dans le dossier Laravel, puis exécute :

```bash
php artisan config:clear
php artisan config:cache
php artisan migrate --force
php artisan db:seed --force
```

Le seeder crée le compte actif et vérifié puis lui attribue le rôle `super_admin` avant les seeders de contenu. Pour une adresse déjà associée à un compte actif et vérifié, il ne remplace pas le mot de passe existant. Une base vide sans les deux variables requises arrête le seeding complet avant l’import des données géographiques et évite un résultat partiel trompeur.

Le premier seeding peut prendre plusieurs minutes à cause de l’import des pays, états et villes. Les seeders sont conçus pour être relancés sans dupliquer les contenus. Après la création initiale du compte, retire `GAUDEV_ADMIN_PASSWORD` du `.env`; configure-le à nouveau seulement si tu initialises une autre base vide.

Ne lance jamais `php artisan migrate:fresh` en production : cette commande supprime toutes les tables et leurs données. Pour appliquer des migrations sans effacer la base, utilise `php artisan migrate --force`.

## Vue d’ensemble

    VS Code
      └─ commit et push vers main
           └─ GitHub Actions
                ├─ workflow tests : PHP 8.4 et 8.5, types, Pint et tests
                ├─ workflow lint : Pint, exécuté indépendamment
                └─ si la matrice CI passe sur main
                     └─ SSH vers Hostinger
                          ├─ git pull --ff-only
                          ├─ Composer en mode production
                          ├─ migrations Laravel
                          ├─ transfert de public/build par SCP
                          └─ php artisan optimize

Les workflows sont dans :

- **.github/workflows/tests.yml** : CI et déploiement Hostinger;
- **.github/workflows/lint.yml** : contrôle de qualité Pint.

## 1. Préparer le dépôt dans VS Code

### Vérifier le projet et les changements

Ouvrir le dépôt GauDev dans VS Code, puis utiliser le terminal intégré pour contrôler la branche et l’état du dépôt :

    git branch --show-current
    git status --short
    git diff --check

La branche de production utilisée par le pipeline est **main**. Le nom doit rester exactement **main** dans Git, même si l’interface GitHub est affichée en français.

Pour les changements frontend, garder **package.json** et **package-lock.json** cohérents. Si une dépendance a changé, mettre à jour le lockfile dans l’environnement de développement, puis committer les deux fichiers :

    npm install
    git status --short

Ne pas committer **node_modules**, **vendor**, **public/build**, **.env** ni une clé privée. Ces chemins sont ignorés ou doivent rester hors du dépôt.

### Contrôler et envoyer les changements

Faire les vérifications adaptées avant l’envoi :

    composer lint
    composer types:check
    php artisan test
    npm run build

Puis stage, commit et push :

    git add chemin/du/fichier-modifié
    git commit -m "Décrire le changement"
    git push origin main

Dans VS Code, les mêmes opérations sont disponibles dans **Contrôle de code source** : examiner les fichiers, les stage, écrire le message de commit, valider, puis pousser vers **origin/main**.

## 2. Configurer l’accès SSH dans Hostinger

### Informations de connexion utilisées

Les valeurs de connexion configurées pour ce déploiement sont :

| Réglage | Valeur |
| --- | --- |
| Hôte SSH | 82.25.113.188 |
| Port SSH | 65002 |
| Utilisateur SSH | u639795089 |
| Répertoire Laravel | /home/u639795089/domains/cadersaasbl.com/portfolio |
| Dépôt Git distant | https://github.com/gauthierlobanga/portofolio.git |
| Branche de production | main |

Ces valeurs de connexion ne remplacent pas le fichier **.env** de production. Les mots de passe, clés API et autres credentials applicatifs ne doivent pas être ajoutés à ce guide.

### Autoriser la clé utilisée par GitHub Actions

Dans hPanel, ouvrir **Sites web → sélectionner le site → Avancé → Accès SSH → Clés SSH**. La clé d’authentification du pipeline est enregistrée sous le nom **GitHub Actions GauDev**.

Il y a deux rôles de clé différents :

1. **Clé cliente SSH** : la partie publique est autorisée dans hPanel. La partie privée est enregistrée uniquement comme secret GitHub **HOSTINGER_SSH_PRIVATE_KEY**.
2. **Clé hôte SSH Hostinger** : elle identifie le serveur auquel le runner se connecte. Son empreinte ED25519 est vérifiée par le workflow avant toute connexion.

La clé privée cliente ne doit jamais être collée dans le dépôt, un fichier Markdown, une variable publique GitHub, une capture d’écran ou un message.

### Vérifier le répertoire du dépôt sur le serveur

La connexion interactive au serveur a confirmé le chemin, la branche et le remote. Pour refaire ces vérifications si nécessaire :

    ssh -p 65002 u639795089@82.25.113.188
    cd /home/u639795089/domains/cadersaasbl.com/portfolio
    pwd -P
    git rev-parse --is-inside-work-tree
    git branch --show-current
    git remote get-url origin
    git status --short

Le déploiement attend un dépôt Git sur **main**, lié au dépôt GitHub ci-dessus. Le **git pull --ff-only** du workflow refuse une branche distante qui ne peut pas avancer sans fusion. Ne pas corriger un échec en exécutant **git reset --hard** ou en supprimant des fichiers non suivis sans en avoir vérifié le contenu.

Lors de la vérification initiale, **public/default.php** apparaissait comme fichier non suivi sur Hostinger. Le workflow ne le supprime pas. Le laisser en place tant que son origine et son rôle n’ont pas été vérifiés.

## 3. Enregistrer les variables et le secret dans GitHub

Dans le dépôt GitHub **gauthierlobanga/portofolio**, ouvrir :

**Paramètres → Secrets et variables → Actions**

Créer les éléments au niveau du dépôt. Les valeurs de connexion non privées vont dans **Variables** :

| Nom de variable | Valeur |
| --- | --- |
| HOSTINGER_HOST | 82.25.113.188 |
| HOSTINGER_PORT | 65002 |
| HOSTINGER_USER | u639795089 |
| HOSTINGER_APP_PATH | /home/u639795089/domains/cadersaasbl.com/portfolio |
| HOSTINGER_ED25519_FINGERPRINT | SHA256:VLxLiquDmEZ2azteNcB636YJ3/rIx7LXlVFW7dGD1Sc |

Créer une entrée dans **Secrets** :

| Nom du secret | Contenu |
| --- | --- |
| HOSTINGER_SSH_PRIVATE_KEY | Le contenu complet de la clé privée cliente SSH autorisée dans hPanel |

Coller la clé privée complète, avec ses lignes **BEGIN** et **END** et ses retours à la ligne. Ne pas ajouter de guillemets. Ne jamais mettre la clé privée dans **Variables**.

**HOSTINGER_ED25519_FINGERPRINT** est l’empreinte publique du serveur Hostinger, pas celle de la clé cliente. Le workflow compare cette valeur à l’empreinte de la clé d’hôte qu’il épingle dans **tests.yml**.

### Origine de l’empreinte SSH

Le **ssh-keyscan** fourni avec certaines versions de Win32-OpenSSH a signalé une méthode KEX non prise en charge. La version fournie par Git for Windows a correctement lu la clé d’hôte :

    & 'C:\Program Files\Git\usr\bin\ssh-keyscan.exe' -T 10 -p 65002 -t ed25519 82.25.113.188

La clé ED25519 obtenue a été épinglée dans **.github/workflows/tests.yml**. Le runner n’effectue donc pas une découverte SSH non vérifiée au moment du déploiement; il calcule l’empreinte de cette clé épinglée et la compare à **HOSTINGER_ED25519_FINGERPRINT**.

Si la clé d’hôte Hostinger est renouvelée, ne remplacez pas l’empreinte à l’aveugle. Confirmez d’abord la nouvelle clé dans hPanel ou auprès de Hostinger, puis mettez à jour ensemble la clé épinglée et la variable GitHub.

## 4. Ce que les workflows exécutent

### Contrôles CI

**tests.yml** se lance sur les push et pull requests vers **develop**, **main**, **master** et **workos**. Le job **ci** exécute une matrice PHP 8.4 et PHP 8.5. Pour chaque version, il :

1. récupère le dépôt;
2. installe PHP, Composer et Node.js 22;
3. installe les dépendances Node avec **npm i** et les dépendances Composer;
4. copie **.env.example** vers **.env** dans le runner temporaire et génère une clé Laravel de test;
5. compile les assets avec **npm run build**;
6. prépare l’autoload Composer;
7. lance **composer lint**, **composer types:check** et **php artisan test**.

Le workflow **lint.yml** installe aussi les dépendances Node avec **npm install**, puis lance Pint sur les push et pull requests vers ces branches. Il s’exécute séparément : dans la configuration actuelle, le job de déploiement attend **ci**, mais ne déclare pas **quality** comme dépendance. Le statut du lint est donc visible dans GitHub, sans bloquer à lui seul le déploiement.

### Conditions de déploiement

Le job **Deploy to Hostinger** dépend de la réussite du job CI. Il se lance seulement si l’événement est un **push** sur la branche littérale **main**.

- Un push sur **main** : CI, lint, puis déploiement si CI réussit.
- Une pull request : CI et lint, sans déploiement en production.
- Un push sur une autre branche suivie : CI et lint, sans déploiement en production.

### Étapes exécutées sur le runner et Hostinger

Le job de déploiement :

1. installe les dépendances Composer de production avec **--no-dev**;
2. prépare **.env** à partir de **.env.example** uniquement dans le runner afin que les outils de build disposent du contexte attendu;
3. exécute **npm ci** et **npm run build** dans GitHub Actions; **npm ci** installe exactement les versions du lockfile;
4. vérifie que toutes les variables et le secret SSH requis sont présents;
5. installe la clé cliente dans le runner, prépare **known_hosts** avec la clé ED25519 épinglée et compare son empreinte;
6. se connecte au chemin Hostinger configuré, fait **git pull --ff-only origin main**, installe Composer en production et exécute **php artisan migrate --force**;
7. transfère le contenu de **public/build** avec **scp**;
8. exécute **php artisan optimize** sur Hostinger.

Le build Vite est effectué sur le runner GitHub parce que la compilation sur cet hébergement mutualisé a rencontré une limite de ressources. Le dossier **public/build** généré est transféré après la mise à jour du code.

Le **.env** de production reste sur Hostinger : le fichier temporaire du runner n’est pas envoyé par SSH ou SCP. Les réglages de production restent donc gérés sur le serveur et dans les systèmes de secrets déjà utilisés par l’application.

## 5. Vérifier un déploiement

Après le push depuis VS Code :

1. Ouvrir l’onglet **Actions** du dépôt GitHub.
2. Ouvrir la dernière exécution du workflow **tests**.
3. Vérifier que **ci (8.4)** et **ci (8.5)** réussissent.
4. Vérifier le contrôle **linter / qualité**. Il s’agit d’un workflow indépendant; seul le succès de **ci** est actuellement une condition déclarée du job de déploiement.
5. Sur un push vers **main**, vérifier que **Deploy to Hostinger** et **Deploy application over SSH** sont verts.
6. Ouvrir le site en production et actualiser avec **Ctrl + F5** si le navigateur conserve d’anciens assets.

Le premier déploiement complet de ce pipeline a abouti : le job SSH est passé au vert, les assets ont été publiés et les caches Laravel ont été optimisés.

## 6. Dépannage

### Le job de déploiement n’apparaît pas

Vérifier que l’exécution vient d’un **push** sur **main**, et pas d’une pull request ou d’une autre branche. Vérifier également que le job CI a terminé avec succès : le déploiement attend ce job.

### npm ci signale un lockfile désynchronisé

Cette erreur signifie que **package.json** et **package-lock.json** ne décrivent pas le même arbre de dépendances. Mettre à jour le lockfile dans le projet, vérifier le diff, puis committer les deux fichiers ensemble. Les entrées facultatives manquantes pour **@emnapi/core** et **@emnapi/runtime** ont été corrigées pendant la mise en place.

### Vite ne résout pas un chemin sous vendor

Le bundle inclut des styles ou scripts publiés par Composer. Les dépendances Composer doivent être installées avant le build Vite. Le workflow installe maintenant Composer avant **npm run build**.

### GitHub demande des identifiants Flux

Ce projet utilise FluxUI gratuit et ne nécessite pas de credentials de licence payante. Les contrôles inutiles **FLUX_USERNAME** et **FLUX_LICENSE_KEY** ont été retirés des workflows.

### La vérification SSH échoue

- **Secret absent** : vérifier que **HOSTINGER_SSH_PRIVATE_KEY** est créé dans **Secrets**, avec tout le contenu de la clé privée.
- **Authentification refusée** : vérifier que la partie publique correspondante est autorisée dans hPanel, que l’utilisateur et le port sont exacts, et que la clé privée n’a pas été tronquée.
- **Empreinte différente** : vérifier **HOSTINGER_ED25519_FINGERPRINT** caractère par caractère. Ne pas désactiver **StrictHostKeyChecking**.
- **ssh-keyscan local signale un KEX non pris en charge** : utiliser la commande Git for Windows indiquée plus haut pour inspecter la clé; le workflow actuel utilise la clé d’hôte épinglée.

### Le git pull --ff-only échoue

Se connecter au serveur et inspecter **git status --short**, **git branch --show-current** et **git remote -v**. Ne pas effacer de modifications ou fichiers non suivis sans les identifier. Le workflow ne force pas la branche et n’écrase pas les données de production.

## 7. Règles de sécurité et d’exploitation

- Ne jamais committer **.env**, une clé SSH privée, un mot de passe de base de données ou une clé API.
- Conserver le fichier **.env** de production et les médias utilisateurs sur Hostinger; le pipeline ne les synchronise pas depuis VS Code.
- Utiliser **Secrets** pour toute valeur privée. Les variables d’Actions servent ici aux paramètres de connexion et à l’empreinte publique.
- Garder **StrictHostKeyChecking=yes** et la vérification d’empreinte active.
- Ne pas lancer de **composer update** directement en production. Le déploiement utilise **composer.lock**.
- Les migrations sont lancées automatiquement avec **--force**. Sauvegarder la base avant une migration à risque et relire les migrations concernées.
- Ne pas modifier manuellement le code suivi sur Hostinger; faire les changements dans VS Code, les tester et les pousser dans Git.
- Ne pas supprimer de fichiers non suivis sur Hostinger sans les avoir examinés.

## Références du dépôt

- Workflow CI/CD : [../.github/workflows/tests.yml](../.github/workflows/tests.yml)
- Workflow Pint : [../.github/workflows/lint.yml](../.github/workflows/lint.yml)
- Guide serveur Hostinger : [SERVER.md](SERVER.md)
- Index des guides : [README.md](README.md)
