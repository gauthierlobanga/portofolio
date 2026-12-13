# Communauté, groupes Campus et recherche du tableau de bord

## Introduction

Ce document décrit la tranche d’intégration qui sépare le fil public des publications propres aux groupes Campus, sécurise l’accès aux groupes, ajoute les événements et annonces de groupe, relie les invitations et les mentions aux bons membres, et corrige la recherche du tableau de bord lorsqu’un mot-clé est fourni sous forme de tableau.

Les groupes réutilisent le modèle de publication communautaire. Une publication publique conserve `campus_group_id = null`; une publication de groupe reçoit l’identifiant du groupe. Cette distinction permet de garder un seul système de commentaires, de réactions et de modération tout en contrôlant séparément la visibilité.

## Résumé du correctif de base de données

La page `/communaute` exécute des agrégations sur les publications qui n’appartiennent à aucun groupe. Elle filtre donc `community_posts.campus_group_id` avec `WHERE campus_group_id IS NULL`. Le code avait été déployé alors que la migration ajoutant cette colonne n’avait pas encore été exécutée, ce qui provoquait `SQLSTATE[42S22] Unknown column campus_group_id`.

La migration `2026_12_12_092953_add_campus_group_scope_to_community_posts_table.php` ajoute :

- `campus_group_id`, une clé UUID nullable vers `campus_groups.id`;
- une suppression en cascade des publications si le groupe est supprimé;
- un index composé sur `campus_group_id` et `created_at`, utilisé par le fil de groupe.

Les publications déjà présentes restent des publications globales : leur nouvelle colonne vaut `NULL`.

La migration `2026_12_11_100431_enhance_community_posts_engagement_and_moderation.php` complète les publications avec les sondages, favoris, verrouillage et compteurs. Les champs `is_solved` et `solution_comment_id` existent déjà depuis `2026_12_03_214414_add_community_content_moderation_fields.php`; la migration de décembre vérifie maintenant les colonnes, index et clés étrangères avant de les créer. Cette vérification évite l’erreur `Duplicate column` sur une base où la première migration de modération a déjà été appliquée.

Deux migrations voisines créent aussi les données nécessaires aux annonces, événements et invitations :

- `2026_12_12_093004_create_campus_group_updates_table.php` pour les annonces et événements;
- `2026_12_12_093016_create_campus_group_invitations_table.php` pour les liens d’invitation.

Ces migrations sont additives. Leur méthode `down()` supprime les tables ou la colonne concernée : ne pas l’exécuter après que la production a enregistré des publications de groupe, événements ou invitations, car ces données seraient perdues. En production, préférer une migration corrective en avant.

## Déploiement et vérification du schéma

Exécuter les migrations dans l’environnement ciblé avant d’ouvrir le trafic sur la nouvelle version :

```powershell
php artisan migrate --pretend --no-interaction
php artisan migrate --no-interaction
php artisan migrate:status --no-interaction
```

La sortie de `migrate:status` doit afficher les migrations `092953`, `093004` et `093016` comme `Ran`. Le schéma de `community_posts` doit inclure `campus_group_id`, et les tables `campus_group_updates` et `campus_group_invitations` doivent exister.

Ne pas ajouter la colonne manuellement dans MySQL : le système de migrations Laravel doit rester la source de vérité pour les nouvelles installations et les environnements existants.

## Modèles et responsabilités

### `App\Models\CampusGroup`

Représente un groupe Campus. Il porte les règles de visibilité (`public` ou `private`) et de demande d’adhésion (`open` ou `approval`). Ses relations exposent le créateur, les membres actifs, les demandes en attente, les publications, les annonces/événements et les invitations.

- `canManage(User $user)` autorise le créateur et les utilisateurs ayant accès au tableau de bord formateur.
- `hasActiveMember(User $user)` vérifie l’adhésion effective, pas uniquement la présence d’une ligne pivot.
- `canBeViewedBy(?User $user)` ouvre un groupe public actif, ou un groupe privé à ses membres actifs et responsables.
- `avatarUrl()` et `coverUrl()` renvoient les routes protégées des fichiers du groupe.

### `App\Models\CommunityPost`

Modèle partagé par le fil public et les fils des groupes. `campus_group_id` est modifiable uniquement par le code serveur de la page de groupe. Les relations de mentions, votes, favoris et réactions restent rattachées à la publication.

### `App\Models\CampusGroupUpdate`

Stocke les annonces et événements d’un groupe. `type` distingue `announcement` et `event`. Pour un événement, le modèle conserve les dates, le format, le lieu et la couverture. Les fichiers d’événement sont enregistrés sur le disque privé `local`.

### `App\Models\CampusGroupInvitation`

