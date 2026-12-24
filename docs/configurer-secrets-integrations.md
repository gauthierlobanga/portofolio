# Configurer les secrets et intégrations

Ce guide indique où créer les identifiants et où les enregistrer dans GauDev. Les clés entrées dans l’administration sont conservées dans le champ chiffré `IntegrationSecrets.credentials`. L’interface ne recharge jamais le contenu d’un secret existant : elle indique seulement qu’une valeur est déjà enregistrée.

## Accéder au coffre d’intégrations

1. Ouvrir `/admin/integration-secrets` avec un compte ayant le rôle `super_admin`.
2. Ouvrir la section correspondant au service.
3. Renseigner les champs indiqués dans ce guide, puis cliquer sur **Enregistrer**.
4. Pour remplacer un secret, saisir la nouvelle valeur et enregistrer. Pour le supprimer, cocher **Supprimer le secret enregistré** à côté du champ, puis enregistrer.

Les secrets inscrits dans le coffre chiffré priment sur les valeurs correspondantes de l’environnement. Les réglages sont appliqués à l’exécution. Après rotation d’une clé ou d’un mot de passe, redémarrer les processus longue durée qui gardent leur configuration en mémoire, par exemple les workers de queue, Octane et Reverb.

## Envoyer les e-mails

La section **Configuration des services** contient les réglages généraux :

| Champ Filament | Valeur à renseigner |
| --- | --- |
| **Transport e-mail (MAIL_MAILER)** | `smtp`, `postmark`, `resend` ou `ses` selon le fournisseur. `log` et `array` servent au journal et aux tests; ils ne livrent pas de courrier. |
| **Adresse d’expédition (MAIL_FROM_ADDRESS)** | Adresse autorisée par le fournisseur et visible par les destinataires. |
| **Nom d’expédition (MAIL_FROM_NAME)** | Nom public de l’application ou de l’organisation. |
| **Hôte SMTP (MAIL_HOST)** | Serveur donné par le fournisseur. |
| **Port SMTP (MAIL_PORT)** | En général `587` avec `smtp`/STARTTLS ou `465` avec `smtps`/SSL-TLS. Suivre les paramètres indiqués par le fournisseur. |
| **Sécurité SMTP (MAIL_SCHEME)** | `smtp` pour STARTTLS ou `smtps` pour SSL/TLS. |

Dans **E-mail, AWS & Diffusion**, renseigner les identifiants correspondant au transport choisi :

| Transport | Champs secrets à remplir |
| --- | --- |
| SMTP | **Identifiant SMTP** (`mail.smtp_username`) et **Mot de passe SMTP** (`mail.smtp_password`). **URL SMTP** (`mail.smtp_url`) peut remplacer les champs hôte, port et identifiants; elle contient des identifiants et doit rester secrète. |
| Postmark | **Clé API Postmark** (`mail.postmark_api_key`), généralement le Server API Token du serveur Postmark. |
| Resend | **Clé API Resend** (`mail.resend_api_key`). |
| Amazon SES | Sélectionner `ses`, renseigner **AWS Access Key ID** et **AWS Secret Access Key**. Définir aussi la région AWS dans l’environnement (`AWS_DEFAULT_REGION`) et autoriser l’expéditeur dans SES. |

Pour Gmail/Google Workspace par SMTP, l’hôte habituel est `smtp.gmail.com`, avec le port et le mécanisme de sécurité compatibles avec le compte. Un mot de passe d’application Google exige la validation en deux étapes et Google le recommande seulement lorsqu’une connexion OAuth n’est pas disponible. Pour une plateforme, privilégier un fournisseur transactionnel avec un domaine d’envoi vérifié plutôt qu’un compte personnel.

Après l’enregistrement, utiliser l’action **Envoyer un test** dans une campagne de newsletter de test pour confirmer la livraison. Vérifier aussi les dossiers indésirables, les journaux de l’application, les limites du fournisseur ainsi que la configuration SPF/DKIM/DMARC du domaine d’envoi.

## Configurer un fournisseur d’IA

Dans **Configuration des services**, choisir **Fournisseur IA par défaut**. Dans **Fournisseurs IA**, coller la clé dans le champ du fournisseur sélectionné. Une clé d’abonnement à l’interface web d’un assistant n’est pas nécessairement une clé d’API; créer une clé de développeur depuis le portail API du fournisseur.

