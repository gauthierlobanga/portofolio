<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class PostSeeder extends Seeder
{
    /**
     * Seed curated, real, production-ready featured articles aligned with the current GauDev stack.
     * Fully idempotent and free of fake/random engagement metrics or placeholder copy.
     */
    public function run(): void
    {
        $author = $this->resolveAuthor();

        if (! $author instanceof User) {
            $this->command?->warn('Aucun utilisateur trouvé. Créez d’abord un administrateur avant de publier les articles.');

            return;
        }

        $categories = PostCategory::query()->pluck('id', 'slug');

        if ($categories->isEmpty()) {
            $this->command?->warn('Aucune catégorie de blog trouvée. Exécutez d’abord BlogCategorySeeder.');

            return;
        }

        $articles = $this->articles();

        foreach ($articles as $index => $article) {
            $contentDoc = $this->buildTiptapDoc($article['blocks']);
            $excerptDoc = $this->tiptapParagraph($article['excerpt']);
            $plainText = $this->extractPlainText($article['blocks']);
            $readingTime = max(2, (int) ceil(str_word_count($plainText) / 200));
            $publishedAt = Carbon::createFromFormat('Y-m-d H:i:s', $article['published_at']);

            $post = Post::withTrashed()->firstOrNew(['slug' => $article['slug']]);

            if ($post->exists && $post->trashed()) {
                $post->restore();
            }

            $post->forceFill([
                'user_id' => $author->getKey(),
                'title' => $article['title'],
                'slug' => $article['slug'],
                'excerpt' => $excerptDoc,
                'content' => $contentDoc,
                'status' => Post::STATUS_PUBLISHED,
                'workflow_status' => Post::WORKFLOW_APPROVED,
                'reviewed_at' => $publishedAt,
                'reviewed_by' => $author->getKey(),
                'is_pinned' => $article['is_pinned'],
                'views_count' => $post->exists ? (int) $post->views_count : 0,
                'likes_count' => $post->exists ? (int) $post->likes_count : 0,
                'comments_count' => $post->exists ? (int) $post->comments_count : 0,
                'reading_time_minutes' => $readingTime,
                'meta_title' => $article['title'].' | GauDev',
                'meta_description' => Str::limit($article['excerpt'], 160),
                'meta_keywords' => $article['tags'],
                'published_at' => $publishedAt,
                'scheduled_for' => null,
                'expires_at' => null,
                'order' => $index + 1,
            ])->save();

            $tagIds = [];
            foreach ($article['tags'] as $tagName) {
                $tagSlug = Str::slug($tagName);
                $tag = Tag::query()->firstOrCreate(
                    ['slug' => $tagSlug],
                    [
                        'id' => (string) Str::uuid(),
                        'name' => ['fr' => $tagName, 'en' => $tagName],
                        'type' => 'default',
                        'order_column' => 0,
                    ],
                );
                $tagIds[] = $tag->getKey();
            }
            $post->tags()->sync($tagIds);

            $syncCategories = [];
            foreach ($article['categories'] as $catIndex => $categorySlug) {
                $categoryId = $categories->get($categorySlug);

                if (! $categoryId) {
                    continue;
                }

                $syncCategories[$categoryId] = [
                    'est_principale' => $catIndex === 0,
                    'ordre' => $catIndex,
                ];
            }

            if ($syncCategories !== []) {
                $post->categories()->sync($syncCategories);
            }
        }

        $this->command?->info(count($articles).' articles réels à la une et de fond ont été créés ou actualisés.');
    }

    private function resolveAuthor(): ?User
    {
        $configuredEmail = mb_strtolower(trim((string) config('services.bootstrap_admin.email')));

        if ($configuredEmail !== '') {
            $configured = User::query()->whereRaw('LOWER(email) = ?', [$configuredEmail])->first();

            if ($configured instanceof User) {
                return $configured;
            }
        }

        return User::query()->whereRaw('LOWER(email) = ?', ['gauthierlobanga914@gmail.com'])->first()
            ?? User::query()->whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'admin']))->first()
            ?? User::query()->first();
    }

    /**
     * @return list<array{
     *     slug: string,
     *     title: string,
     *     excerpt: string,
     *     is_pinned: bool,
     *     published_at: string,
     *     categories: list<string>,
     *     tags: list<string>,
     *     blocks: list<array<string, mixed>>
     * }>
     */
    private function articles(): array
    {
        return [
            [
                'slug' => 'laravel-13-architecture-actions-files-attente-production',
                'title' => 'Laravel 13 en production : architecture propre, actions et files d’attente fiables',
                'excerpt' => 'Comment structurer une application Laravel 13 maintenable autour d’Actions métier explicites, de transactions maîtrisées et de jobs asynchrones résilients.',
                'is_pinned' => true,
                'published_at' => '2026-12-22 09:00:00',
                'categories' => ['laravel', 'laravel-bonnes-pratiques', 'developpement-web'],
                'tags' => ['Laravel 13', 'PHP 8.4', 'Architecture', 'Actions', 'Queues'],
                'blocks' => [
                    $this->lead('Lorsqu’une application métier grandit, le principal ennemi n’est pas le trafic : c’est la dispersion de la logique entre contrôleurs, composants Livewire et tâches planifiées.'),
                    $this->h2('Isoler les règles métier avec des Actions'),
                    $this->p('Une Action est une classe PHP ciblée qui encapsule un cas d’usage précis : soumettre une inscription, confirmer un paiement, générer un certificat ou expédier une notification. Elle reçoit des paramètres typés, vérifie les invariants et retourne un résultat explicite.'),
                    $this->code("<?php\n\nnamespace App\\Actions\\Formations;\n\nuse App\\Models\\Formation;\nuse App\\Models\\User;\nuse Illuminate\\Support\\Facades\\DB;\n\nfinal class RegisterLearnerAction\n{\n    public function __invoke(User \$user, Formation \$formation): void\n    {\n        DB::transaction(function () use (\$user, \$formation): void {\n            // Vérifier les prérequis, la capacité et enregistrer l’inscription.\n        });\n    }\n}"),
                    $this->p('Ce découpage permet d’appeler exactement la même logique depuis un contrôleur HTTP, une action Livewire, un écran Filament ou une commande Artisan sans dupliquer les règles.'),
                    $this->h2('Déléguer tout travail externe aux files d’attente'),
                    $this->p('L’envoi d’e-mails SMTP, la génération de PDF ou l’appel à une API tierce ne doivent jamais bloquer la réponse utilisateur. Mettre ces opérations en file d’attente améliore immédiatement la latence perçue et garantit des reprises automatiques en cas d’erreur temporaire.'),
                    $this->bullets([
                        'Déclarez `tries`, `backoff` et `timeout` explicitement sur chaque job.',
                        'Rendez les jobs idempotents pour supporter un rejeu sans effet secondaire.',
                        'Utilisez `afterCommit()` pour ne jamais envoyer un message lié à une transaction annulée.',
                        'Surveillez les jobs échoués et documentez la procédure de relance.',
                    ]),
                    $this->quote('Une bonne architecture Laravel ne cherche pas à impressionner : elle permet à un développeur de comprendre et sécuriser une règle métier en quelques minutes.'),
                    $this->h2('Checklist avant mise en production'),
                    $this->p('Vérifiez la séparation des secrets dans l’environnement, la présence d’un worker supervisor actif, les index SQL des requêtes fréquentes et l’exécution des tests Pest critiques sur une base isolée.'),
                ],
            ],
            [
                'slug' => 'livewire-4-single-file-components-islands-reactivite-serveur',
                'title' => 'Livewire 4 : composants single-file, islands et réactivité maîtrisée côté serveur',
                'excerpt' => 'Découvrez comment exploiter les nouveautés de Livewire 4 pour livrer des interfaces rapides, fluides et strictement sécurisées sans complexité front-end inutile.',
                'is_pinned' => true,
                'published_at' => '2026-12-18 10:30:00',
                'categories' => ['livewire', 'livewire-performance', 'livewire-composants-reutilisables'],
                'tags' => ['Livewire 4', 'TALL Stack', 'Alpine.js', 'Performance', 'PHP 8.4'],
                'blocks' => [
                    $this->lead('Livewire 4 marque une évolution majeure pour les équipes Laravel : les composants single-file (SFC), les islands isolées et la gestion native des transitions rendent les interfaces serveur à la fois sobres et extrêmement rapides.'),
                    $this->h2('Des composants single-file lisibles'),
                    $this->p('Regrouper la logique PHP et le template Blade dans un même fichier réduit la friction cognitive pour les pages et widgets ciblés. Vous conservez les attributs de validation, le typage strict PHP 8.4 et les méthodes calculées `#[Computed]` au plus près du rendu.'),
                    $this->h2('Isoler les mises à jour coûteuses avec les islands'),
                    $this->p('Sur un tableau de bord ou une page riche, toutes les sections n’ont pas besoin d’être recalculées à chaque interaction. Les islands permettent de rafraîchir une zone précise — statistiques, compteurs ou bloc de commentaires — sans alourdir le reste du DOM.'),
                    $this->bullets([
                        'Privilégiez `wire:model` différé sur les formulaires longs et réservez `wire:model.live.debounce.300ms` aux recherches et validations utiles.',
                        'Ajoutez systématiquement un `wire:key` stable dans chaque boucle `@foreach`.',
                        'Verrouillez les identifiants sensibles avec `#[Locked]` pour interdire leur altération depuis le navigateur.',
                        'Traitez chaque action Livewire comme un endpoint HTTP : validez et autorisez systématiquement côté serveur.',
                    ]),
                    $this->h2('Confier les micro-interactions à Alpine.js'),
                    $this->p('Un bouton de copie dans le presse-papiers, un menu déroulant, une galerie lightbox ou un compteur de caractères instantané n’a aucune raison d’effectuer un aller-retour réseau. En combinant Alpine.js pour l’état visuel immédiat et Livewire 4 pour les données métier, l’expérience reste fluide même sur des connexions mobiles modestes.'),
                ],
            ],
            [
                'slug' => 'filament-5-back-office-metier-maintenable-securise',
                'title' => 'Filament 5 : concevoir un back-office métier maintenable, sécurisé et rapide',
                'excerpt' => 'Bonnes pratiques concrètes pour structurer vos ressources, schemas, tables, policies et tableaux de bord sous Filament 5 en environnement réel.',
                'is_pinned' => true,
                'published_at' => '2026-12-14 08:45:00',
                'categories' => ['filament', 'filament-tableaux-de-bord', 'laravel'],
                'tags' => ['Filament 5', 'Back-office', 'Shield', 'RBAC', 'Eloquent'],
                'blocks' => [
                    $this->lead('Filament 5 accélère considérablement la livraison d’outils d’administration professionnels. Encore faut-il l’organiser autour du métier plutôt que d’exposer des formulaires bruts directement calqués sur la base de données.'),
                    $this->h2('Découper les ressources avec clarté'),
                    $this->p('Séparez vos schemas de formulaires, vos configurations de tables et vos pages dans des classes dédiées dès qu’une ressource dépasse quelques champs. L’équipe retrouve ainsi immédiatement les filtres, colonnes, actions groupées et règles d’affichage.'),
                    $this->h2('La sécurité passe par les policies, jamais par l’interface seule'),
                    $this->p('Masquer un bouton dans une table ne suffit pas à protéger une donnée. Associez chaque ressource à une Policy vérifiée côté serveur (avec Filament Shield / Spatie Permission), limitez les requêtes par `getEloquentQuery()` et vérifiez chaque transition de statut dans l’action elle-même.'),
                    $this->bullets([
                        'Activez le chargement anticipé (`with()`) pour éviter les requêtes N+1 dans les tables.',
                        'Limitez les actions de suppression en masse aux rôles strictement habilités.',
                        'Validez les fichiers téléversés par type MIME réel, taille maximale et disque adapté.',
                        'Accompagnez chaque indicateur de tableau de bord de sa période et de son périmètre de calcul.',
                    ]),
                    $this->quote('Un bon back-office réduit les erreurs de saisie, clarifie les responsabilités et fait gagner des heures chaque semaine aux équipes opérationnelles.'),
                ],
            ],
            [
                'slug' => 'tailwind-css-4-design-system-css-first-mode-sombre',
                'title' => 'Tailwind CSS v4 : design system CSS-first, tokens sémantiques et mode sombre fin',
                'excerpt' => 'Comment bâtir une interface sobre, douce et cohérente en clair comme en sombre grâce à la configuration CSS-first et aux variables sémantiques de Tailwind CSS v4.',
                'is_pinned' => true,
                'published_at' => '2026-12-10 14:00:00',
                'categories' => ['tailwind-css', 'tailwind-css-themes', 'developpement-web'],
                'tags' => ['Tailwind CSS 4', 'Design System', 'Dark Mode', 'Accessibilité', 'UI'],
                'blocks' => [
                    $this->lead('Un design professionnel se reconnaît rarement à l’accumulation d’effets visuels. Il tient à la justesse des proportions, à la finesse des filets de 1 pixel, à la cohérence des surfaces et au confort de lecture en mode clair comme en mode sombre.'),
                    $this->h2('Adopter la configuration CSS-first avec @theme'),
                    $this->p('Avec Tailwind CSS v4, la configuration vit directement dans votre feuille CSS principale via `@import "tailwindcss";` et `@theme`. Finis les fichiers de configuration éparpillés : vos tokens de couleurs, rayons et polices deviennent des variables CSS natives inspectables dans le navigateur.'),
                    $this->code("@import \"tailwindcss\";\n@custom-variant dark (&:where(.dark, .dark *));\n\n@theme {\n    --font-sans: \"Geist Variable\", system-ui, sans-serif;\n    --color-brand: #047857;\n}"),
                    $this->h2('Créer une hiérarchie douce en trois couches'),
                    $this->bullets([
                        'Un fond de page légèrement teinté (ex. `#f7faf8` en clair, `#060f0c` en sombre) pour éviter l’éblouissement du blanc pur ou du noir absolu.',
                        'Des cartes principales nettes avec bordures fines (`1px`) et ombres quasi imperceptibles.',
                        'Une seule couleur d’accent réservée aux actions prioritaires, liens actifs et états de focus.',
                        'Un respect constant de `prefers-reduced-motion` et des contrastes WCAG AA.',
                    ]),
                    $this->p('En remplaçant les anciennes classes `*-opacity-*` par les modificateurs modernes (`bg-emerald-500/10`, `border-white/[0.08]`), le CSS reste compact, rapide à compiler avec Vite et simple à faire évoluer.'),
                ],
            ],
            [
                'slug' => 'pest-4-integration-continue-autorisations-parcours-critiques',
                'title' => 'Pest 4 et intégration continue : tester les autorisations et les parcours critiques',
                'excerpt' => 'Construisez une suite de tests Pest 4 utile, rapide et fiable pour prévenir les régressions fonctionnelles et les failles d’accès avant chaque déploiement.',
                'is_pinned' => false,
                'published_at' => '2026-12-05 09:15:00',
                'categories' => ['laravel', 'developpement-web-git-ci-cd', 'developpement-web-securite'],
                'tags' => ['Pest 4', 'Tests', 'CI/CD', 'Qualité', 'Sécurité'],
                'blocks' => [
                    $this->lead('Une suite de tests pertinente n’est pas celle qui affiche un pourcentage artificiel : c’est celle qui vous alerte immédiatement lorsqu’une règle métier, un paiement ou une permission risque de casser en production.'),
                    $this->h2('Prioriser les tests à forte valeur métier'),
                    $this->bullets([
                        'Les accès horizontaux et verticaux : un utilisateur ne doit jamais lire ni modifier la ressource d’un autre.',
                        'Les transitions d’état critiques : validation, inscription, paiement, délivrance de certificat.',
                        'Les validations serveur et messages d’erreur utilisateur sur les formulaires Livewire et HTTP.',
                        'Les effets secondaires simulés proprement avec `Mail::fake()`, `Notification::fake()` et `Queue::fake()`.',
                    ]),
                    $this->h2('Automatiser chaque contrôle en CI'),
                    $this->p('Exécutez systématiquement le formatage (`pint`), l’analyse statique (`larastan`) et les tests ciblés sur chaque branche. Un pipeline qui bloque une fusion défectueuse protège l’équipe bien mieux qu’une relecture manuelle tardive.'),
                ],
            ],
            [
                'slug' => 'mysql-8-index-composites-explain-transactions-concurrentes',
                'title' => 'MySQL 8 en production : index composites, EXPLAIN et transactions concurrentes',
                'excerpt' => 'Méthode pratique pour diagnostiquer les requêtes lentes, concevoir des index efficaces et préserver l’intégrité des stocks et paiements sous charge.',
                'is_pinned' => false,
                'published_at' => '2026-11-29 11:00:00',
                'categories' => ['developpement-web', 'laravel-bonnes-pratiques'],
                'tags' => ['MySQL 8', 'SQL', 'Index', 'EXPLAIN', 'Transactions'],
                'blocks' => [
                    $this->lead('La majorité des ralentissements observés dans les applications métier proviennent de quelques requêtes mal indexées ou de lectures répétées en boucle. MySQL 8 fournit tous les outils pour diagnostiquer ces problèmes avant qu’ils ne pénalisent vos utilisateurs.'),
                    $this->h2('Mesurer avant d’ajouter un index'),
                    $this->p('Lancez `EXPLAIN` (ou `EXPLAIN ANALYZE`) sur vos requêtes critiques pour observer le nombre de lignes parcourues, les tris temporaires et les index réellement utilisés. Dans un index composite `(col_a, col_b)`, l’ordre compte : placez les égalités sélectives en premier, puis les plages et le tri.'),
                    $this->h2('Sécuriser les opérations concurrentes'),
                    $this->p('Pour décrémenter un stock, attribuer la dernière place d’une cohorte ou valider un coupon unique, enveloppez lecture et écriture dans une transaction InnoDB avec verrouillage explicite (`lockForUpdate()`) ou mise à jour conditionnelle atomique.'),
                    $this->code("UPDATE formations_places\nSET restantes = restantes - 1\nWHERE formation_id = ? AND restantes > 0;"),
                    $this->p('N’oubliez jamais de tester la restauration complète d’une sauvegarde sur un environnement isolé : une sauvegarde non testée n’est qu’une hypothèse.'),
                ],
            ],
            [
                'slug' => 'authentification-moderne-laravel-fortify-2fa-passkeys',
                'title' => 'Authentification moderne avec Laravel Fortify : 2FA TOTP et passkeys WebAuthn',
                'excerpt' => 'Renforcez la sécurité des comptes sans dégrader l’expérience utilisateur en combinant Laravel Fortify, la double authentification et les clés d’accès (passkeys).',
                'is_pinned' => false,
                'published_at' => '2026-11-22 15:20:00',
                'categories' => ['laravel-api-securite', 'developpement-web-securite', 'laravel'],
                'tags' => ['Fortify', 'Passkeys', '2FA', 'WebAuthn', 'Sécurité'],
                'blocks' => [
                    $this->lead('Les mots de passe seuls ne suffisent plus face au phishing et au réemploi d’identifiants. L’écosystème Laravel permet aujourd’hui d’activer à la fois l’authentification à deux facteurs (TOTP) et les passkeys WebAuthn avec une expérience utilisateur simple.'),
                    $this->h2('Les piliers d’un parcours de connexion solide'),
                    $this->bullets([
                        'Limitation de débit stricte sur la connexion, la réinitialisation et les codes 2FA.',
                        'Cookies de session marqués `HttpOnly`, `Secure` et `SameSite` adaptés.',
                        'Codes de récupération générés et stockés de manière sécurisée lors de l’activation de la 2FA.',
                        'Support des passkeys pour permettre une connexion biométrique résistante au phishing.',
                    ]),
                    $this->p('Sur les espaces sensibles (administration, formateurs, paiements), exigez une confirmation récente du mot de passe ou de la seconde vérification avant toute action critique.'),
                ],
            ],
            [
                'slug' => 'integrer-ia-application-laravel-sdk-officiel',
                'title' => 'Intégrer l’IA dans une application Laravel avec le SDK officiel Laravel AI',
                'excerpt' => 'De la génération structurée au suivi des coûts et des quotas : comment ajouter des fonctionnalités d’IA utiles, encadrées et vérifiables dans un produit métier.',
                'is_pinned' => false,
                'published_at' => '2026-11-15 09:40:00',
                'categories' => ['laravel', 'developpement-web', 'laravel-bonnes-pratiques'],
                'tags' => ['Laravel AI', 'IA', 'RAG', 'Sécurité', 'Produit'],
                'blocks' => [
                    $this->lead('Ajouter de l’intelligence artificielle dans une application métier n’a de valeur que si la fonctionnalité résout un vrai problème utilisateur, reste maîtrisée sur les coûts et préserve la confidentialité des données.'),
                    $this->h2('Encadrer chaque appel comme une intégration externe critique'),
                    $this->bullets([
                        'Ne transmettez jamais de secrets, de mots de passe ni de données personnelles non indispensables.',
                        'Définissez des quotas par utilisateur et journalisez les requêtes pour suivre les performances et la facturation.',
                        'Préférez les sorties structurées validées plutôt que du texte libre difficile à intégrer dans l’interface.',
                        'Gardez une validation humaine sur les décisions qui ont un impact pédagogique, financier ou juridique.',
                    ]),
                    $this->p('En traitant les modèles comme des assistants spécialisés derrière une interface sobre et vérifiable, vous apportez un gain de temps réel sans exposer votre produit à des réponses incontrôlées.'),
                ],
            ],
            [
                'slug' => 'securite-applications-web-checklist-owasp-laravel',
                'title' => 'Sécurité des applications web : checklist pratique OWASP pour Laravel et Livewire',
                'excerpt' => 'Les vérifications concrètes à appliquer sur vos formulaires, uploads, autorisations et en-têtes HTTP pour livrer des applications web résistantes.',
                'is_pinned' => false,
                'published_at' => '2026-11-08 13:10:00',
                'categories' => ['developpement-web-securite', 'laravel-api-securite', 'developpement-web'],
                'tags' => ['Cybersécurité', 'OWASP', 'Laravel', 'CSP', 'Bonnes pratiques'],
                'blocks' => [
                    $this->lead('La sécurité web n’est pas une étape optionnelle ajoutée la veille du lancement : elle repose sur quelques réflexes simples appliqués de manière constante à chaque fonctionnalité.'),
                    $this->h2('Six contrôles indispensables sur chaque livraison'),
                    $this->bullets([
                        'Contrôle d’accès : vérifiez propriétaire et rôle côté serveur sur chaque route et action Livewire.',
                        'Validation et encodage : ne faites confiance à aucune donnée entrante et échappez tout rendu HTML (`{{ }}`).',
                        'Médias et fichiers : contrôlez le type MIME réel, la taille maximale et stockez les fichiers privés hors du dossier public.',
                        'Requêtes SQL : utilisez toujours des liaisons paramétrées (Eloquent / Query Builder).',
                        'Secrets : excluez `.env` du dépôt et renouvelez toute clé exposée accidentellement.',
                        'En-têtes HTTP : déployez HTTPS, HSTS et une politique `Content-Security-Policy` progressive.',
                    ]),
                    $this->quote('Chaque faille corrigée avant la production grâce à un test automatisé de refus d’accès représente un incident évité durablement.'),
                ],
            ],
            [
                'slug' => 'deployer-application-laravel-docker-https-migrations-rollback',
                'title' => 'Déployer sereinement une application Laravel : Docker, HTTPS, migrations et rollback',
                'excerpt' => 'Un guide opérationnel clair pour passer de votre poste de développement à un serveur de production reproductible, surveillé et réversible.',
                'is_pinned' => false,
                'published_at' => '2026-11-01 08:30:00',
                'categories' => ['developpement-web-docker', 'developpement-web-git-ci-cd', 'developpement-web'],
                'tags' => ['Déploiement', 'Docker', 'HTTPS', 'Migrations', 'Production'],
                'blocks' => [
                    $this->lead('Une mise en production réussie est une mise en production prévisible. Quelques habitudes d’ingénierie éliminent l’essentiel du stress lié aux livraisons.'),
                    $this->h2('Séparer le build, la configuration et les données'),
                    $this->p('Compilez vos assets front-end avec `npm run build`, conservez la configuration sensible hors du code source et automatisez les caches Laravel (`config:cache`, `route:cache`, `view:cache`) à chaque déploiement.'),
                    $this->h2('Déployer des migrations compatibles en deux temps'),
                    $this->bullets([
                        'Pour renommer ou retirer une colonne utilisée en production, ajoutez d’abord la nouvelle colonne, migrez les données, basculez le code puis supprimez l’ancienne lors d’une livraison suivante.',
                        'Vérifiez les workers de file d’attente (`queue:restart`), le planificateur cron et les permissions sur `storage/`.',
                        'Testez les pages critiques après déploiement et gardez une procédure de retour arrière documentée.',
                    ]),
                    $this->p('Enfin, assurez-vous que vos journaux applicatifs et alertes santé remontent rapidement toute anomalie sans exposer de données sensibles ni de stack traces aux visiteurs.'),
                ],
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return array<string, mixed>
     */
    private function buildTiptapDoc(array $blocks): array
    {
        return [
            'type' => 'doc',
            'content' => $blocks,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function tiptapParagraph(string $text): array
    {
        return [
            'type' => 'doc',
            'content' => [$this->p($text)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lead(string $text): array
    {
        return [
            'type' => 'paragraph',
            'attrs' => ['class' => 'lead'],
            'content' => [['type' => 'text', 'text' => $text]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function h2(string $text): array
    {
        return [
            'type' => 'heading',
            'attrs' => ['level' => 2],
            'content' => [['type' => 'text', 'text' => $text]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function p(string $text): array
    {
        return [
            'type' => 'paragraph',
            'content' => [['type' => 'text', 'text' => $text]],
        ];
    }

    /**
     * @param  list<string>  $items
     * @return array<string, mixed>
     */
    private function bullets(array $items): array
    {
        return [
            'type' => 'bulletList',
            'content' => array_map(fn (string $item): array => [
                'type' => 'listItem',
                'content' => [$this->p($item)],
            ], $items),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function quote(string $text): array
    {
        return [
            'type' => 'blockquote',
            'content' => [$this->p($text)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function code(string $code): array
    {
        return [
            'type' => 'codeBlock',
            'content' => [['type' => 'text', 'text' => $code]],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    private function extractPlainText(array $blocks): string
    {
        $parts = [];

        array_walk_recursive($blocks, function (mixed $value, string $key) use (&$parts): void {
            if ($key === 'text' && is_string($value)) {
                $parts[] = $value;
            }
        });

        return implode(' ', $parts);
    }
}