Stocke le SHA-256 du jeton, son expiration, son plafond d’utilisations et son état de révocation. Le jeton brut n’est pas conservé en base.

### Modèles d’engagement communautaire

- `CommunityPostMention` lie une mention à un membre;
- `CommunityPostBookmark` enregistre un favori privé à chaque utilisateur;
- `CommunityPostPollVote` conserve un vote par membre et publication;
- `CommunityPostReaction` stocke une réaction;
- `CommentReport` conserve les signalements, leur statut et la décision du modérateur.

## Contrôleurs et routes

### Liens d’invitation

`App\Http\Controllers\Community\CampusGroupInvitationController` gère l’aperçu et l’acceptation. L’aperçu est signé et limité à 10 requêtes par minute. L’acceptation utilise une route signée, exige un compte actif, une adresse vérifiée et un profil Campus vérifié, puis verrouille l’invitation dans une transaction avant de compter l’usage.

- `GET /campus/group-invitations/{token}` — aperçu;
- `POST /campus/group-invitations/{token}` — adhésion;
- `CampusGroupInvitation::isUsable()` refuse un lien révoqué, expiré ou arrivé à sa limite.

Un responsable peut créer un lien; un membre actif peut le faire pour un groupe public actif. Chaque lien expire après sept jours et accepte au plus 25 adhésions.

### Fichiers de groupe

`CampusGroupAssetController` est servi par `campus.groups.assets` et limité à 120 requêtes par minute. Il autorise l’accès selon le groupe, résout les couvertures d’événements à travers les enregistrements actifs du groupe, puis sert le fichier avec `nosniff`. Les groupes privés utilisent une réponse `private, no-store`.

Les nouveaux fichiers privés sont stockés sur `local`, jamais exposés par une URL publique directe. Le contrôleur prend également en charge les anciens chemins publics lors de leur migration vers le stockage privé.

### Recherche de membres à mentionner

`SearchMentionableMembersController` sert la route `community.mentions.search`, limitée à 60 requêtes par minute. Dans un groupe, l’appel doit fournir `group_id`; l’accès au groupe est vérifié côté serveur et les suggestions sont restreintes aux membres actifs et au créateur. Les résultats ne constituent donc pas un annuaire des membres d’un groupe privé.

Le composant réutilisable `resources/views/components/community/composer-textarea.blade.php` interroge cette route après le caractère `@`, gère les flèches du clavier, Entrée, Tabulation et Échap, puis émet `member-mentioned`. La page de groupe transmet maintenant son identifiant afin que l’autocomplétion reste limitée au groupe.

L’URL peut déjà contenir `group_id`; le composant construit les paramètres avec `URL.searchParams` afin de conserver ce filtre quand il ajoute le texte recherché. Chaque nouvelle saisie annule la requête précédente et ignore son résultat si elle revient ensuite. Ainsi, une réponse lente pour une ancienne recherche ne remplace pas les suggestions correspondant à la saisie actuelle, et les recherches de groupe ne perdent pas leur portée d’accès.

### Routes principales

| Route | Nom | Accès |
| --- | --- | --- |
| `/communaute` | `community` | Fil communautaire public |
| `/dashboard/campus` | `dashboard.campus` | Utilisateur connecté et vérifié |
| `/dashboard/campus/groups/{group}` | `dashboard.community.groups.show` | Utilisateur connecté; autorisation par groupe |
| `/dashboard/community-management` | `dashboard.community.manage` | Formateur ou administrateur autorisé |
| `/campus/groups/{group}/assets/{asset}` | `campus.groups.assets` | Accès contrôlé par le groupe |
| `/communaute/membres` | `community.mentions.search` | Utilisateur connecté, limité en débit |

## Pages et flux utilisateur

### `/dashboard/campus`

Présente les groupes avec leur couverture et leur avatar lorsque ces images sont disponibles. Le membre peut ouvrir un groupe public, demander l’accès si une approbation est requise, ou accéder aux groupes qu’il a déjà rejoints.

### Page d’un groupe

`resources/views/pages/⚡campus-group.blade.php` affiche les onglets Publications, Annonces, Événements et Membres. Les publications sont créées avec l’identifiant du groupe côté serveur; le navigateur ne choisit pas librement la portée.

L’adhésion publique requiert un profil Campus vérifié. Une demande en attente ne donne pas accès aux publications. Les gestionnaires peuvent publier les annonces et événements, modérer les publications, gérer les demandes et créer des liens d’invitation.

Quand une publication contient `@all`, seuls les membres actifs du groupe reçoivent la notification correspondante. Les mentions individuelles sont également limitées aux membres actifs du groupe.

### `/dashboard/community-management`