| Fournisseur | Champ Filament | Où créer l’identifiant |
| --- | --- | --- |
| OpenAI | **Clé API OpenAI** (`ai.providers.openai.key`) | [Portail des clés API OpenAI](https://platform.openai.com/api-keys). L’usage API et la facturation sont distincts d’un abonnement ChatGPT. |
| Anthropic / Claude | **Clé API Anthropic** (`ai.providers.anthropic.key`) | [Claude Console — créer une clé API](https://platform.claude.com/docs/en/get-api-key). Choisir une clé destinée à appeler l’API Claude. |
| Google Gemini | **Clé API Gemini** (`ai.providers.gemini.key`) | [Google AI Studio / Gemini API](https://aistudio.google.com/app/apikey). Vérifier le projet Google, le quota et la facturation applicables. |
| Azure OpenAI | **Clé API Azure OpenAI** (`ai.providers.azure.key`) | Créer ou ouvrir une ressource Azure OpenAI. Son endpoint, sa version d’API et ses déploiements sont configurés dans l’environnement, pas dans ce champ secret. |
| Amazon Bedrock | **Jeton Bedrock** (`ai.providers.bedrock.key`), **AWS Access Key ID** (`ai.providers.bedrock.access_key_id`), **AWS Secret Access Key** (`ai.providers.bedrock.secret_access_key`) et, si temporaire, **AWS Session Token** (`ai.providers.bedrock.session_token`) | Créer des identifiants IAM avec les droits minimaux nécessaires et configurer la région Bedrock dans l’environnement. |
| Mistral | **Clé API Mistral** (`ai.providers.mistral.key`) | Créer une clé dans le tableau de bord API Mistral. |
| DeepSeek | **Clé API DeepSeek** (`ai.providers.deepseek.key`) | Créer une clé dans la plateforme API DeepSeek. |
| Groq | **Clé API Groq** (`ai.providers.groq.key`) | Créer une clé dans la console Groq. |
| Cohere | **Clé API Cohere** (`ai.providers.cohere.key`) | Créer une clé dans le tableau de bord API Cohere. |
| ElevenLabs | **Clé API ElevenLabs** (`ai.providers.eleven.key`) | Créer une clé API depuis le profil développeur ElevenLabs. |
| Jina | **Clé API Jina** (`ai.providers.jina.key`) | Créer une clé dans la console Jina. |
| OpenRouter | **Clé API OpenRouter** (`ai.providers.openrouter.key`) | Créer une clé dans le tableau de bord OpenRouter. |
| VoyageAI | **Clé API VoyageAI** (`ai.providers.voyageai.key`) | Créer une clé API dans le tableau de bord VoyageAI. |
| xAI | **Clé API xAI** (`ai.providers.xai.key`) | Créer une clé dans la console développeur xAI. |
| Ollama | **Clé API Ollama** (`ai.providers.ollama.key`) | Facultative si l’instance locale ne demande pas d’authentification. L’URL de l’instance est définie par `OLLAMA_URL`. |
| API compatible OpenAI | **Clé API OpenAI Compatible** (`ai.providers.openai-compatible.key`) | Créer la clé chez le fournisseur puis définir son endpoint dans `OPENAI_COMPATIBLE_URL`. |

Dans le formulaire, la clé va dans **Fournisseurs IA**; le choix du fournisseur utilisé par défaut va dans **Configuration des services → Fournisseur IA par défaut**. La liste des fournisseurs sélectionnables comme défaut est OpenAI, Anthropic, Gemini, Azure OpenAI, AWS Bedrock, Cohere, DeepSeek, Groq, Mistral, Ollama, OpenRouter et xAI. Les clés ElevenLabs, Jina, VoyageAI et OpenAI Compatible servent à leurs intégrations spécialisées et ne figurent pas dans cette liste de fournisseur par défaut. Enregistrer seulement les clés utiles. Certains usages (audio, images, embeddings ou reranking) ont leur propre fournisseur par défaut dans `config/ai.php` et peuvent demander une autre clé.

## Activer la connexion Google

La connexion OAuth Google et la clé Gemini sont deux intégrations distinctes. Pour la connexion :

1. Dans [Google Cloud Console](https://console.cloud.google.com/), sélectionner ou créer un projet.
2. Configurer l’écran d’autorisation OAuth (branding, audience et utilisateurs de test si l’application est encore en mode test).
3. Créer un identifiant OAuth de type **Application Web**.
4. Dans les URI de redirection autorisées, ajouter exactement l’URL du callback GauDev :
   - local : `http://localhost:8000/auth/google/callback`;
   - production : `https://votre-domaine/auth/google/callback`.
5. Copier le **Client ID** et le **Client secret** générés.
6. Dans GauDev → **Administration → Secrets et intégrations → OAuth, services tiers & infrastructure**, les coller respectivement dans **Google Client ID** (`socialite.providers.google.client_id`) et **Google Client Secret** (`socialite.providers.google.client_secret`), puis enregistrer.
7. Vérifier que `APP_URL` correspond au domaine utilisé. L’application construit automatiquement le callback `APP_URL/auth/google/callback`; ce callback se configure dans Google Cloud, il ne se colle pas dans le champ Client ID ou Client secret.
8. Tester `/auth/google/redirect` avec un compte Google de test autorisé.

Google exige que l’URI de redirection corresponde exactement à celle de l’application OAuth, y compris le protocole, le nom d’hôte et le chemin.

## Activer la connexion GitHub

1. Dans GitHub, ouvrir **Settings → Developer settings → OAuth Apps → New OAuth App**. Une OAuth App suffit pour la connexion utilisateur GauDev; ne créer une GitHub App que si un besoin de permissions d’application le justifie.
2. Définir le **Homepage URL** à `APP_URL`.
3. Définir l’**Authorization callback URL** à :
   - local : `http://localhost:8000/auth/github/callback`;
   - production : `https://votre-domaine/auth/github/callback`.
4. Enregistrer l’application, puis générer/copier son **Client ID** et son **Client secret**.
5. Dans GauDev → **Administration → Secrets et intégrations → OAuth, services tiers & infrastructure**, saisir les valeurs dans **GitHub Client ID** (`socialite.providers.github.client_id`) et **GitHub Client Secret** (`socialite.providers.github.client_secret`), puis enregistrer.
6. Vérifier `APP_URL`, puis tester `/auth/github/redirect`.

Google et GitHub apparaissent comme fournisseurs activés dès que les deux identifiants de leur fournisseur sont présents. Les routes de callback sont générées à partir de `APP_URL`.

## Clé de vérification Web Risk

La clé **Google Web Risk** n’est ni la clé OAuth Google, ni la clé Gemini, ni l’identifiant Analytics `G-…`. Dans Google Cloud, activer Web Risk API, activer la facturation applicable et créer une clé API restreinte à cette API. Dans GauDev → **Administration → Secrets et intégrations → Protection anti-hameçonnage**, renseigner **Clé API Google Web Risk** (`security.web_risk_api_key`), activer **Activer la vérification des liens externes** (`runtime.web_risk.enabled`), puis enregistrer.

La protection est désactivée par défaut. Interrupteur désactivé : les liens ne sont pas contrôlés. Interrupteur activé : les liens externes des formulaires décrits dans [la documentation Web Risk](protection-liens-web-risk.md) sont vérifiés; sans clé ou si l’API est indisponible, les nouvelles publications comportant un lien sont refusées. Vérifier les quotas et la facturation Google Cloud après activation.

## Protéger, tester et dépanner les clés

- Ne jamais envoyer les clés dans un message, une capture d’écran, un dépôt Git, un lien partagé ou une variable JavaScript publique.
- Le coffre conserve les valeurs sous chiffrement et masque leur contenu lors d’un affichage ultérieur. Si une clé est perdue, la révoquer chez le fournisseur, en créer une nouvelle et la remplacer dans Filament.
- Vérifier que la base a été migrée et que `APP_KEY` reste stable : le coffre dépend du chiffrement Laravel.
- Si un secret est présent mais le service échoue, vérifier le fournisseur sélectionné, les quotas, les restrictions de clé, les URI de callback, le domaine d’envoi, le port/protocole SMTP et les journaux du fournisseur.
- Pour les callbacks OAuth, comparer l’URL configurée chez le fournisseur à `APP_URL` et au chemin indiqué ci-dessus caractère par caractère.

## Références officielles

- [Documentation Laravel 13 — Mail](https://laravel.com/php/docs/13.x/mail)
- [Documentation Google OAuth Web Server](https://developers.google.com/identity/protocols/oauth2/web-server)
- [Documentation GitHub — créer une OAuth App](https://docs.github.com/en/apps/oauth-apps/building-oauth-apps/creating-an-oauth-app)
- [Documentation Web Risk Lookup](https://docs.cloud.google.com/web-risk/docs/lookup-api)
- [Créer une clé Gemini](https://docs.cloud.google.com/gemini/platform/models/start/api-keys)
- [Créer une clé OpenAI](https://developers.openai.com/api/docs/quickstart)
- [Créer une clé Claude API](https://platform.claude.com/docs/en/get-api-key)
- [Mots de passe d’application Google](https://support.google.com/mail/answer/185833)
