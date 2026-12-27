<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\Formation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FormationAdmissionTestSeeder extends Seeder
{
    /**
     * Configure real, idempotent admission tests for selected intermediate and advanced paths.
     */
    public function run(): void
    {
        $catalog = $this->catalog();
        $formations = Formation::query()
            ->whereIn('slug', array_keys($catalog))
            ->get()
            ->keyBy('slug');

        foreach ($catalog as $formationSlug => $config) {
            $formation = $formations->get($formationSlug);

            if (! $formation instanceof Formation) {
                $this->command?->warn("Formation introuvable, test d’admission ignoré : {$formationSlug}.");

                continue;
            }

            DB::transaction(function () use ($formation, $config): void {
                $assessment = Assessment::query()->updateOrCreate(
                    [
                        'formation_id' => $formation->getKey(),
                        'formation_module_id' => null,
                        'type' => 'admission',
                    ],
                    [
                        'title' => $config['title'],
                        'description' => $config['description'],
                        'duration_minutes' => $config['duration_minutes'],
                        'attempts_limit' => 2,
                        'passing_score' => $config['passing_score'],
                        'is_active' => true,
                        'randomize_questions' => true,
                        'allow_backtracking' => true,
                        'feedback_mode' => 'after_submit',
                    ],
                );

                $this->syncQuestions($assessment, $config['questions']);

                $formation->forceFill([
                    'requires_admission_test' => true,
                    'admission_assessment_id' => $assessment->getKey(),
                ])->saveQuietly();
            });
        }

        $this->command?->info('Les tests d’admission ('.count($catalog).' parcours sélectifs) ont été créés ou actualisés.');
    }

    /**
     * @param  list<array{question: string, correct: string, distractors: list<string>}>  $questions
     */
    private function syncQuestions(Assessment $assessment, array $questions): void
    {
        $keptSortOrders = [];

        foreach ($questions as $index => $questionData) {
            $sortOrder = $index + 1;
            $keptSortOrders[] = $sortOrder;

            $question = AssessmentQuestion::query()->updateOrCreate(
                [
                    'assessment_id' => $assessment->getKey(),
                    'sort_order' => $sortOrder,
                ],
                [
                    'question_text' => $questionData['question'],
                    'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
                    'allows_justification' => false,
                    'requires_justification' => false,
                    'points' => 1,
                ],
            );

            $optionTexts = [$questionData['correct'], ...$questionData['distractors']];
            $correctPosition = abs(crc32((string) $question->getKey())) % count($optionTexts);
            $orderedOptionTexts = [
                ...array_slice($optionTexts, $correctPosition),
                ...array_slice($optionTexts, 0, $correctPosition),
            ];

            $keptOptionTexts = [];

            foreach ($orderedOptionTexts as $optionIndex => $optionText) {
                $keptOptionTexts[] = $optionText;
                $question->options()->updateOrCreate(
                    ['option_text' => $optionText],
                    [
                        'is_correct' => $optionText === $questionData['correct'],
                        'sort_order' => $optionIndex + 1,
                    ],
                );
            }

            $question->options()->whereNotIn('option_text', $keptOptionTexts)->delete();
        }

        $assessment->questions()->whereNotIn('sort_order', $keptSortOrders)->delete();
    }

    /**
     * @return array<string, array{title: string, description: string, duration_minutes: int, passing_score: int, questions: list<array{question: string, correct: string, distractors: list<string>}>}>
     */
    private function catalog(): array
    {
        return [
            'laravel-applications-metier' => [
                'title' => 'Test d’admission : Laravel & PHP orienté objet',
                'description' => 'Vérifiez vos bases en PHP 8 orienté objet, Git et architecture web avant d’intégrer le parcours Laravel métier.',
                'duration_minutes' => 20,
                'passing_score' => 70,
                'questions' => [
                    $this->q('Quel mot-clé PHP empêche l’héritage d’une classe ?', 'final', ['static', 'private', 'readonly']),
                    $this->q('À quoi sert Composer dans un projet PHP/Laravel ?', 'Gérer les dépendances et l’autoloading PSR-4 du projet', ['Compiler les fichiers Blade en binaire', 'Remplacer le serveur HTTP Nginx', 'Créer automatiquement les migrations SQL']),
                    $this->q('Quelle visibilité permet d’accéder à une propriété dans la classe et ses classes filles, mais pas depuis l’extérieur ?', 'protected', ['public', 'private', 'internal']),
                    $this->q('Que signifie la promotion de propriété dans le constructeur en PHP 8 ?', 'Déclarer et initialiser une propriété directement dans les paramètres de __construct()', ['Exécuter une méthode après chaque requête HTTP', 'Convertir automatiquement un tableau en objet Eloquent', 'Supprimer le besoin de typage des arguments']),
                    $this->q('Quelle commande Git crée une nouvelle branche et bascule immédiatement dessus ?', 'git switch -c nom-branche', ['git commit -b nom-branche', 'git push --new nom-branche', 'git clone -b nom-branche']),
                    $this->q('Quel principe décrit l’injection de dépendances ?', 'Fournir à une classe ses collaborateurs depuis l’extérieur au lieu de les instancier en dur', ['Stocker toutes les classes dans un fichier unique', 'Hériter de plusieurs classes abstraites', 'Utiliser uniquement des variables globales']),
                    $this->q('Dans le modèle MVC, quel est le rôle principal du contrôleur ?', 'Recevoir la requête HTTP, coordonner la logique métier et retourner une réponse', ['Stocker les tables SQL en cache navigateur', 'Définir la palette de couleurs CSS', 'Remplacer les policies d’autorisation']),
                    $this->q('Quelle méthode HTTP est la plus adaptée pour récupérer une ressource sans modifier l’état du serveur ?', 'GET', ['POST', 'DELETE', 'PATCH']),
                    $this->q('Pourquoi typer explicitement les paramètres et valeurs de retour en PHP ?', 'Clarifier le contrat des méthodes et détecter plus tôt les erreurs de type', ['Désactiver le ramasse-miettes de PHP', 'Rendre le code inaccessible aux tests', 'Contourner la validation des formulaires']),
                    $this->q('Quelle bonne pratique évite de publier des identifiants sensibles dans un dépôt Git ?', 'Les placer dans un fichier .env ignoré par Git et injecter les secrets via l’environnement', ['Les écrire dans config/app.php', 'Les commenter dans le README', 'Les stocker dans public/config.json']),
                ],
            ],
            'filament-backoffice-metier' => [
                'title' => 'Test d’admission : Bases Laravel & Eloquent pour Filament 5',
                'description' => 'Validez votre maîtrise d’Eloquent, des relations, des migrations et des formulaires avant de bâtir un back-office Filament 5.',
                'duration_minutes' => 20,
                'passing_score' => 70,
                'questions' => [
                    $this->q('Quelle méthode Eloquent définit une relation où un enregistrement appartient à un parent unique ?', 'belongsTo()', ['hasMany()', 'belongsToMany()', 'hasOneThrough()']),
                    $this->q('Quel risque résout le chargement anticipé (eager loading) avec with() ?', 'Le problème de requêtes N+1 lors du parcours de relations', ['L’expiration prématurée de la session', 'La perte de fichiers téléversés', 'Les erreurs de syntaxe CSS']),
                    $this->q('Quelle propriété d’un modèle Eloquent autorise explicitement l’assignation de masse ?', '$fillable (ou $guarded)', ['$casts', '$hidden', '$appends']),
                    $this->q('Pourquoi utiliser des migrations Laravel plutôt que modifier la base à la main ?', 'Versionner et reproduire l’évolution du schéma de manière fiable sur tous les environnements', ['Désactiver les clés étrangères', 'Éviter de sauvegarder la production', 'Supprimer le besoin de modèles']),
                    $this->q('Que fait la méthode casts() sur un modèle Eloquent ?', 'Convertir automatiquement des attributs vers des types PHP (booléen, date, tableau, enum…)', ['Chiffrer l’ensemble de la base de données', 'Compresser les réponses JSON', 'Déclencher une notification par e-mail']),
                    $this->q('Quel mécanisme Laravel centralise les droits d’accès sur un modèle (view, create, update, delete) ?', 'Une Policy enregistrée pour le modèle', ['Un fichier CSS dédié', 'Une vue Blade partielle', 'Un alias de route']),
                    $this->q('Comment s’assurer qu’une adresse e-mail reste unique au niveau du schéma SQL ?', 'Ajouter un index unique via ->unique() dans la migration', ['Utiliser un attribut HTML required', 'Trier la table par e-mail', 'Stocker l’e-mail dans la session']),
                    $this->q('Que signifie l’attribut HTML name sur un champ de formulaire ?', 'Identifier la clé de la valeur envoyée dans la requête HTTP', ['Définir la couleur de la bordure', 'Rendre le champ obligatoire', 'Chiffrer la saisie côté navigateur']),
                    $this->q('Quelle méthode Eloquent permet de paginer proprement un grand volume d’enregistrements ?', 'paginate()', ['get()', 'all()', 'pluck()']),
                    $this->q('Pourquoi conserver les règles métier dans le serveur même avec une interface d’administration riche ?', 'Empêcher le contournement des règles via des requêtes directes ou d’autres points d’entrée', ['Rendre le formulaire plus lent', 'Éviter d’utiliser des labels', 'Désactiver les validations HTML']),
                ],
            ],
            'api-rest-laravel-securisee' => [
                'title' => 'Test d’admission : HTTP, JSON & Laravel API',
                'description' => 'Évaluez vos acquis sur le protocole HTTP, les formats JSON, l’authentification et le SQL de base avant le parcours API REST.',
                'duration_minutes' => 20,
                'passing_score' => 70,
                'questions' => [
                    $this->q('Quel code de statut HTTP indique la création réussie d’une nouvelle ressource ?', '201 Created', ['200 OK uniquement', '302 Found', '409 Conflict']),
                    $this->q('Quelle différence distingue les statuts HTTP 401 et 403 ?', '401 signifie non authentifié ; 403 signifie authentifié mais non autorisé', ['401 concerne le CSS ; 403 le JavaScript', '403 signifie ressource introuvable', 'Ils sont strictement interchangeables']),
                    $this->q('Quel en-tête HTTP transporte habituellement un jeton Bearer Sanctum ?', 'Authorization: Bearer <token>', ['Content-Type: bearer', 'X-Frame-Options: <token>', 'Accept-Language: bearer']),
                    $this->q('Quel code HTTP est le plus pertinent lorsqu’une validation JSON échoue dans Laravel ?', '422 Unprocessable Content', ['204 No Content', '301 Moved Permanently', '500 Internal Server Error']),
                    $this->q('Quelle propriété d’une API REST signifie que chaque requête contient tout le contexte nécessaire sans session serveur ?', 'Sans état (stateless)', ['Synchrone', 'Monolithique', 'Récursive']),
                    $this->q('Quel format de données est standard pour échanger des charges utiles avec une API REST moderne ?', 'JSON', ['DOCX', 'CSV uniquement', 'BMP']),
                    $this->q('Quel verbe HTTP est conçu pour remplacer intégralement une ressource existante de manière idempotente ?', 'PUT', ['POST', 'CONNECT', 'TRACE']),
                    $this->q('À quoi sert la limitation de débit (rate limiting) sur une API ?', 'Protéger le service contre les abus, le bruit excessif et les attaques par force brute', ['Augmenter la taille des réponses JSON', 'Désactiver HTTPS', 'Remplacer la pagination']),
                    $this->q('Quel outil Laravel structure et valide les données entrantes avant le contrôleur ?', 'FormRequest', ['BladeComponent', 'Seeder', 'Observer uniquement']),
                    $this->q('Que renvoie une requête SQL avec INNER JOIN ?', 'Uniquement les lignes ayant une correspondance dans les deux tables jointes', ['Toutes les lignes même sans relation', 'La somme de toutes les colonnes numériques', 'Uniquement les lignes supprimées']),
                ],
            ],
            'tests-pest-ci-cd-laravel' => [
                'title' => 'Test d’admission : Git, Laravel & fondamentaux de tests',
                'description' => 'Confirmez vos bases en workflow Git, cycle Laravel et vérification automatisée avant d’aborder Pest 4 et la CI/CD.',
                'duration_minutes' => 20,
                'passing_score' => 70,
                'questions' => [
                    $this->q('Quel type de test vérifie un parcours complet HTTP/Base de données dans Laravel ?', 'Un test fonctionnel (Feature test)', ['Un commentaire PHPDoc', 'Un test de couleur CSS', 'Une migration manuelle']),
                    $this->q('Pourquoi utiliser une base de données isolée lors des tests automatisés ?', 'Éviter de polluer ou détruire les données de développement ou de production', ['Rendre les requêtes SQL impossibles', 'Désactiver les clés étrangères en production', 'Supprimer le besoin d’assertions']),
                    $this->q('Que permet le trait RefreshDatabase dans un test Laravel ?', 'Assurer un état de base propre et reproductible entre chaque test', ['Copier les données clients réelles', 'Désactiver toutes les validations', 'Publier automatiquement en production']),
                    $this->q('À quoi sert Mail::fake() dans une suite de tests ?', 'Intercepter les e-mails et vérifier leur envoi sans contacter de serveur SMTP réel', ['Supprimer les modèles d’e-mails du projet', 'Envoyer un e-mail de masse aux administrateurs', 'Bypass l’authentification']),
                    $this->q('Dans Git, à quoi sert une Pull Request / Merge Request ?', 'Proposer des changements, déclencher la CI et faciliter la revue de code avant fusion', ['Supprimer l’historique de la branche principale', 'Compiler le CSS en production', 'Remplacer les tests automatisés']),
                    $this->q('Quelle assertion vérifie qu’un enregistrement précis existe bien en base de données ?', 'assertDatabaseHas()', ['assertViewIs()', 'assertRedirect()', 'assertJsonStructure()']),
                    $this->q('Quel est l’objectif principal de l’intégration continue (CI) ?', 'Exécuter automatiquement tests, formatage et contrôles qualité à chaque modification', ['Déployer sans aucune vérification', 'Écrire le code métier à la place de l’équipe', 'Stocker les sauvegardes utilisateurs']),
                    $this->q('Que garantit un test de non-régression ?', 'Qu’un comportement validé ou un bug corrigé ne réapparaisse pas lors d’évolutions futures', ['Que le site ne subira jamais de pic de trafic', 'Qu’aucune nouvelle dépendance ne sera ajoutée', 'Que le design ne change plus']),
                    $this->q('Pourquoi préférer des factories Eloquent dans les tests ?', 'Produire rapidement des données cohérentes, minimales et propres à chaque scénario', ['Éviter d’écrire des migrations', 'Partager un seul utilisateur entre tous les serveurs', 'Remplacer les seeders de production']),
                    $this->q('Quel outil de l’écosystème Laravel vérifie et corrige le style de code PHP ?', 'Laravel Pint', ['Laravel Echo', 'Laravel Horizon', 'Laravel Cashier']),
                ],
            ],
            'cybersecurite-applications-web' => [
                'title' => 'Test d’admission : Fondamentaux Web & HTTP pour la cybersécurité',
                'description' => 'Validez votre compréhension de HTTP, des sessions, du SQL et des entrées utilisateur avant le parcours cybersécurité web.',
                'duration_minutes' => 20,
                'passing_score' => 70,
                'questions' => [
                    $this->q('Que protège principalement le protocole HTTPS (TLS) ?', 'La confidentialité et l’intégrité des échanges entre le client et le serveur', ['La qualité du code SQL côté serveur', 'Les droits d’accès entre deux utilisateurs connectés', 'L’absence de bugs dans JavaScript']),
                    $this->q('Qu’est-ce qu’une attaque XSS (Cross-Site Scripting) ?', 'L’injection de code JavaScript malveillant exécuté dans le navigateur d’autres utilisateurs', ['La saturation d’un disque dur par des journaux', 'Une erreur de configuration DNS', 'Un mot de passe trop court sur le serveur SSH']),
                    $this->q('Pourquoi les requêtes préparées (paramétrées) protègent-elles contre l’injection SQL ?', 'Elles séparent strictement la structure de la requête SQL des données fournies par l’utilisateur', ['Elles chiffrent automatiquement les réponses JSON', 'Elles désactivent la clause WHERE', 'Elles rendent la table invisible']),
                    $this->q('Quel risque couvre un jeton CSRF sur un formulaire ?', 'L’exécution involontaire d’une action à l’insu d’un utilisateur déjà authentifié', ['La perte d’index MySQL', 'Le téléchargement lent des images', 'L’absence de balise meta description']),
                    $this->q('Quel attribut d’un cookie de session empêche JavaScript d’y accéder ?', 'HttpOnly', ['Domain', 'Max-Age', 'Path']),
                    $this->q('Quel principe de sécurité recommande de n’accorder que les droits strictement nécessaires à chaque rôle ?', 'Le principe du moindre privilège', ['La sécurité par l’obscurité', 'La délégation totale', 'La duplication des clés']),
                    $this->q('Pourquoi stocker un mot de passe avec un hachage lent (ex. bcrypt / Argon2) plutôt qu’en clair ?', 'Empêcher la lecture directe des mots de passe même en cas de fuite de la base', ['Permettre au support de renvoyer le mot de passe en clair', 'Réduire la taille de la table users', 'Éviter d’utiliser HTTPS']),
                    $this->q('Qu’est-ce qu’une vulnérabilité IDOR (accès direct non sécurisé à un objet) ?', 'Accéder à la ressource d’un autre utilisateur en modifiant simplement son identifiant dans la requête', ['Une image sans attribut alt', 'Un certificat TLS expiré', 'Une feuille CSS trop volumineuse']),
                    $this->q('Quelle syntaxe Blade échappe automatiquement les caractères HTML pour limiter les risques XSS ?', '{{ $valeur }}', ['{!! $valeur !!}', '<?php echo $valeur; ?>', '<!-- $valeur -->']),
                    $this->q('Quel en-tête de réponse HTTP aide à limiter les sources de scripts autorisées par le navigateur ?', 'Content-Security-Policy (CSP)', ['Accept-Encoding', 'Cache-Control', 'User-Agent']),
                ],
            ],
        ];
    }

    /**
     * @param  list<string>  $distractors
     * @return array{question: string, correct: string, distractors: list<string>}
     */
    private function q(string $question, string $correct, array $distractors): array
    {
        return [
            'question' => $question,
            'correct' => $correct,
            'distractors' => $distractors,
        ];
    }
}