`App\Livewire\Dashboard\CommunityManagement` centralise les groupes, leurs membres, les publications et les signalements. Les gestionnaires peuvent modifier visibilité et politique d’adhésion, suspendre les nouvelles adhésions, approuver/refuser les demandes, ajouter/retirer un membre, épingler/verrouiller/masquer une publication et traiter un signalement.

L’onglet **Charte et règles** permet aux formateurs et administrateurs autorisés de modifier les consignes et les contrôles automatiques. L’onglet **Signalements** sépare les alertes automatiques des signalements transmis par les membres. Les deux files permettent de conserver le contenu, de le masquer après examen, ou d’écarter une alerte comme faux positif. Les décisions automatiques ne retirent jamais un contenu sans intervention d’un responsable.

#### Règles de publication et détection

`CommunityModerationRule` stocke une règle, sa portée (`all`, `posts`, `comments`), son état, ses expressions éventuelles et son seuil. Les règles intégrées créées par la migration sont :

1. **Liens multiples non contextualisés** : signale un contenu qui contient au moins trois URL `http` ou `https`.
2. **Protection des coordonnées personnelles** : signale un contenu contenant une adresse e-mail ou une séquence ressemblant à un numéro de téléphone.

Les responsables peuvent ajouter une règle d’expressions interdites en saisissant une expression par ligne (20 maximum), préciser si elle concerne les publications, les commentaires ou les deux, puis activer ou suspendre le contrôle. La détection des expressions ignore la casse et les accents et recherche une expression complète après normalisation.

`CommunityContentModerator` inspecte le titre et le corps des objets `CommunityPost`, ainsi que le texte des `Comment` dont le modèle parent est une publication communautaire. Il est appelé à la création et après une modification du texte. Une correspondance crée une `CommunityModerationAlert` unique par règle et contenu; si une alerte précédemment traitée réapparaît après une modification, elle revient dans la file d’examen.

Les règles intégrées sont heuristiques : le détecteur de coordonnées peut signaler un faux positif, et le seuil de liens compte les URL explicites. Il ne comprend pas le contexte ni le sens d’un message. Les responsables doivent examiner le contenu avant de le conserver ou de le masquer. Les commentaires liés à des exercices ou à d’autres modèles ne sont pas contrôlés par ces règles.

#### Files de revue et notifications

`CommunityModerationAlert` conserve le contenu concerné, la règle, l’auteur, le déclencheur détecté, le statut et la décision du modérateur. Les alertes sont mises à jour sous transaction avec verrouillage de ligne afin que deux responsables ne puissent pas traiter simultanément la même alerte.

`CommunityModerationAlertSubmitted` avertit les utilisateurs actifs, vérifiés et disposant de l’un des rôles `super_admin`, `admin`, `Manager`, `trainer` ou `formateur`, via les canaux `database` et `broadcast`. La notification inclut l’identifiant de l’alerte et ouvre `/dashboard/community-management`. Le worker de file Laravel doit fonctionner pour la livraison différée des notifications; l’alerte est néanmoins enregistrée immédiatement dans la base et visible dans l’onglet de gestion.

Les signalements des membres couvrent maintenant les publications et les commentaires de publications communautaires. `ModerateReportedContent` conserve une décision de modération, masque le contenu ou écarte le signalement. Les signalements liés à un commentaire sont conservés lorsque celui-ci est supprimé de façon réversible; ils ne sont supprimés que si le commentaire est définitivement effacé.

#### Affichage de la charte

Les règles actives et leurs descriptions sont montrées dans les formulaires de publication de `/communaute` et des groupes Campus. La charte n’est pas affichée depuis les règles suspendues. Les membres sont informés que le contrôle peut créer une alerte de revue et qu’une alerte ne masque pas automatiquement le contenu.

#### Installation et exploitation

La migration `2026_12_12_214650_create_community_moderation_tables.php` crée les tables `community_moderation_rules` et `community_moderation_alerts` et insère les deux règles intégrées. L’appliquer après déploiement :

```powershell
php artisan migrate --force --no-interaction
php artisan migrate:status --no-interaction
```

Les contrôles sont disponibles dans **Tableau de bord → Gestion de la communauté → Charte et règles**. Il faut un compte actif, une adresse e-mail vérifiée et l’accès au tableau de bord formateur. Pour suspendre temporairement une règle, utilisez le bouton **Suspendre**; les consignes correspondantes ne seront alors plus affichées dans les formulaires.

#### Classes et fichiers de modération

