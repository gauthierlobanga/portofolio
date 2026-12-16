# Protection anti-hameçonnage des liens externes

Cette page décrit l’intégration de Google Web Risk Lookup dans GauDev. Le contrôle porte sur les URL explicitement écrites en `http://` ou `https://` dans les contenus envoyés par les utilisateurs.

## Activation du service

1. Dans Google Cloud, sélectionnez le projet qui hébergera l’intégration.
2. Activez **Web Risk API** et la facturation du projet.
3. Créez une clé API et limitez-la à Web Risk API. Si le serveur possède une adresse IP de sortie fixe, ajoutez aussi cette restriction.
4. Connectez-vous à GauDev avec un compte `super_admin`, puis ouvrez **Administration → Secrets et intégrations → Protection anti-hameçonnage**.
5. Saisissez la clé dans **Clé API Google Web Risk**, activez **Activer la vérification des liens externes**, puis enregistrez. La clé est stockée dans `IntegrationSecrets`, dont le champ `credentials` est chiffré; sa valeur enregistrée n’est jamais réaffichée dans le formulaire.

La protection est désactivée par défaut. Tant que l’interrupteur est désactivé, les contenus suivent le processus normal : les URL ne sont ni vérifiées ni envoyées à Google, même si une clé est enregistrée. Une fois activée, elle s’applique automatiquement aux formulaires listés ci-dessous. Si elle est activée sans clé valide ou si Web Risk ne répond pas, une publication contenant un lien est refusée.

Le service peut aussi lire `GOOGLE_WEB_RISK_API_KEY` depuis l’environnement. Le coffre d’intégrations est prioritaire pour la clé; l’activation reste contrôlée par l’interrupteur de Filament. Ne placez jamais la clé dans une vue, un script client, un dépôt Git ou un paramètre d’URL public.

## Fonctionnement à la publication

`App\Services\WebRiskUrlReputation` extrait les URL des champs envoyés, retire la ponctuation finale habituelle, élimine les doublons, puis interroge `https://webrisk.googleapis.com/v1/uris:search`. La requête ne transmet à Google que l’URL à vérifier et la clé API; le texte complet, le nom de l’auteur et les données du compte ne sont pas envoyés.

Le contrôle demande les catégories `MALWARE`, `SOCIAL_ENGINEERING`, `SOCIAL_ENGINEERING_EXTENDED_COVERAGE` et `UNWANTED_SOFTWARE`. Il est appelé avant l’enregistrement dans les parcours suivants :

- publications et liens de ressource de la communauté;
- réponses et sous-réponses des discussions, commentaires et réponses aux commentaires;
- publications, annonces, événements, nom et description des groupes Campus;
- messages privés des groupes Campus, y compris les modifications de messages;
- questions et réponses dans l’espace Questions-réponses.
- liens GitHub, LinkedIn, X et site web du profil apprenant ou formateur;
- liens et notes des remises de projets de module;
- liens et descriptions des copies de concours;
- URL et notes de rendez-vous Campus, ainsi que les URL et descriptions des événements formateur.

Une soumission peut contenir au maximum cinq URL distinctes à vérifier. Les URL vérifiées sont mises en cache pendant 60 minutes afin de réduire les appels et le coût du service. Seuls les contrôles sans verdict en cache consomment les limites configurées : 30 requêtes par utilisateur et par minute, et 300 requêtes par minute pour l’application. Ces limites sont réglables dans `config/services.php` (`services.web_risk.user_requests_per_minute` et `services.web_risk.requests_per_minute`).

## Décisions et erreurs

| Résultat du contrôle | Résultat pour l’utilisateur |
| --- | --- |
| Web Risk ne retourne aucune menace | Le contenu peut être enregistré. |
| Web Risk retourne une menace | Le champ concerné reçoit une erreur; le contenu n’est pas enregistré. |
| Clé absente | La publication contenant un lien est refusée avec un message de configuration manquante. |
| Délai dépassé, erreur réseau, réponse API invalide ou statut HTTP en erreur | La publication contenant un lien est refusée temporairement. Le contenu sans URL reste publiable. |
| Plus de cinq URL distinctes | La publication est refusée et demande de réduire le nombre de liens. |

Quand la protection est activée, le mode fermé en cas d’indisponibilité évite de présenter un lien comme vérifié alors que le fournisseur n’a pas répondu. Il rend donc nécessaire une clé valide et un accès à Web Risk pour publier des liens externes.

## Exploitation et vérification

Les contrôles automatisés utilisent `Http::fake()` et ne contactent pas Google. Pour les lancer :

```powershell
php artisan test --compact tests/Feature/WebRiskUrlReputationTest.php tests/Feature/CommunityPlatformTest.php tests/Feature/IntegrationSecretsTest.php
```

La configuration runtime est appliquée par `RuntimeIntegrationSettings`. Après une modification de la clé dans Filament, la valeur est disponible dans le processus courant. Si la clé est configurée dans l’environnement et que la configuration Laravel est mise en cache, reconstruisez le cache de configuration lors du déploiement.

Les réponses sûres et dangereuses sont mises en cache pendant une heure. Une erreur du fournisseur n’est pas considérée comme un verdict sûr et n’est pas conservée comme telle. Les quotas Google Cloud et les coûts associés doivent être surveillés dans Google Cloud Console.

## Limites importantes

- Web Risk classe les URL connues comme dangereuses; ce service ne garantit pas qu’un site inconnu ou nouvellement créé est légitime.
- Le contrôle porte sur les nouvelles soumissions des formulaires listés ci-dessus. Les liens déjà enregistrés ne sont pas rescannés automatiquement à l’affichage.
- Les URL ajoutées par les formulaires Filament de gestion éditoriale et d’autres points d’écriture non listés ici ne sont pas contrôlées par ce service.
- Cette vérification ne remplace pas l’échappement HTML, la validation des entrées, les autorisations, les requêtes Eloquent paramétrées, les protections CSRF ou les en-têtes de sécurité.
- La vérification transmet chaque URL au service Google Web Risk. Évitez d’insérer dans un lien des jetons, des identifiants ou des paramètres privés.

## Fichiers principaux

| Fichier | Rôle |
| --- | --- |
| `app/Services/WebRiskUrlReputation.php` | Extraction, normalisation, cache, appel Web Risk et refus en cas d’incertitude |
| `config/services.php` | Clé d’environnement, clé runtime et endpoint Web Risk |
| `app/Settings/IntegrationSecrets.php` | Stockage chiffré des identifiants d’intégration |
| `app/Support/RuntimeIntegrationSettings.php` | Application de la clé du coffre dans la configuration runtime |
| `app/Filament/Pages/ManageIntegrationSecrets.php` | Formulaire d’administration pour enregistrer ou remplacer la clé |
| `tests/Feature/WebRiskUrlReputationTest.php` | Menaces, verdict sûr, cache, absence de clé, erreur fournisseur et limite de liens |

## Filtre des formations du suivi apprenant

Sur `/trainer/learners`, le filtre de formation utilise un menu radio FluxUI plutôt qu’une liste native du navigateur. Les libellés longs restent lisibles, le menu possède une hauteur défilable et sa largeur est limitée à celle de l’écran. La grille des filtres passe sur plusieurs lignes aux tailles tablette et mobile; la valeur continue d’être synchronisée avec le paramètre `formation` de l’URL.