| Fichier | Rôle |
| --- | --- |
| `app/Models/CommunityModerationRule.php` | Modèle, types de contrôles, portées et options de la charte |
| `app/Models/CommunityModerationAlert.php` | Alerte, contenu polymorphe, auteur et décision de modération |
| `app/Services/CommunityContentModerator.php` | Moteur déterministe d’analyse et création des alertes |
| `app/Notifications/CommunityModerationAlertSubmitted.php` | Notifications destinées aux responsables |
| `database/migrations/2026_12_12_214650_create_community_moderation_tables.php` | Tables et règles initiales |
| `app/Livewire/Dashboard/CommunityManagement.php` | Autorisation, édition des règles et revue transactionnelle |
| `resources/views/livewire/dashboard/community-management.blade.php` | Onglets de configuration et files de revue |
| `resources/views/pages/⚡community.blade.php` | Charte dans le formulaire de publication publique |
| `resources/views/pages/⚡campus-group.blade.php` | Charte dans le formulaire de publication d’un groupe |
| `app/Models/CommunityPost.php` et `app/Models/Comment.php` | Déclenchement de l’analyse à la création ou modification du contenu |

## Notifications et temps réel

`CampusUpdateNotification` utilise les canaux `database` et `broadcast`. Une publication, annonce ou événement de groupe avertit les autres membres actifs; les auteurs ne reçoivent pas leur propre notification. `CommunityMemberMentioned` gère les mentions individuelles.

Pour une nouvelle publication dans le fil public, `CommunityPostPublished` avertit les comptes actifs et vérifiés, sauf l’auteur et les personnes déjà notifiées par une mention directe. Les publications avec `@all` gardent le parcours de notification dédié et ne déclenchent pas en plus la notification générique. Les résultats sont parcourus par lots de 500 utilisateurs. La notification est mise en file et utilise les canaux `database` et `broadcast`.

`resources/js/echo.js` écoute le canal privé `App.Models.User.{id}` et relaie la notification à l’interface. Le composant `live-notification-alert` affiche la dernière notification non lue dès l’ouverture de l’espace apprenant/formateur, y compris lorsque l’utilisateur était hors ligne au moment de sa création. La fermeture réduit le toast en bouton flottant et conserve uniquement son identifiant dans `sessionStorage`, sans mémoriser le message. Le survol ou le focus clavier rouvre le toast. La consultation du détail marque la notification comme lue et l’événement `portfolio-notification-visited` retire le bouton flottant.

Une livraison instantanée dans plusieurs sessions nécessite un transport de diffusion actif (par exemple Reverb) et un worker de file d’attente. Sans Echo/Reverb, l’enregistrement en base reste disponible et le dernier élément non lu réapparaît à la prochaine ouverture du tableau de bord.

Les notifications liées à une publication de groupe renvoient à la page de ce groupe, pas au fil global qui masque volontairement les publications de groupe.

## Messagerie privée entre membres d’un groupe

Chaque groupe dispose d’un onglet **Messages** réservé à ses membres actifs. Depuis cet onglet, un membre retrouve ses conversations; depuis la liste des membres, il peut ouvrir un fil individuel. La route `dashboard.community.groups.messages.show` pointe vers `App\Livewire\Community\CampusGroupConversation` et reçoit l’identifiant du groupe et celui du membre destinataire. Les deux comptes doivent être actifs, vérifiés et membres actifs du même groupe. Une personne ne peut pas ouvrir une conversation avec elle-même.

### Données et unicité des conversations

La table `campus_group_conversations` stocke le groupe, les deux participants triés par identifiant et la date du dernier message. Son index unique sur `(campus_group_id, participant_one_id, participant_two_id)` empêche la création concurrente de fils en double. La création verrouille aussi la ligne du groupe, puis revérifie les deux adhésions avant de créer le fil.

La table `campus_group_messages` contient le texte, l’expéditeur, l’horodatage de lecture et la conversation. Le corps est limité à 5 000 caractères et rendu comme texte échappé par Blade. L’interface charge les 100 messages les plus récents, les ordonne chronologiquement et affiche les confirmations « Envoyé » et « Lu ». À chaque actualisation, seuls les messages entrants du fil courant sont marqués comme lus.

### Confidentialité et autorisations

Les propriétés Livewire du groupe, du destinataire et de la conversation sont verrouillées. Le composant revérifie l’appartenance à chaque rendu, à chaque actualisation et à chaque envoi. L’envoi verrouille la conversation dans une transaction, recharge son modèle puis revérifie l’autorisation juste avant l’insertion. La liste ne présente que les fils dont les deux participants sont encore membres actifs, ont un compte actif et ont vérifié leur adresse e-mail. Une exclusion du groupe ou un changement d’état du compte coupe donc l’accès au fil et aux prochains envois.

Les canaux Echo sont privés : `campus-group-conversations.{conversationId}`. `routes/channels.php` autorise uniquement les deux participants si les deux sont toujours des membres actifs du groupe. L’événement `CampusGroupPrivateMessageSent` n’inclut aucun texte de message; il diffuse seulement les identifiants de conversation et de message après validation de la transaction (`ShouldDispatchAfterCommit`).

### Temps réel et solution de repli

Quand Laravel Reverb et le worker de file d’attente sont actifs, Echo met à jour le fil dès la réception de l’événement privé. Le composant utilise aussi `wire:poll.visible.10s` comme repli : le fil reste synchronisé si le transport Echo n’est pas disponible, tant que la conversation est visible. Le polling est suspendu par Livewire lorsque le composant sort de la zone visible.

### Installation et diagnostic

Appliquer les migrations dans l’environnement qui sert l’application. Les tables sont créées par `2026_12_12_223851_create_campus_group_conversations_table.php` et `2026_12_12_223919_create_campus_group_messages_table.php`; les migrations suivantes ajoutent les métadonnées des médias, l’expiration, la vue unique, les réponses et les réactions. Il faut appliquer les migrations dans l’ordre chronologique et ne pas exécuter uniquement une migration d’ajout avant ses migrations de création :

```powershell
php artisan migrate --no-interaction
php artisan migrate:status --no-interaction
```

Vérifier ensuite que `campus_group_conversations` et `campus_group_messages` existent. Pour les notifications instantanées, vérifier les paramètres Reverb/Echo et démarrer le serveur Reverb ainsi qu’un worker de file d’attente. Le polling de dix secondes sert de repli, mais ne remplace pas un transport Echo actif lorsqu’une livraison immédiate est attendue.

Fichiers principaux :

| Fichier | Rôle |
| --- | --- |
| `app/Models/CampusGroupConversation.php` | Participants, dernier message, fil et autorisation de lecture |
| `app/Models/CampusGroupMessage.php` | Message, expéditeur et état de lecture |
| `app/Livewire/Community/CampusGroupConversation.php` | Accès, création du fil, envoi, lecture et actualisation |
| `app/Events/CampusGroupPrivateMessageSent.php` | Événement minimal diffusé sur le canal privé |
| `routes/channels.php` | Autorisation Echo au niveau de la conversation |
| `resources/views/livewire/community/campus-group-conversation.blade.php` | Fil responsive et formulaire de message |
| `resources/views/pages/⚡campus-group.blade.php` | Onglet Messages et accès depuis la liste des membres |

La vue du composant est rangée dans `resources/views/livewire/community/campus-group-conversation.blade.php` et le composant appelle `view('livewire.community.campus-group-conversation')`. Laravel résout chaque point du nom de vue en sous-dossier sous `resources/views`; le nom et le chemin doivent rester synchronisés lors d’un déplacement ou d’un renommage.

Si Laravel signale que cette vue est introuvable, vérifier que le serveur utilise bien la racine du dépôt et que le fichier ci-dessus est présent, puis vider les vues compilées avec `php artisan view:clear --no-interaction`. Redémarrer un serveur de développement qui aurait gardé l’ancienne version du dépôt en mémoire. Ne pas créer un second template sous un autre chemin : il faut conserver le nom de vue et le chemin source synchronisés.

## Cloisonnement du fil communautaire

La méthode `publicCommunityPosts()` de la page communautaire applique `whereNull('campus_group_id')`. Le fil, les compteurs, les catégories, les favoris et les agrégations du fil global s’appuient sur cette portée. Les publications privées ne sont donc pas exposées par une requête de statistiques ou une liste globale.

Les commentaires d’une publication de groupe contrôlent aussi l’appartenance au groupe avant d’autoriser la lecture et l’écriture.

### Réparer une colonne de portée absente

Le fil public appelle `publicCommunityPosts()` et applique `whereNull('campus_group_id')` pour ne jamais mélanger les publications des groupes avec la communauté générale. Si cette colonne manque, l’agrégation des catégories échoue avec une erreur SQL `Unknown column 'campus_group_id'`.

La migration `2026_12_12_203854_repair_community_posts_group_scope_if_missing` répare le cas où l’ancienne migration de portée est inscrite comme exécutée mais où la colonne est absente de la base. Elle ajoute une clé UUID nullable, sa clé étrangère vers `campus_groups` et l’index utilisé par le fil. Si la colonne existe déjà, elle ne modifie pas la table. Son rollback est volontairement non destructif afin de préserver les publications déjà rattachées à des groupes.

Après déploiement, exécuter la migration dans le même environnement et avec la même configuration de base que le serveur web :

```powershell
php artisan migrate --force --no-interaction
php artisan migrate:status --no-interaction
```

Vérifier ensuite que `campus_group_id` apparaît dans `community_posts`. Conserver le filtre `whereNull` : le retirer ferait apparaître les publications de groupes dans le fil général et contournerait le cloisonnement attendu.

## Recherche du tableau de bord

`App\Livewire\Dashboard\LearningSearch` compose des résultats de navigation, formations, modules, événements et notifications selon les droits de l’utilisateur et le contexte de recherche.

Le défaut `Array to string conversion` venait de la concaténation directe de `title`, `detail`, `keywords` et `group`. Certains mots-clés sont des tableaux. `normalizeForSearch(mixed $value)` traite maintenant récursivement les tableaux, normalise les valeurs scalaires ou `Stringable`, et ignore les valeurs non convertibles. Le composant construit l’index textuel à partir d’un tableau de champs au lieu de concaténer les valeurs directement.

## Classes et fichiers à consulter

| Fichier | Rôle |
| --- | --- |
| `app/Models/CampusGroup.php` | Visibilité, adhésion et relations du groupe |
| `app/Models/CommunityPost.php` | Publication globale ou rattachée à un groupe |
| `app/Notifications/CommunityPostPublished.php` | Notification en base et en temps réel pour les nouvelles publications publiques |
| `app/Models/CampusGroupUpdate.php` | Annonces et événements de groupe |
| `app/Models/CampusGroupInvitation.php` | Validité et limites d’un lien d’invitation |
| `app/Http/Controllers/Community/CampusGroupInvitationController.php` | Aperçu et acceptation sécurisés |
| `app/Http/Controllers/Community/CampusGroupAssetController.php` | Autorisation et diffusion des images |
| `app/Http/Controllers/Community/SearchMentionableMembersController.php` | Suggestions de membres filtrées |
| `app/Services/CommunityMentionResolver.php` | Résolution et rendu sûr des mentions |
| `app/Livewire/Dashboard/CommunityManagement.php` | Gestion centrale des groupes et signalements |
| `resources/views/pages/⚡campus-group.blade.php` | Page interactive d’un groupe |
| `resources/views/layouts/app/sidebar.blade.php` | Chargement de la dernière notification non lue dans le dashboard |
| `resources/views/components/community/composer-textarea.blade.php` | Saisie, autocomplétion et clavier des mentions |
| `resources/views/components/live-notification-alert.blade.php` | Toast et bouton de notification persistant |
| `resources/js/app.js` | Réduction, réouverture et nettoyage de l’alerte côté navigateur |
| `resources/views/pages/⚡notification-show.blade.php` | Marquage comme lu et signal de consultation à l’alerte |
| `resources/js/echo.js` | Écoute des notifications diffusées sur le canal privé du membre |
| `app/Livewire/Dashboard/LearningSearch.php` | Recherche unifiée du tableau de bord |

## Références produit et conception

Le découpage espaces/discussions/événements suit des conventions de communautés professionnelles documentées par [Circle pour les discussions et répertoires de membres](https://circle.so/platform) et [Circle pour les pages d’événements et rappels](https://circle.so/events). Ces références servent de repères UX; elles ne signifient pas que GauDev possède toutes les fonctions de ces services.

## Messagerie privée : saisie en direct, émojis et images

La conversation privée entre deux membres actifs du même groupe prend en charge l’indicateur de saisie en direct, l’insertion d’émojis et les images jointes. L’envoi accepte un message texte, une image seule ou les deux ensemble. Le texte reste limité à 5 000 caractères et une image peut peser jusqu’à 5 Mo. Les formats acceptés sont JPEG, PNG, WebP et GIF.

### Parcours d’envoi d’une image

1. Le sélecteur de fichier Livewire envoie l’image temporaire et l’interface affiche un aperçu local.
2. `CampusGroupConversation::sendMessage()` valide le type MIME, l’extension autorisée et la taille, puis enregistre le fichier dans le disque privé `local`, sous `campus/group-messages/{conversation}`.
3. Le message garde le chemin privé, le type MIME et la taille dans `campus_group_messages`. Si l’enregistrement en base échoue, le fichier déjà stocké est supprimé afin d’éviter un fichier orphelin.
4. La route nommée `dashboard.community.groups.messages.media` sert l’image après avoir revérifié l’identité vérifiée et active, l’accès des deux participants au groupe, le préfixe du chemin et le type MIME. Elle ajoute `private, no-store`, `nosniff` et `X-Frame-Options: DENY`.

Le navigateur ne reçoit ni URL publique de stockage ni nom de fichier fourni par l’utilisateur comme chemin de stockage. L’URL est une route authentifiée vers l’identifiant du message. Un membre qui quitte le groupe ou dont l’accès est suspendu ne peut plus charger l’image, même s’il conserve l’URL.

### Indicateur de saisie

`campusPrivateConversation` dans `resources/js/app.js` rejoint le canal Echo privé `campus-group-conversations.{id}`. Il envoie les événements temporaires `typing` et `typing-stopped` par `whisper`, sans créer de ligne de message ni de notification persistante. La présence de frappe expire côté navigateur après 1,8 seconde si aucun autre signal n’arrive. Echo/Reverb doit être configuré pour afficher cet état en temps réel. Sans Echo, l’envoi et l’actualisation du fil continuent à fonctionner avec le polling Livewire visible de dix secondes.

Le canal n’accepte que les deux participants dont les comptes sont actifs et vérifiés et qui disposent toujours d’une adhésion active au même groupe. Les événements whisper ne contiennent que l’identifiant du participant, et ils sont supprimés à la sortie de la page.

### Émojis et interface

La vue réutilise `x-community.emoji-picker`, déjà employé par l’éditeur de publication. L’émoji choisi est inséré à la position du curseur dans le champ du message, puis l’événement `input` met à jour le modèle Livewire. L’aperçu d’image, l’erreur de validation et l’état de chargement restent visibles dans la barre de rédaction responsive.

### Fichiers de cette tranche

| Fichier | Responsabilité |
| --- | --- |
| `database/migrations/2026_12_13_175603_add_media_metadata_to_campus_group_messages_table.php` | Stocke les métadonnées d’image sans exposer de URL publique |
| `app/Models/CampusGroupMessage.php` | Autorise et caste les nouvelles métadonnées |
| `app/Livewire/Community/CampusGroupConversation.php` | Valide le texte et les images, écrit le message, publie l’événement privé et nettoie le stockage en cas d’échec |
| `app/Http/Controllers/Community/CampusGroupMessageMediaController.php` | Contrôle l’accès au fil et sert une image depuis le disque privé |
| `routes/web.php` | Déclare la route média protégée et limitée en débit |
| `resources/views/livewire/community/campus-group-conversation.blade.php` | Affiche l’état de saisie, l’aperçu et les images, et relie le sélecteur d’émojis |
| `resources/js/app.js` | Envoie/reçoit les whispers Echo et gère insertion d’émoji et nettoyage de présence |

Après installation, appliquer la migration ciblée dans l’environnement de l’application :

```powershell
php artisan migrate --path=database/migrations/2026_12_13_175603_add_media_metadata_to_campus_group_messages_table.php --no-interaction
php artisan migrate:status --no-interaction
```

Pour la saisie en temps réel, lancer le serveur Reverb et le processus de diffusion déjà configurés par l’application. Le message, les images et l’actualisation Livewire restent utilisables si le transport Echo est indisponible.

## Confidentialité avancée des messages privés

Une conversation peut définir une durée de conservation pour les **nouveaux** messages : désactivée, une heure, 24 heures, sept jours ou 30 jours. Le réglage est commun aux deux participants; chaque participant peut le modifier. Les messages déjà envoyés ne changent pas de durée lorsqu’on modifie ce réglage.

Chaque message reçoit alors `expires_at`. La liste masque les messages échus immédiatement, même avant le passage du planificateur. La commande `campus:purge-expired-private-messages`, planifiée chaque minute avec `withoutOverlapping`, supprime ensuite la ligne et le fichier privé éventuel. Cette étape supprime réellement les données stockées au lieu de simplement les cacher dans l’interface.

### Images à vue unique

L’expéditeur peut marquer une image jointe comme « vue unique ». Seul l’autre participant peut l’ouvrir. Le bouton appelle la route POST `dashboard.community.groups.messages.view-once`; elle verrouille la ligne, vérifie à nouveau le fil et les adhésions, puis attribue le premier accès au participant demandeur. Les ouvertures concurrentes sont sérialisées par le verrou SQL : une seule peut réussir. Les réponses sont privées et sans cache.

La route de téléchargement classique refuse toutes les images à vue unique. Après la première consultation, un nouvel essai répond `410 Gone`. Le fichier reste inaccessible et est supprimé par la commande de nettoyage cinq minutes après la consultation, afin que l’interruption d’un processus ne laisse pas le contenu accessible. L’aperçu affiché dans le navigateur est un blob temporaire; l’URL locale est révoquée quand la fenêtre d’image se ferme ou que le composant est détruit.

Cette fonction contrôle le nombre de récupérations via l’application; elle ne peut pas empêcher une capture d’écran, une photographie externe ou une copie faite par le système d’exploitation du destinataire.

### Suppression pour tous

Un expéditeur peut retirer son message dans les deux vues. L’action vérifie le participant, prend un verrou, efface le texte et les métadonnées du média, marque `deleted_for_everyone_at`, puis supprime le fichier privé. Un événement Echo de modification actualise immédiatement la conversation de l’autre membre. Le fil conserve seulement un tombstone indiquant que le message a été supprimé; son contenu n’est plus récupérable depuis l’application.

### Exécution et fichiers concernés

Appliquer la migration de cette tranche dans l’environnement visé :

```powershell
php artisan migrate --path=database/migrations/2026_12_13_180800_add_ephemeral_controls_to_campus_group_conversations_and_messages.php --no-interaction
php artisan migrate:status --no-interaction
```

La tâche planifiée nécessite le scheduler Laravel actif. Confirmer son inscription avec `php artisan schedule:list --no-interaction`. Les changements de lecture unique et de suppression utilisent aussi le canal Echo privé; le polling Livewire visible constitue le repli pour les mises à jour du fil.

| Fichier | Responsabilité |
| --- | --- |
| `database/migrations/2026_12_13_180800_add_ephemeral_controls_to_campus_group_conversations_and_messages.php` | Configure la durée de conservation, le statut vue unique et les dates d’expiration/suppression |
| `app/Models/CampusGroupConversation.php` | Expose le réglage partagé de durée de vie |
| `app/Models/CampusGroupMessage.php` | Expose l’expiration, l’état de lecture unique et le tombstone de suppression |
| `app/Livewire/Community/CampusGroupConversation.php` | Valide le réglage, inscrit l’expiration, contrôle la suppression et recharge le fil |
| `app/Http/Controllers/Community/CampusGroupMessageMediaController.php` | Verrouille le premier accès à une image unique et refuse les téléchargements répétitifs |
| `app/Events/CampusGroupPrivateMessageChanged.php` | Diffuse les changements sur le canal privé de la conversation |
| `app/Console/Commands/Community/PurgeExpiredCampusGroupMessages.php` | Purge les messages arrivés à expiration et les fichiers déjà consultés |
| `routes/console.php` | Planifie le nettoyage chaque minute |
| `routes/web.php` | Protège la route POST de lecture unique |
| `resources/js/app.js` | Gère l’ouverture temporaire de l’image et révoque son URL locale |
| `resources/views/livewire/community/campus-group-conversation.blade.php` | Contrôle la durée, l’option vue unique, la suppression et le visionneur temporaire |

## Réponses, réactions et modification des messages

Les messages privés prennent maintenant en charge les réponses citées, les réactions rapides et la modification de texte. Une réponse conserve un lien vers le message d’origine; le fil affiche son auteur et un extrait. Le lien est limité à la même conversation et une réponse vers un message supprimé ou expiré est rejetée. Si le message source est ensuite supprimé, sa clé étrangère devient nulle et les anciennes réponses restent lisibles sans conserver de relation invalide.

Un membre peut avoir au plus une réaction par message. Cliquer sur sa réaction actuelle la retire; sélectionner une autre remplace la réaction. Les emojis sont limités à une liste approuvée côté serveur, et les agrégats de réactions sont chargés ensemble pour éviter une requête par message. Quand un message est supprimé pour tous, ses réactions sont également effacées. Quand le message expire puis est purgé, les réactions sont supprimées par la contrainte `cascadeOnDelete`.

L’auteur peut modifier le texte d’un message pendant les 15 minutes qui suivent son envoi. La durée est contrôlée à nouveau sous verrou SQL au moment de l’enregistrement. Les messages supprimés et les textes vides ne peuvent pas être modifiés. L’état modifié est visible dans le fil et un événement Echo met à jour les deux côtés de la conversation.

### Installation

Appliquer la migration qui ajoute la relation de réponse, la date de modification et la table des réactions :

```powershell
php artisan migrate --path=database/migrations/2026_12_13_182148_add_reply_and_reaction_support_to_campus_group_messages.php --no-interaction
php artisan migrate:status --no-interaction
```

### Fichiers concernés

| Fichier | Responsabilité |
| --- | --- |
| `database/migrations/2026_12_13_182148_add_reply_and_reaction_support_to_campus_group_messages.php` | Crée le lien de réponse, l’horodatage d’édition et l’index unique des réactions |
| `app/Models/CampusGroupMessage.php` | Déclare les champs d’édition et la relation vers le message cité |
| `app/Livewire/Community/CampusGroupConversation.php` | Vérifie les droits, l’appartenance au fil, la fenêtre de 15 minutes et la liste d’emojis autorisés |
| `resources/views/livewire/community/campus-group-conversation.blade.php` | Affiche les citations, les compteurs, les réactions et les états de réponse/édition |
| `app/Events/CampusGroupPrivateMessageChanged.php` | Actualise le contenu et les réactions via le canal Echo privé existant |
