<?php

namespace Database\Seeders;

use App\Models\Formation;
use App\Models\FormationChapter;
use App\Models\FormationLesson;
use App\Models\FormationModule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FormationCurriculumContentSeeder extends Seeder
{
    /**
     * Enrich every course module with complete, structured, production-grade HTML lessons
     * plus published FormationChapter and FormationLesson entries for the learning player.
     *
     * Special depth is provided for CI/CD (Pest 4 + GitHub Actions), Deployment & Docker,
     * Laravel, Filament 5, API REST, Security, Livewire 4, Tailwind CSS 4, MySQL, React/Inertia, and Git.
     */
    public function run(): void
    {
        $catalog = $this->deepCatalog();
        $formations = Formation::query()
            ->with(['modules.projects'])
            ->get()
            ->keyBy('slug');

        $enrichedModules = 0;
        $seededChapters = 0;
        $seededLessons = 0;

        foreach ($formations as $formationSlug => $formation) {
            if ($formation->delivery_mode === 'in_person' || $formationSlug === 'formation-complete-sql-mysql-8') {
                continue;
            }

            if ($formation->modules->isEmpty()) {
                continue;
            }

            DB::transaction(function () use ($formation, $formationSlug, $catalog, &$enrichedModules, &$seededChapters, &$seededLessons): void {
                foreach ($formation->modules->sortBy('sort_order') as $moduleIndex => $module) {
                    $moduleShortSlug = Str::startsWith((string) $module->slug, $formationSlug.'-')
                        ? Str::after((string) $module->slug, $formationSlug.'-')
                        : (string) $module->slug;

                    $deepModule = $catalog[$formationSlug][$moduleShortSlug] ?? null;

                    if ($deepModule !== null) {
                        $html = $deepModule['html'];
                        $lessons = $deepModule['lessons'];
                    } else {
                        $built = $this->buildStructuredModuleContent($formation, $module);
                        $html = $built['html'];
                        $lessons = $built['lessons'];
                    }

                    $module->forceFill(['description' => $html])->save();
                    $enrichedModules++;

                    $chapter = FormationChapter::query()->updateOrCreate(
                        [
                            'formation_id' => $formation->getKey(),
                            'formation_module_id' => $module->getKey(),
                            'sort_order' => $moduleIndex + 1,
                        ],
                        [
                            'title' => $module->title,
                            'description' => $deepModule['chapter_summary'] ?? $this->chapterSummary($module),
                            'is_published' => true,
                        ],
                    );
                    $seededChapters++;

                    foreach ($lessons as $lessonIndex => $lessonData) {
                        $lessonSlug = Str::slug($lessonData['slug'] !== '' ? $lessonData['slug'] : $lessonData['title']);

                        FormationLesson::query()->updateOrCreate(
                            [
                                'formation_chapter_id' => $chapter->getKey(),
                                'slug' => $lessonSlug,
                            ],
                            [
                                'formation_module_id' => $module->getKey(),
                                'title' => Str::limit($lessonData['title'], 180, ''),
                                'summary' => $lessonData['summary'],
                                'content' => $lessonData['content'],
                                'duration_seconds' => $lessonData['duration_seconds'],
                                'is_preview' => $moduleIndex === 0 && $lessonIndex === 0 && ! $module->is_paid,
                                'is_published' => true,
                                'sort_order' => $lessonIndex + 1,
                            ],
                        );
                        $seededLessons++;
                    }
                }
            });
        }

        $this->command?->info("{$enrichedModules} modules, {$seededChapters} chapitres et {$seededLessons} leçons ont été enrichis avec du contenu complet.");
    }

    /**
     * Deep, handcrafted technical curricula prioritizing CI/CD, Deployment, Laravel, Filament 5,
     * API REST, Security, Livewire 4, Tailwind CSS 4, MySQL, React/Inertia, and Git.
     *
     * @return array<string, array<string, array{
     *     chapter_summary: string,
     *     html: string,
     *     lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>
     * }>>
     */
    private function deepCatalog(): array
    {
        return [
            'tests-pest-ci-cd-laravel' => $this->cicdCurriculum(),
            'deploiement-applications-web' => $this->deploymentCurriculum(),
            'laravel-applications-metier' => $this->laravelCurriculum(),
            'filament-backoffice-metier' => $this->filamentCurriculum(),
            'api-rest-laravel-securisee' => $this->apiCurriculum(),
            'cybersecurite-applications-web' => $this->securityCurriculum(),
            'livewire-applications-reactives' => $this->livewireCurriculum(),
            'mysql-modelisation-performance' => $this->mysqlCurriculum(),
            'interfaces-accessibles-tailwind' => $this->tailwindCurriculum(),
            'react-inertia-applications-modernes' => $this->reactInertiaCurriculum(),
            'git-collaboration-versionnement' => $this->gitCurriculum(),
            'algorithmique-structures-donnees' => $this->algorithmiqueCurriculum(),
            'uml-modelisation-systemes' => $this->umlCurriculum(),
            'analyse-donnees-pratique' => $this->dataAnalysisCurriculum(),
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function cicdCurriculum(): array
    {
        return [
            'strategie-tests' => [
                'chapter_summary' => 'Cartographier les risques métier, choisir la bonne pyramide de tests et isoler chaque scénario.',
                'html' => <<<'HTML'
<h2>Pourquoi une stratégie de tests pilotée par le risque ?</h2>
<p>Un objectif de « 100 % de couverture » aveugle coûte cher en maintenance et rassure faussement. En production, une stratégie de tests efficace protège d’abord les parcours dont l’échec aurait un impact financier, juridique ou sécurité : authentification, droits d’accès, paiements, inscriptions, calculs métier et intégrations externes.</p>
<h3>La pyramide pragmatique dans Laravel</h3>
<ul>
<li><strong>Tests unitaires (Pest)</strong> : règles de calcul pures, objets valeur, formatage, parseurs, sans base de données ni HTTP. Exécution en quelques millisecondes.</li>
<li><strong>Tests fonctionnels (Feature)</strong> : cœur de la valeur dans Laravel. Ils vérifient routes, middleware, policies, validation, Eloquent, événements, jobs et réponses HTTP/Livewire.</li>
<li><strong>Tests d’architecture (`arch()`)</strong> : conventions d’équipe automatisées (typage strict, interdiction de `dd()`/`dump()`, séparation des couches).</li>
</ul>
<h2>Isoler l’état entre chaque scénario</h2>
<p>Chaque test doit être indépendant de son ordre d’exécution. Utilisez <code>RefreshDatabase</code> sur une base isolée (SQLite en mémoire ou MySQL dédiée en CI), générez des données minimales avec des <strong>Factories</strong> et neutralisez les dépendances externes avec <code>Http::fake()</code>, <code>Mail::fake()</code>, <code>Queue::fake()</code> et <code>Notification::fake()</code>.</p>
<pre><code>&lt;?php

use App\Models\User;
use App\Models\Formation;

it('empêche un apprenant de supprimer une formation', function (): void {
    $learner = User::factory()->create();
    $formation = Formation::factory()->create();

    $this->actingAs($learner)
        ->delete(route('formations.destroy', $formation))
        ->assertForbidden();

    $this->assertModelExists($formation);
});</code></pre>
<h2>Construire votre matrice risque → preuve</h2>
<p>Avant d’écrire un test, listez pour chaque module critique :</p>
<ul>
<li><strong>Acteur</strong> (invité, apprenant, formateur, administrateur) ;</li>
<li><strong>Action</strong> (lecture, création, modification, transition de statut, export) ;</li>
<li><strong>Cas nominal</strong> et <strong>cas limites</strong> (champ vide, doublon, accès à la ressource d’autrui, token expiré) ;</li>
<li><strong>Assertion finale</strong> (statut HTTP, redirection, état en base, notification ou job en file).</li>
</ul>
<blockquote>Une suite de tests utile est celle qui échoue exactement quand une règle métier se casse — et jamais parce qu’une couleur de bouton a changé.</blockquote>
<h2>Exercice guidé</h2>
<p>Rédigez une matrice de risques de 10 lignes pour un portail de formations (inscription gratuite, achat d’un module payant, passage du test d’admission, remise de projet). Associez chaque ligne au type de test Pest adapté et aux fakes nécessaires.</p>
HTML,
                'lessons' => [
                    $this->lesson('pyramide-tests-laravel', 'Choisir entre test unitaire, feature et arch', 'Distinguer rapidement le bon niveau de test selon le risque métier.', '<h3>Critère de décision simple</h3><p>Si la règle dépend uniquement de valeurs en mémoire, écrivez un test unitaire. Si elle traverse le routage, la validation, une policy ou Eloquent, écrivez un test Feature.</p><ul><li>Moins de mocks fragiles</li><li>Meilleure détection des bugs d’intégration réelle</li><li>Refactorings internes sûrs</li></ul>', 720),
                    $this->lesson('factories-isolation-fakes', 'Factories, RefreshDatabase et fakes Laravel', 'Garantir des tests rapides, déterministes et sans effets de bord.', '<h3>Règle d’or de l’isolation</h3><p>Aucun test ne doit contacter un serveur SMTP, une passerelle de paiement ou une API tierce réelle. Utilisez systématiquement <code>Mail::fake()</code>, <code>Queue::fake()</code>, <code>Http::fake()</code> et <code>Storage::fake()</code>.</p>', 840),
                    $this->lesson('matrice-risques-metier', 'Élaborer une matrice risque → preuve', 'Prioriser les scénarios critiques avant de coder les assertions.', '<h3>De la règle au test</h3><p>Pour chaque règle métier, écrivez trois cas : succès nominal, erreur de validation et refus d’autorisation. Vous couvrirez 90 % des régressions réelles dès la première itération.</p>', 600),
                ],
            ],
            'tests-feature-livewire' => [
                'chapter_summary' => 'Tester les formulaires, composants Livewire 4, notifications en file et parcours HTTP avec Pest 4.',
                'html' => <<<'HTML'
<h2>Tester les endpoints HTTP et formulaires</h2>
<p>Dans Pest 4, un test Feature simule une requête réelle contre votre application Laravel. Testez systématiquement le succès, la persistance en base, les effets secondaires (e-mails/jobs en file) et les erreurs de validation.</p>
<pre><code>use App\Mail\ContactFormSubmitted;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

it('enregistre la demande et place les notifications en file', function (): void {
    Mail::fake();

    Livewire::test('pages::site.contact')
        ->set('nomComplet', 'Aline Kabasele')
        ->set('email', 'aline@exemple.cd')
        ->set('sujet', 'Demande de devis')
        ->set('message', 'Nous souhaitons déployer un back-office métier.')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true);

    Mail::assertQueued(ContactFormSubmitted::class);
    $this->assertDatabaseHas('contacts', ['email' => 'aline@exemple.cd']);
});</code></pre>
<h2>Tester les composants Livewire en profondeur</h2>
<p>Avec <code>Livewire::test()</code>, vous pouvez piloter les propriétés réactives, appeler directement les actions serveur, vérifier les événements émis (<code>assertDispatched</code>), les redirections (<code>assertRedirect</code>) et les erreurs ciblées (<code>assertHasErrors(['email' => 'required'])</code>).</p>
<h3>Datasets Pest pour couvrir plus de cas sans duplication</h3>
<pre><code>it('refuse les adresses e-mail invalides', function (string $badEmail): void {
    Livewire::test('pages::site.contact')
        ->set('email', $badEmail)
        ->call('submit')
        ->assertHasErrors(['email']);
})->with(['', 'sans-arobase', 'test@', '@domaine.cd']);</code></pre>
<h2>Pièges fréquents à éviter</h2>
<ul>
<li>Ne désactivez jamais les middleware CSRF ou d’autorisation pour « faire passer » un test.</li>
<li>Évitez les assertions sur des phrases de mise en forme cosmétiques ; privilégiez l’état observable et la base de données.</li>
<li>Testez le refus d’un invité <em>et</em> celui d’un utilisateur connecté sans le bon rôle.</li>
</ul>
<h2>Exercice guidé</h2>
<p>Écrivez une suite Pest complète pour le parcours d’inscription à une formation : inscription gratuite réussie, refus de doublon, blocage si le test d’admission n’est pas réussi, et mise en file de la notification de confirmation.</p>
HTML,
                'lessons' => [
                    $this->lesson('tests-livewire-actions', 'Piloter les actions et états Livewire avec Pest', 'Tester saisie, validation temps réel, soumission et erreurs.', '<h3>Workflow recommandé</h3><p>Arrange (utilisateur + factory), Act (<code>Livewire::test()-&gt;set()-&gt;call()</code>), Assert (<code>assertHasNoErrors</code>, <code>assertSet</code>, <code>assertDatabaseHas</code>).</p>', 900),
                    $this->lesson('datasets-et-fakes-queues', 'Datasets Pest et vérification des jobs en file', 'Factoriser les cas invalides et contrôler les effets asynchrones.', '<h3>Vérifier sans attendre</h3><p>Préférez <code>Queue::assertPushed()</code> et <code>Mail::assertQueued()</code> pour vérifier les contrats asynchrones de manière instantanée.</p>', 780),
                ],
            ],
            'regressions-securite' => [
                'chapter_summary' => 'Transformer les vulnérabilités OWASP (IDOR, élévation de privilèges, uploads, XSS) en tests permanents.',
                'html' => <<<'HTML'
<h2>Transformer la sécurité en tests de non-régression</h2>
<p>Un contrôle de sécurité qui n’est pas testé finit tôt ou tard par disparaître lors d’une refonte. Intégrez des scénarios hostiles permanents dans votre suite Pest pour bloquer les régressions avant la fusion.</p>
<h3>1. Tester l’isolation horizontale (IDOR)</h3>
<p>Créez deux utilisateurs distincts : <code>$alice</code> possède une ressource, <code>$bob</code> tente de la lire, la modifier ou la supprimer. Vérifiez à la fois le code HTTP (<code>403</code>/<code>404</code>) et l’absence de modification en base.</p>
<pre><code>it('interdit à un apprenant de lire la soumission d’un autre compte', function (): void {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $submission = UserProjectSubmission::factory()->for($alice)->create();

    $this->actingAs($bob)
        ->get(route('submissions.show', $submission))
        ->assertForbidden();
});</code></pre>
<h3>2. Valider les téléversements de fichiers</h3>
<p>Utilisez <code>Storage::fake('private')</code> et <code>UploadedFile::fake()</code> pour vérifier le rejet des extensions interdites, des fichiers surdimensionnés et des faux fichiers MIME (ex. un script renommé en <code>.pdf</code>).</p>
<h3>3. Empêcher l’injection XSS et les redirections ouvertes</h3>
<ul>
<li>Injectez un payload <code>&lt;script&gt;alert(1)&lt;/script&gt;</code> dans un champ commentaire et vérifiez avec <code>assertDontSee(..., false)</code> qu’il est strictement échappé.</li>
<li>Testez les paramètres de redirection (<code>?redirect=https://evil.example</code>) et imposez une validation stricte d’URL interne.</li>
</ul>
<h2>Exercice guidé</h2>
<p>Ajoutez 4 tests de sécurité permanents : refus d’accès croisé sur une ressource privée, blocage d’élévation de privilège (mass assignment d’un champ <code>is_admin</code> ou <code>role</code>), rejet d’un upload exécutable et échappement HTML sur un commentaire.</p>
HTML,
                'lessons' => [
                    $this->lesson('tests-idor-rbac', 'Bloquer les failles IDOR et d’élévation de privilèges', 'Écrire des assertions fiables sur l’isolation des comptes et des rôles.', '<h3>Double vérification</h3><p>Assurez-vous toujours que la réponse HTTP est un refus <em>et</em> que l’enregistrement en base est resté inchangé.</p>', 840),
                    $this->lesson('tests-uploads-xss', 'Sécuriser uploads, redirections et rendu Blade', 'Simuler des fichiers dangereux et vérifier l’échappement HTML.', '<h3>Rendu sûr</h3><p>Testez systématiquement les champs saisis par les utilisateurs finaux avec un payload HTML/JS bénin pour vérifier qu’il reste neutralisé.</p>', 780),
                ],
            ],
            'pipeline-qualite' => [
                'chapter_summary' => 'Concevoir un pipeline GitHub Actions complet : Composer, NPM, Pint, Larastan, Pest 4 et rapport d’échec clair.',
                'html' => <<<'HTML'
<h2>Anatomie d’un pipeline CI Laravel professionnel</h2>
<p>Un pipeline d’intégration continue (CI) exécute automatiquement un ensemble de garde-fous déterministes à chaque <em>push</em> et chaque <em>Pull Request</em>. Si une seule porte échoue, la fusion vers <code>main</code> est bloquée.</p>
<h3>Les 4 portes qualité essentielles</h3>
<ol>
<li><strong>Style &amp; cohérence PHP</strong> : <code>vendor/bin/pint --test</code></li>
<li><strong>Analyse statique</strong> : <code>vendor/bin/phpstan analyse --memory-limit=1G</code> (Larastan)</li>
<li><strong>Tests automatisés</strong> : <code>php artisan test --compact --parallel</code> (Pest 4)</li>
<li><strong>Build front-end</strong> : <code>npm ci &amp;&amp; npm run build</code> (Vite + Tailwind CSS 4)</li>
</ol>
<h2>Exemple complet : <code>.github/workflows/ci.yml</code></h2>
<pre><code>name: CI Laravel

on:
  push:
    branches: [main, develop]
  pull_request:
    branches: [main, develop]

concurrency:
  group: ${{ github.workflow }}-${{ github.ref }}
  cancel-in-progress: true

jobs:
  quality:
    runs-on: ubuntu-latest
    timeout-minutes: 15

    steps:
      - name: Checkout du dépôt
        uses: actions/checkout@v4

      - name: Installer PHP 8.4
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'
          extensions: mbstring, intl, pdo_sqlite, pdo_mysql, bcmath, gd, zip
          coverage: none

      - name: Installer Node.js 22
        uses: actions/setup-node@v4
        with:
          node-version: '22'
          cache: 'npm'

      - name: Cache Composer
        uses: actions/cache@v4
        with:
          path: vendor
          key: composer-${{ hashFiles('**/composer.lock') }}

      - name: Installer les dépendances PHP
        run: composer install --prefer-dist --no-interaction --no-progress

      - name: Préparer l’environnement de test
        run: |
          cp .env.example .env
          php artisan key:generate

      - name: Vérifier le style (Pint)
        run: vendor/bin/pint --test

      - name: Analyse statique (Larastan)
        run: vendor/bin/phpstan analyse --memory-limit=1G

      - name: Exécuter les tests (Pest)
        run: php artisan test --compact
        env:
          DB_CONNECTION: sqlite
          DB_DATABASE: ':memory:'

      - name: Compiler les assets (Vite)
        run: |
          npm ci
          npm run build</code></pre>
<h2>Bonnes pratiques de CI rapide et fiable</h2>
<ul>
<li>Activez <code>concurrency.cancel-in-progress</code> pour éviter d’empiler des builds obsolètes sur une même branche.</li>
<li>Ne masquez jamais un échec avec <code>continue-on-error: true</code> sur les étapes obligatoires.</li>
<li>Pour une application utilisant des fonctionnalités spécifiques à MySQL 8 (JSON, CTE, index full-text), ajoutez un <code>service</code> MySQL 8.4 dans le workflow afin de tester au plus près de la production.</li>
<li>Activez la protection de branche GitHub : aucune fusion tant que le job <code>quality</code> n’est pas vert.</li>
</ul>
<h2>Exercice guidé</h2>
<p>Créez un workflow GitHub Actions complet avec cache Composer/NPM, vérification Pint, Larastan, Pest 4 et compilation Vite. Provoquez volontairement une erreur de formatage puis un échec de test sur une branche dédiée pour prouver que la CI bloque bien la Pull Request.</p>
HTML,
                'lessons' => [
                    $this->lesson('portes-qualite-ci', 'Concevoir les 4 portes qualité (Pint, Larastan, Pest, Vite)', 'Assembler un pipeline strict qui bloque toute régression avant fusion.', '<h3>Ordre optimal</h3><p>Placez toujours les vérifications les plus rapides en premier (Pint puis Larastan), suivies des tests Pest et du build Vite pour obtenir un retour d’erreur en moins d’une minute.</p>', 960),
                    $this->lesson('workflow-github-actions-complet', 'Écrire et optimiser le YAML GitHub Actions', 'Utiliser caches, concurrence, timeouts et services MySQL 8.', '<h3>Performance CI</h3><p>Le cache Composer indexé sur <code>composer.lock</code> et le cache NPM réduisent souvent la durée totale du pipeline de 40 % à 60 %.</p>', 1080),
                    $this->lesson('protection-branches-secrets', 'Protéger main et sécuriser les secrets de CI', 'Configurer les règles de revue, checks requis et variables d’environnement.', '<h3>Gouvernance</h3><p>Activez les <em>branch protection rules</em> pour imposer au moins une revue et le succès de la CI avant toute fusion dans <code>main</code>.</p>', 720),
                ],
            ],
            'livraison-retour-arriere' => [
                'chapter_summary' => 'Exécuter un déploiement reproductible, des migrations sans coupure (expand/contract) et un rollback documenté.',
                'html' => <<<'HTML'
<h2>Déployer sans coupure : le modèle Expand / Contract</h2>
<p>Renommer ou supprimer une colonne SQL encore lue par la version active de votre application déclenche immédiatement des erreurs 500 pendant le déploiement. Utilisez une stratégie en <strong>trois livraisons compatibles</strong> :</p>
<ol>
<li><strong>Expand</strong> : ajoutez la nouvelle colonne (nullable) et écrivez dans les deux colonnes si nécessaire.</li>
<li><strong>Migrate</strong> : backfill des données historiques par lots (chunked job), puis bascule de la lecture vers la nouvelle colonne.</li>
<li><strong>Contract</strong> : une fois l’ancien code complètement retiré de tous les nœuds, supprimez l’ancienne colonne dans une livraison ultérieure.</li>
</ol>
<h2>Séquence type d’un déploiement Laravel</h2>
<pre><code>set -euo pipefail

# 1. Sauvegarde pré-déploiement vérifiée
php artisan app:backup-snapshot

# 2. Installation déterministe des dépendances
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci &amp;&amp; npm run build

# 3. Migration compatible et caches de production
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 4. Redémarrage propre des workers de file d’attente
php artisan queue:restart</code></pre>
<h2>Runbook de retour arrière (Rollback)</h2>
<ul>
<li>Conservez les <strong>5 dernières releases</strong> versionnées sur le serveur (ou images Docker taguées par SHA Git).</li>
<li>En cas d’anomalie critique, basculez d’abord le lien symbolique (ou l’image) vers la release précédente saine.</li>
<li>Relancez <code>php artisan queue:restart</code> et videz les caches si la configuration a changé.</li>
<li>Ne lancez <code>migrate:rollback</code> en production que si la migration est prouvée non destructive et réversible.</li>
</ul>
<h2>Critères de santé post-déploiement</h2>
<p>Après chaque mise en ligne, vérifiez automatiquement : endpoint <code>/up</code> (HTTP 200), page d’accueil, connexion utilisateur, absence d’erreurs critiques dans <code>storage/logs</code> et traitement effectif d’un job de file d’attente.</p>
<blockquote>La meilleure assurance en production n’est pas d’espérer zéro incident, mais de savoir revenir à un état sain en moins de deux minutes.</blockquote>
<h2>Exercice guidé</h2>
<p>Rédigez le runbook complet de déploiement et de rollback pour votre application Laravel : prérequis, sauvegarde, séquence de commandes, vérifications post-déploiement, seuil de décision de rollback et procédure exacte de retour en arrière.</p>
HTML,
                'lessons' => [
                    $this->lesson('expand-contract-migrations', 'Migrations sans coupure (Expand / Contract)', 'Évoluer un schéma en production sans casser les versions actives.', '<h3>Règle d’or</h3><p>Une migration déployée doit toujours rester compatible avec le code <em>N-1</em> encore en cours d’exécution pendant la bascule.</p>', 900),
                    $this->lesson('runbook-deploiement-rollback', 'Rédiger un runbook de déploiement et rollback fiable', 'Standardiser releases versionnées, health checks et bascule arrière.', '<h3>Checklist rapide</h3><p>Sauvegarde datée, tag Git immuable, caches chauds, redémarrage des workers, et test de santé HTTP <code>/up</code>.</p>', 960),
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function deploymentCurriculum(): array
    {
        return [
            'environnements-configuration' => [
                'chapter_summary' => 'Séparer code, configuration et secrets entre local, staging et production.',
                'html' => <<<'HTML'
<h2>Séparer strictement le code de la configuration</h2>
<p>Une même image ou un même dépôt Git doit pouvoir tourner en local, en préproduction et en production sans modifier le code source. Seules les variables d’environnement changent.</p>
<h3>Paramètres critiques en production</h3>
<pre><code>APP_ENV=production
APP_DEBUG=false
APP_URL=https://votre-domaine.com

SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
LOG_LEVEL=warning
QUEUE_CONNECTION=redis</code></pre>
<h2>Hygiène des secrets</h2>
<ul>
<li>Ne versionnez jamais <code>.env</code>, clés privées SSH, certificats ni dumps SQL contenant des données réelles.</li>
<li>Maintenez un <code>.env.example</code> à jour avec des valeurs fictives explicites.</li>
<li>Utilisez des identifiants uniques par environnement : un incident en staging ne doit jamais affecter la production.</li>
</ul>
<h2>Exercice guidé</h2>
<p>Auditez votre fichier <code>.env.example</code>, listez les variables obligatoires au démarrage et vérifiez qu’aucun appel <code>env()</code> n’est placé hors des fichiers <code>config/*.php</code> (sinon <code>config:cache</code> casse la lecture).</p>
HTML,
                'lessons' => [
                    $this->lesson('config-vs-env', 'Pourquoi ne jamais appeler env() hors de config/', 'Comprendre le fonctionnement de config:cache en production.', '<h3>Piège classique</h3><p>Une fois <code>php artisan config:cache</code> exécuté, la fonction <code>env()</code> retourne <code>null</code> dans les contrôleurs et services. Passez toujours par <code>config(\'...\')</code>.</p>', 660),
                    $this->lesson('gestion-secrets-prod', 'Sécuriser les secrets et préparer .env.example', 'Mettre en place des secrets uniques et un fichier modèle documenté.', '<h3>Rotation des clés</h3><p>Documentez la procédure de rotation des clés API, mots de passe SMTP et tokens tiers sans interruption de service.</p>', 720),
                ],
            ],
            'serveur-domaine-https' => [
                'chapter_summary' => 'Relier DNS, Nginx, PHP-FPM, permissions système et certificats HTTPS automatisés.',
                'html' => <<<'HTML'
<h2>De la requête DNS jusqu’à PHP-FPM</h2>
<p>Configurez les enregistrements DNS <code>A</code> (IPv4) / <code>AAAA</code> (IPv6) vers votre serveur, puis activez un certificat TLS automatique (Let’s Encrypt / Certbot ou proxy géré) avec redirection HTTP → HTTPS.</p>
<h3>Exemple de bloc Nginx minimal sécurisé</h3>
<pre><code>server {
    listen 443 ssl http2;
    server_name exemple.com;
    root /var/www/app/current/public;

    index index.php;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}</code></pre>
<h2>Vérifier les permissions</h2>
<p>Le répertoire racine web pointe <strong>exclusivement</strong> vers <code>public/</code>. Seuls <code>storage/</code> et <code>bootstrap/cache/</code> doivent être accessibles en écriture par l’utilisateur du serveur web (<code>www-data</code>).</p>
HTML,
                'lessons' => [
                    $this->lesson('dns-et-tls', 'Configurer DNS et HTTPS automatique', 'Vérifier propagation DNS, renouvellement TLS et redirections.', '<h3>Contrôle TLS</h3><p>Validez la redirection 301 HTTP → HTTPS et le renouvellement automatique via <code>certbot renew --dry-run</code>.</p>', 780),
                    $this->lesson('nginx-php-fpm-securise', 'Durcir Nginx et les permissions Laravel', 'Exposer uniquement /public et bloquer les fichiers sensibles.', '<h3>Sécurité web</h3><p>Testez l’accès à <code>/.env</code> et <code>/.git/config</code> : le serveur doit impérativement répondre 403 ou 404.</p>', 840),
                ],
            ],
            'pipeline-livraison' => [
                'chapter_summary' => 'Conteneuriser avec Docker, automatiser le build Vite et orchestrer les workers Supervisor.',
                'html' => <<<'HTML'
<h2>Docker Compose reproductible pour Laravel</h2>
<p>Un fichier <code>compose.yml</code> clair réunit l’application PHP 8.4, la base MySQL 8, Redis (cache &amp; queues) et un worker dédié.</p>
<pre><code>services:
  app:
    build: .
    env_file: .env
    depends_on: [mysql, redis]
  queue:
    build: .
    command: php artisan queue:work --sleep=3 --tries=3 --max-time=3600
    restart: unless-stopped
  mysql:
    image: mysql:8.4
    volumes: [mysql_data:/var/lib/mysql]
  redis:
    image: redis:7-alpine

volumes:
  mysql_data:</code></pre>
<h2>Orchestrer le scheduler et les queues</h2>
<p>Configurez une unique entrée cron qui lance <code>php artisan schedule:run</code> chaque minute, et utilisez Supervisor (ou un conteneur dédié) pour maintenir vos workers <code>queue:work</code> actifs avec redémarrage automatique après chaque déploiement via <code>queue:restart</code>.</p>
HTML,
                'lessons' => [
                    $this->lesson('docker-compose-laravel', 'Structurer Docker Compose pour app, queue, MySQL et Redis', 'Obtenir un environnement identique entre développeurs et serveur.', '<h3>Bon réflexe</h3><p>Épinglez toujours vos versions d’images (<code>mysql:8.4</code>, <code>redis:7-alpine</code>) au lieu d’utiliser <code>latest</code>.</p>', 900),
                    $this->lesson('supervisor-scheduler', 'Gérer Supervisor, cron et queue:restart', 'Maintenir les traitements asynchrones fiables en continu.', '<h3>Zéro job oublié</h3><p>Ajoutez <code>--max-time=3600</code> pour renouveler proprement les workers et éviter les fuites mémoire sur de longues périodes.</p>', 720),
                ],
            ],
            'surveillance-restauration' => [
                'chapter_summary' => 'Superviser la santé du service, centraliser les logs et tester la restauration de sauvegardes.',
                'html' => <<<'HTML'
<h2>Observer avant de subir</h2>
<p>Mettez en place trois niveaux de visibilité simples et actionnables :</p>
<ul>
<li><strong>Disponibilité</strong> : vérification régulière de <code>/up</code> et alerte e-mail/Slack si indisponible.</li>
<li><strong>Erreurs &amp; latence</strong> : journaux structurés (sans secrets ni données personnelles sensibles) et surveillance Laravel Pulse / Sentry.</li>
<li><strong>Files d’attente</strong> : alerte si la table <code>failed_jobs</code> grossit ou si la file prend du retard.</li>
</ul>
<h2>Règle 3-2-1 pour les sauvegardes</h2>
<p>Conservez <strong>3</strong> copies des données critiques, sur <strong>2</strong> supports distincts, dont <strong>1</strong> copie hors site (stockage objet chiffré). Planifiez un exercice trimestriel de <strong>restauration complète</strong> sur une base de contrôle pour prouver la validité des archives.</p>
HTML,
                'lessons' => [
                    $this->lesson('monitoring-logs-pulse', 'Superviser santé HTTP, logs et failed_jobs', 'Détecter les pannes silencieuses avant les utilisateurs.', '<h3>Indicateurs clés</h3><p>Surveillez taux d’erreur 5xx, espace disque, mémoire, temps de réponse p95 et nombre de jobs échoués.</p>', 780),
                    $this->lesson('sauvegarde-restauration-321', 'Appliquer la règle 3-2-1 et tester la restauration', 'Transformer vos sauvegardes en garantie réelle de reprise.', '<h3>Preuve de reprise</h3><p>Documentez la durée réelle de restauration (RTO) et l’ancienneté maximale de perte acceptable (RPO).</p>', 720),
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function laravelCurriculum(): array
    {
        return [
            'cadrage-domaine' => [
                'chapter_summary' => 'Transformer un besoin flou en acteurs, règles métier, transitions d’état et critères d’acceptation.',
                'html' => <<<'HTML'
<h2>Partir des scénarios métier, pas des tables SQL</h2>
<p>Un projet Laravel dérape rarement à cause du framework : il dérape quand les règles métier restent implicites. Avant d’écrire la moindre migration, formalisez les acteurs, leurs objectifs, leurs droits et les transitions d’état autorisées.</p>
<h3>Format efficace d’un critère d’acceptation</h3>
<ul>
<li><strong>Étant donné</strong> un apprenant inscrit dont le test d’admission est réussi ;</li>
<li><strong>Quand</strong> il ouvre le module payant sans achat préalable ;</li>
<li><strong>Alors</strong> l’accès au contenu est refusé et une proposition d’achat lui est présentée.</li>
</ul>
<h2>Exercice guidé</h2>
<p>Listez les 5 statuts d’une demande de support (<code>nouvelle</code>, <code>en_examen</code>, <code>repondue</code>, <code>cloturee</code>, <code>spam</code>), précisez qui peut déclencher chaque transition et écrivez les cas interdits.</p>
HTML,
                'lessons' => [
                    $this->lesson('acteurs-et-transitions', 'Identifier acteurs, permissions et états métier', 'Éviter les ambiguïtés avant de modéliser la base.', '<h3>Diagramme d’états</h3><p>Chaque statut doit préciser ses transitions entrantes, sortantes et le rôle habilité à les exécuter.</p>', 720),
                    $this->lesson('criteres-acceptation', 'Rédiger des critères d’acceptation testables', 'Relier directement le cadrage aux futurs tests Pest.', '<h3>Clarté</h3><p>Un bon critère est observable et binaire : il passe ou il échoue sans interprétation.</p>', 600),
                ],
            ],
            'modele-domaine' => [
                'chapter_summary' => 'Concevoir migrations, clés étrangères, modèles Eloquent, enums et Actions métier.',
                'html' => <<<'HTML'
<h2>Modéliser des invariants fiables</h2>
<p>Utilisez Eloquent pour exprimer clairement les relations (<code>belongsTo</code>, <code>hasMany</code>, <code>belongsToMany</code>) et appuyez-vous sur les contraintes SQL (<code>foreignUuid</code>, <code>unique</code>, <code>index</code>) pour empêcher toute incohérence même hors de l’interface.</p>
<pre><code>Schema::create('module_purchases', function (Blueprint $table): void {
    $table->uuid('id')->primary();
    $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
    $table->foreignUuid('formation_module_id')->constrained()->cascadeOnDelete();
    $table->decimal('amount', 10, 2);
    $table->string('status', 32)->default('pending');
    $table->timestamps();

    $table->unique(['user_id', 'formation_module_id']);
});</code></pre>
<h2>Centraliser la logique dans des Actions</h2>
<p>Placez chaque opération métier multi-étapes dans une classe <code>App\Actions\...</code> exécutée dans <code>DB::transaction()</code> afin de garantir l’atomicité.</p>
HTML,
                'lessons' => [
                    $this->lesson('migrations-contraintes', 'Migrations robustes et contraintes d’intégrité', 'Garantir la validité des données au niveau du moteur SQL.', '<h3>Invariants</h3><p>Ajoutez toujours un index unique composite lorsque la règle interdit les doublons par couple (ex. utilisateur + module).</p>', 840),
                    $this->lesson('actions-transactions', 'Encapsuler les règles métier dans des Actions', 'Partager une seule source de vérité entre HTTP, Livewire et Filament.', '<h3>Réutilisabilité</h3><p>Une Action ne dépend ni d’une requête HTTP ni d’un état de composant Livewire.</p>', 780),
                ],
            ],
            'interfaces-livewire' => [
                'chapter_summary' => 'Construire des écrans réactifs, accessibles et validés côté serveur avec Livewire 4.',
                'html' => <<<'HTML'
<h2>Réactivité sobre et validation serveur</h2>
<p>Gardez un état public minimal dans vos composants Livewire 4. Protégez les identifiants sensibles avec <code>#[Locked]</code>, utilisez <code>#[Computed]</code> pour les requêtes dérivées et validez toujours dans l’action avant écriture.</p>
<pre><code>#[Locked]
public string $requestId;

#[Validate('required|string|min:10|max:2000')]
public string $reply = '';</code></pre>
<h2>Soigner les états UX</h2>
<p>Prévoyez systématiquement un état <strong>chargement</strong> (<code>wire:loading</code>), un état <strong>vide</strong> explicatif, des messages d’erreur associés aux champs et une navigation clavier complète.</p>
HTML,
                'lessons' => [
                    $this->lesson('etat-minimal-locked', 'Maîtriser l’état public, #[Locked] et #[Computed]', 'Rendre vos composants rapides et résistants aux altérations.', '<h3>Sécurité Livewire</h3><p>Tout ce qui est public sans <code>#[Locked]</code> peut être modifié par l’utilisateur avant un appel serveur.</p>', 780),
                ],
            ],
            'droits-tests' => [
                'chapter_summary' => 'Appliquer Policies, scopes et tests Pest pour verrouiller les accès.',
                'html' => <<<'HTML'
<h2>Défense en profondeur avec les Policies</h2>
<p>Chaque lecture et mutation sensible appelle <code>$this->authorize('update', $model)</code> (ou <code>Gate::authorize</code>) avant toute exécution. Combinez les policies avec des scopes Eloquent explicites pour ne jamais exposer de données étrangères dans une liste.</p>
<pre><code>public function update(User $user, SupportRequest $request): bool
{
    return $user->hasRole('super_admin')
        || $request->user_id === $user->getKey();
}</code></pre>
<p>Validez chaque règle avec au moins deux tests Pest : l’accès autorisé et le refus d’un autre compte.</p>
HTML,
                'lessons' => [
                    $this->lesson('policies-et-scopes', 'Écrire des Policies et scopes Eloquent stricts', 'Protéger à la fois les écrans de liste et les actions unitaires.', '<h3>Isolation</h3><p>Pensez toujours aux endpoints de téléchargement, d’export et d’API qui pourraient contourner l’interface principale.</p>', 780),
                ],
            ],
            'livraison-application' => [
                'chapter_summary' => 'Préparer la configuration, les optimisations Eloquent, les files d’attente et la documentation.',
                'html' => <<<'HTML'
<h2>Checklist de mise en production Laravel</h2>
<ul>
<li>Contrôle <code>APP_DEBUG=false</code>, <code>APP_ENV=production</code> et HTTPS forcé.</li>
<li>Chasse aux requêtes N+1 via <code>Model::preventLazyLoading(! app()->isProduction())</code> en développement.</li>
<li>Configuration des workers de files d’attente et du planificateur cron.</li>
<li>README clair : installation, variables d’environnement, commandes de seed et procédure de déploiement.</li>
</ul>
HTML,
                'lessons' => [
                    $this->lesson('checklist-prod-laravel', 'Checklist finale avant ouverture en production', 'Vérifier performances, sécurité, files et documentation.', '<h3>Validation finale</h3><p>Testez le parcours complet dans un environnement proche de la production avant l’ouverture au public.</p>', 720),
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function filamentCurriculum(): array
    {
        return [
            'ressources-metier' => [
                'chapter_summary' => 'Organiser Resources, Schemas et Tables Filament 5 autour des opérations métier.',
                'html' => <<<'HTML'
<h2>Architecture propre d’une ressource Filament 5</h2>
<p>Séparez systématiquement la définition des formulaires (<code>Schemas/</code>), la configuration des tables (<code>Tables/</code>) et les pages (<code>Pages/</code>). Vos ressources restent courtes, lisibles et faciles à faire évoluer en équipe.</p>
<ul>
<li>Activez la recherche globale uniquement sur les colonnes indexées pertinentes.</li>
<li>Ajoutez des filtres orientés métier (statut, période, responsable, gratuit/payant).</li>
<li>Formatez les statuts via des badges sobres et cohérents (enum + label + couleur).</li>
</ul>
HTML,
                'lessons' => [
                    $this->lesson('structure-resource-f5', 'Découper Resource, Schema, Table et Pages dans Filament 5', 'Maintenir des panneaux propres à mesure que les modules grandissent.', '<h3>Maintenabilité</h3><p>Une ressource dédiée par entité métier limite les conflits Git et facilite les revues de code.</p>', 780),
                ],
            ],
            'workflows-acces' => [
                'chapter_summary' => 'Intégrer Filament Shield / Policies et protéger chaque action et transition.',
                'html' => <<<'HTML'
<h2>Sécuriser chaque action dans Filament</h2>
<p>Associez chaque ressource à une Policy Spatie/Shield. Sur les actions personnalisées (approuver, archiver, rembourser), vérifiez à la fois <code>->visible(...)</code> pour l’ergonomie et <code>->authorize(...)</code> / une vérification dans l’action pour la sécurité réelle.</p>
<p>Journalisez chaque transition sensible (qui, quand, ancien statut, nouveau statut, motif) pour garantir une traçabilité opérationnelle complète.</p>
HTML,
                'lessons' => [
                    $this->lesson('policies-actions-filament', 'Protéger ressources, actions et imports avec Shield', 'Ne jamais s’appuyer uniquement sur la visibilité CSS des boutons.', '<h3>Auditabilité</h3><p>Chaque action critique doit vérifier les permissions serveur et produire une trace exploitable.</p>', 840),
                ],
            ],
            'medias-contenu' => [
                'chapter_summary' => 'Configurer Spatie Media Library, conversions WebP et validation stricte des fichiers.',
                'html' => <<<'HTML'
<h2>Gérer images et documents en toute sécurité</h2>
<p>Limitez toujours les types MIME autorisés, la taille maximale et le nombre de fichiers. Privilégiez un disque privé pour les documents sensibles et générez des conversions WebP (<code>thumb</code>, <code>card</code>, <code>large</code>) pour garder des pages rapides.</p>
HTML,
                'lessons' => [
                    $this->lesson('medias-conversions-webp', 'Configurer Media Library et les conversions WebP', 'Optimiser le poids des images tout en sécurisant les uploads.', '<h3>Performance</h3><p>Utilisez les conversions adaptées à chaque emplacement (miniature en table, carte en grille, large en détail).</p>', 720),
                ],
            ],
            'indicateurs-equipe' => [
                'chapter_summary' => 'Construire des widgets statistiques et graphiques honnêtes, datés et rapides.',
                'html' => <<<'HTML'
<h2>Concevoir des indicateurs utiles à la décision</h2>
<p>Un bon widget précise toujours la <strong>période observée</strong>, la <strong>définition du calcul</strong> et reste exact même sur une base vide (division par zéro traitée). Privilégiez les requêtes agrégées SQL plutôt que de charger tous les modèles en mémoire PHP.</p>
HTML,
                'lessons' => [
                    $this->lesson('widgets-agregats-sql', 'Calculer des KPI fiables avec des agrégats SQL', 'Éviter les tableaux de bord lents ou trompeurs.', '<h3>Exactitude</h3><p>Testez toujours vos widgets avec 0 enregistrement, 1 enregistrement et plusieurs périodes consécutives.</p>', 720),
                ],
            ],
            'backoffice-production' => [
                'chapter_summary' => 'Optimiser les requêtes N+1, tester les ressources et préparer la passation aux administrateurs.',
                'html' => <<<'HTML'
<h2>Industrialiser votre back-office Filament 5</h2>
<p>Ajoutez le chargement anticipé via <code>modifyQueryUsing(fn ($query) => $query->with([...]))</code>, écrivez des tests Livewire sur les pages critiques (liste, création, refus de rôle) et préparez un guide court pour les équipes métier.</p>
HTML,
                'lessons' => [
                    $this->lesson('perf-tests-filament', 'Optimiser les tables et tester les parcours admin', 'Garantir rapidité et permissions solides en production.', '<h3>Vérification</h3><p>Mesurez le nombre de requêtes SQL par page de liste et vérifiez qu’il reste constant quel que soit le nombre de lignes.</p>', 720),
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function apiCurriculum(): array
    {
        return [
            'contrats-versioning' => [
                'chapter_summary' => 'Définir des endpoints prévisibles, versionnés (/api/v1) et documentés avec OpenAPI.',
                'html' => <<<'HTML'
<h2>Stabilité des contrats HTTP</h2>
<p>Versionnez vos routes dès le départ (<code>/api/v1/...</code>). Utilisez les verbes HTTP selon leur sémantique (<code>GET</code>, <code>POST</code>, <code>PATCH</code>, <code>DELETE</code>) et renvoyez des statuts précis (<code>200</code>, <code>201</code>, <code>204</code>, <code>401</code>, <code>403</code>, <code>404</code>, <code>422</code>).</p>
<pre><code>Route::prefix('v1')->group(function (): void {
    Route::apiResource('bookings', BookingController::class);
});</code></pre>
HTML,
                'lessons' => [
                    $this->lesson('design-rest-v1', 'Concevoir et versionner une API REST /api/v1', 'Définir ressources, verbes, statuts et format d’erreur cohérent.', '<h3>Contrat stable</h3><p>Ne cassez jamais un champ existant dans <code>v1</code> : introduisez <code>v2</code> ou un champ additionnel rétrocompatible.</p>', 720),
                ],
            ],
            'authentification-policies' => [
                'chapter_summary' => 'Sécuriser les accès avec Sanctum, capacités de tokens et Policies.',
                'html' => <<<'HTML'
<h2>Tokens Sanctum et principe du moindre privilège</h2>
<p>Limitez la durée de vie des tokens et attribuez-leur des capacités minimales (<code>bookings:read</code>, <code>bookings:create</code>). Un token valide ne remplace jamais la Policy qui vérifie que la réservation appartient au client appelant.</p>
HTML,
                'lessons' => [
                    $this->lesson('sanctum-abilities', 'Configurer Sanctum, expiration et capacités de tokens', 'Révoquer et borner les accès API par client.', '<h3>Sécurité API</h3><p>Testez systématiquement l’accès anonyme (401) et l’accès à la ressource d’un autre client (403).</p>', 780),
                ],
            ],
            'validation-pagination' => [
                'chapter_summary' => 'Valider avec Form Requests, formater via API Resources et borner la pagination.',
                'html' => <<<'HTML'
<h2>API Resources explicites et pagination bornée</h2>
<p>Ne retournez jamais un modèle Eloquent brut (risque de fuite de colonnes sensibles). Utilisez une <code>JsonResource</code> et plafonnez le paramètre <code>per_page</code> (ex. entre 1 et 100) ainsi que la liste des colonnes de tri autorisées.</p>
HTML,
                'lessons' => [
                    $this->lesson('api-resources-pagination', 'Maîtriser FormRequest, JsonResource et tri sécurisé', 'Exposer exactement les champs souhaités et borner les volumes.', '<h3>Protection</h3><p>Validez toute colonne de tri contre une liste blanche explicite (<code>in:created_at,title</code>).</p>', 720),
                ],
            ],
            'limitation-evenements' => [
                'chapter_summary' => 'Appliquer le rate limiting, vérifier la signature HMAC des webhooks et garantir l’idempotence.',
                'html' => <<<'HTML'
<h2>Webhooks signés et idempotence</h2>
<p>Un fournisseur de paiement ou de notification peut rejouer un même webhook plusieurs fois. Vérifiez la signature cryptographique (<code>hash_equals</code>), enregistrez l’<code>event_id</code> dans une colonne unique et traitez la commande dans une transaction pour garantir qu’elle ne s’exécute qu’une fois.</p>
HTML,
                'lessons' => [
                    $this->lesson('webhooks-hmac-idempotence', 'Vérifier les signatures HMAC et éviter les doublons', 'Rendre les intégrations externes fiables face aux retries réseau.', '<h3>Fiabilité</h3><p>Répondez rapidement 2xx après validation de la signature puis déléguez le traitement métier à un job en file.</p>', 840),
                ],
            ],
            'tests-api-documentation' => [
                'chapter_summary' => 'Couvrir succès, validation, pagination et refus d’accès avec Pest et synchroniser la doc.',
                'html' => <<<'HTML'
<h2>Tests de contrat API avec Pest</h2>
<p>Vérifiez le statut HTTP, la structure JSON (<code>assertJsonStructure</code>), les validations <code>422</code>, les refus <code>401</code>/<code>403</code> et l’absence de champs internes dans les réponses.</p>
HTML,
                'lessons' => [
                    $this->lesson('tests-contrat-json', 'Écrire des tests de contrat JSON complets', 'Garantir la compatibilité des clients web et mobile.', '<h3>Contrat</h3><p>Couplez chaque évolution d’endpoint à la mise à jour de ses tests et de sa documentation OpenAPI.</p>', 720),
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function securityCurriculum(): array
    {
        return [
            'actifs-menaces-modelisation' => [
                'chapter_summary' => 'Identifier les actifs sensibles, frontières de confiance et prioriser les menaces.',
                'html' => <<<'HTML'
<h2>Penser comme un défenseur avant d’écrire du code</h2>
<p>Listez ce qui a de la valeur (comptes, données personnelles, paiements, fichiers privés, clés API) et les frontières de confiance. Priorisez les risques selon leur <strong>probabilité</strong> et leur <strong>impact réel</strong>.</p>
HTML,
                'lessons' => [
                    $this->lesson('modelisation-stride', 'Cartographier actifs et menaces (méthode STRIDE)', 'Identifier tôt usurpation, falsification et élévation de privilèges.', '<h3>Méthode</h3><p>Consacrer 30 minutes à la modélisation avant de coder évite la majorité des défauts structurels.</p>', 780),
                ],
            ],
            'validation-sorties-web' => [
                'chapter_summary' => 'Prévenir SQLi, XSS, CSRF et valider strictement chaque entrée serveur.',
                'html' => <<<'HTML'
<h2>Les 4 protections de base côté serveur</h2>
<ul>
<li><strong>SQLi</strong> : uniquement des requêtes préparées / paramètres liés.</li>
<li><strong>XSS</strong> : échappement systématique (<code>{{ }}</code>) et politique CSP.</li>
<li><strong>CSRF</strong> : jetons synchronisés sur toutes les mutations d’état.</li>
<li><strong>Uploads</strong> : MIME réel, taille maximale, nom généré aléatoirement, stockage hors dossier public.</li>
</ul>
HTML,
                'lessons' => [
                    $this->lesson('owasp-formulaires-web', 'Protéger entrées, sorties et sessions', 'Appliquer des défenses vérifiables contre SQLi, XSS et CSRF.', '<h3>Règle d’or</h3><p>Considérez toute donnée venant du navigateur comme potentiellement manipulée.</p>', 840),
                ],
            ],
            'identites-secrets-donnees' => [
                'chapter_summary' => 'Hachage sécurisé, MFA/2FA, passkeys, rotation des secrets et minimisation des données.',
                'html' => <<<'HTML'
<h2>Protéger les identités et les secrets</h2>
<p>Hachez les mots de passe avec bcrypt ou Argon2id, activez la 2FA/passkeys sur les comptes privilégiés, appliquez le principe du moindre privilège et documentez la rotation périodique des clés API.</p>
HTML,
                'lessons' => [
                    $this->lesson('mfa-secrets-rgpd', 'Gérer MFA, moindre privilège et rotation de secrets', 'Réduire durablement la surface d’attaque d’une application.', '<h3>Minimisation</h3><p>Ne collectez que les données strictement nécessaires au service et définissez leur durée de conservation.</p>', 780),
                ],
            ],
            'journalisation-incidents' => [
                'chapter_summary' => 'Journaliser sans fuite de données, détecter et appliquer un plan de réponse à incident.',
                'html' => <<<'HTML'
<h2>Plan de réponse à incident en 4 temps</h2>
<ol>
<li><strong>Détecter &amp; trier</strong> : confirmer l’incident à partir des journaux intègres.</li>
<li><strong>Contenir</strong> : révoquer les clés exposées, bloquer le vecteur d’attaque, préserver les preuves.</li>
<li><strong>Corriger &amp; restaurer</strong> : déployer le correctif et vérifier l’intégrité des données.</li>
<li><strong>Capitaliser</strong> : rédiger un retour d’expérience sans blâme et ajouter un test de non-régression.</li>
</ol>
HTML,
                'lessons' => [
                    $this->lesson('playbook-incident', 'Exécuter un plan de réponse à incident', 'Réagir calmement, préserver les preuves et prévenir la récidive.', '<h3>Journaux sûrs</h3><p>Ne journalisez jamais de mots de passe, tokens, numéros de carte ou données sensibles brutes.</p>', 720),
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function livewireCurriculum(): array
    {
        return [
            'composants-etat' => [
                'chapter_summary' => 'Structurer des composants Livewire clairs avec un état minimal et prévisible.',
                'html' => <<<'HTML'
<h2>Garder un état minimal</h2>
<p>Stockez uniquement les paramètres sources (recherche, filtre, tri, page) en propriétés publiques et dérivez les listes via des propriétés <code>#[Computed]</code>. Vos payloads réseau restent minuscules et les bugs de désynchronisation disparaissent.</p>
HTML,
                'lessons' => [
                    $this->lesson('computed-etat-unique', 'Unifier l’état avec #[Computed] et wire:key', 'Éviter les copies incohérentes et les bugs de morphing DOM.', '<h3>Règle pratique</h3><p>Ne placez jamais de collections Eloquent géantes dans une propriété publique si un <code>#[Computed]</code> suffit.</p>', 720),
                ],
            ],
            'actions-validation' => [
                'chapter_summary' => 'Valider côté serveur, protéger les propriétés sensibles et autoriser chaque mutation.',
                'html' => <<<'HTML'
<h2>Sécuriser chaque action Livewire</h2>
<p>Utilisez <code>#[Locked]</code> sur tout identifiant ou rôle non éditable. Appelez <code>$this->validate()</code> et <code>$this->authorize()</code> au début de chaque action qui modifie la base de données.</p>
HTML,
                'lessons' => [
                    $this->lesson('validation-autorisation-lw', 'Valider et autoriser chaque action serveur', 'Traiter les actions Livewire comme de vrais endpoints HTTP.', '<h3>Défense</h3><p>Ne supposez jamais que le client a envoyé un identifiant ou un statut légitime.</p>', 720),
                ],
            ],
            'navigation-evenements' => [
                'chapter_summary' => 'Coordonner événements, pagination, filtres URL (#[Url]) et wire:navigate.',
                'html' => <<<'HTML'
<h2>Synchroniser l’expérience utilisateur</h2>
<p>Conservez l’état des filtres avec <code>#[Url]</code> pour des liens partageables, réinitialisez la page avec <code>$this->resetPage()</code> à chaque changement de recherche et préférez les événements ciblés entre composants frères.</p>
HTML,
                'lessons' => [
                    $this->lesson('url-pagination-events', 'Filtres partageables (#[Url]), pagination et événements', 'Offrir une navigation fluide et cohérente.', '<h3>Ergonomie</h3><p>N’oubliez pas d’appeler <code>resetPage()</code> quand un filtre change pour éviter les pages vides.</p>', 660),
                ],
            ],
            'tests-securite-livewire' => [
                'chapter_summary' => 'Tester actions, validations, états refusés et prévenir les requêtes excessives.',
                'html' => <<<'HTML'
<h2>Industrialiser la qualité Livewire</h2>
<p>Écrivez des tests Pest couvrant la saisie valide, les erreurs de validation, la pagination filtrée et les refus <code>403</code> sur les actions sensibles.</p>
HTML,
                'lessons' => [
                    $this->lesson('pest-livewire-complet', 'Tester un composant Livewire de bout en bout', 'Valider comportements réactifs et autorisations serveur.', '<h3>Confiance</h3><p>Chaque nouvelle action sensible devrait être livrée avec son test de refus d’accès.</p>', 720),
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function mysqlCurriculum(): array
    {
        return [
            'modele-relationnel' => [
                'chapter_summary' => 'Normaliser les entités, choisir clés primaires/étrangères et préserver l’historique.',
                'html' => '<h2>Modéliser sans redondance dangereuse</h2><p>Séparez les entités indépendantes (clients, produits, commandes, lignes) et figez toujours les valeurs historiques sur les transactions (prix de vente au moment de la commande).</p>',
                'lessons' => [$this->lesson('normalisation-pratique', 'Normaliser un schéma de commandes sans sur-ingénierie', 'Choisir cardinalités et données historiques à figer.', '<p>Visez une 3e forme normale pragmatique et documentez toute dénormalisation volontaire.</p>', 720)],
            ],
            'integrite-migrations' => [
                'chapter_summary' => 'Appliquer clés étrangères, contraintes uniques et migrations compatibles en production.',
                'html' => '<h2>Garantir l’intégrité au niveau SQL</h2><p>Utilisez InnoDB, des clés étrangères explicites (`restrictOnDelete` ou `cascadeOnDelete` réfléchi) et des migrations en deux étapes lorsqu’une colonne devient obligatoire sur une table peuplée.</p>',
                'lessons' => [$this->lesson('contraintes-et-evolution', 'Contraintes FK et migrations sans perte de données', 'Protéger vos tables contre les références orphelines.', '<p>Prévoyez toujours la méthode <code>down()</code> quand l’opération est réversible sans danger.</p>', 720)],
            ],
            'index-plans-execution' => [
                'chapter_summary' => 'Interpréter EXPLAIN et concevoir des index composites alignés sur les requêtes réelles.',
                'html' => '<h2>Optimiser sur preuve avec EXPLAIN</h2><p>Avant d’ajouter un index, exécutez <code>EXPLAIN</code> pour repérer les <code>ALL</code> (full table scan) et les <code>Using filesort</code>. Placez les colonnes testées en égalité avant les plages de dates ou le tri.</p>',
                'lessons' => [$this->lesson('explain-index-composites', 'Lire EXPLAIN et ordonner un index composite', 'Diviser par dix les temps de requêtes de reporting.', '<p>Un index trop nombreux ralentit les écritures : indexez les requêtes mesurées.</p>', 840)],
            ],
            'transactions-concurrence' => [
                'chapter_summary' => 'Garantir l’atomicité et éviter les race conditions sur les stocks et réservations.',
                'html' => '<h2>Éviter les doubles réservations</h2><p>Utilisez <code>DB::transaction()</code> avec <code>lockForUpdate()</code> ou une mise à jour conditionnelle atomique (<code>WHERE stock &gt;= ?</code>) pour garantir qu’un stock ne devienne jamais négatif sous charge concurrente.</p>',
                'lessons' => [$this->lesson('locks-et-atomicite', 'Transactions InnoDB, lockForUpdate et atomicité', 'Sécuriser stocks, places et coupons sous concurrence.', '<p>Gardez les transactions les plus courtes possibles : jamais d’appel HTTP externe à l’intérieur.</p>', 780)],
            ],
            'audit-qualite-donnees' => [
                'chapter_summary' => 'Détecter les anomalies, contrôler la qualité et prouver la restaurabilité des sauvegardes.',
                'html' => '<h2>Fiabiliser la donnée dans la durée</h2><p>Programmez des requêtes de contrôle régulières (doublons, montants négatifs, orphelins) et testez périodiquement la restauration de vos dumps MySQL.</p>',
                'lessons' => [$this->lesson('controle-qualite-sql', 'Auditer la cohérence et valider les sauvegardes', 'Détecter tôt les dérives de données.', '<p>Conservez les scripts de diagnostic versionnés dans votre dépôt.</p>', 660)],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function tailwindCurriculum(): array
    {
        return [
            'tokens-interface' => [
                'chapter_summary' => 'Définir des tokens CSS-first (@theme) et des surfaces clair/sombre cohérentes.',
                'html' => '<h2>Système de design CSS-first (Tailwind v4)</h2><p>Déclarez vos couleurs de marque, surfaces, bordures et typographies dans <code>@theme</code> et adaptez chaque surface en mode sombre avec <code>@custom-variant dark</code>. Vérifiez un contraste WCAG AA minimum de 4.5:1 pour le texte courant.</p>',
                'lessons' => [$this->lesson('tokens-theme-v4', 'Structurer @theme et les surfaces clair/sombre', 'Passer des classes éparses à un vrai système visuel.', '<p>Limitez votre palette à une échelle neutre douce et une seule couleur d’accent.</p>', 660)],
            ],
            'grilles-responsive' => [
                'chapter_summary' => 'Construire des grilles mobile-first fluides sans débordement horizontal.',
                'html' => '<h2>Mobile-first et lisibilité</h2><p>Commencez par une colonne propre sur mobile, utilisez <code>min-w-0</code> dans vos conteneurs flex/grid pour éviter les débordements de textes longs et préférez <code>gap-*</code> aux marges empilées.</p>',
                'lessons' => [$this->lesson('layout-mobile-first', 'Grilles fluides et gestion des contenus longs', 'Assurer une hiérarchie claire sur 360px, 768px et 1440px.', '<p>Testez systématiquement les noms et titres très longs pour éviter la casse de grille.</p>', 660)],
            ],
            'composants-accessibles' => [
                'chapter_summary' => 'Rendre formulaires, boutons, menus et dialogues conformes WCAG 2.2 AA.',
                'html' => '<h2>Accessibilité par défaut</h2><p>Associez chaque champ à un <code>&lt;label&gt;</code> explicite, conservez un anneau <code>focus-visible</code> net, utilisez les vrais éléments <code>&lt;button&gt;</code> et <code>&lt;a&gt;</code> et reliez les erreurs via <code>aria-describedby</code>.</p>',
                'lessons' => [$this->lesson('wcag-formulaires', 'Rendre formulaires et modales navigables au clavier', 'Assurer une expérience fluide pour tous les utilisateurs.', '<p>Parcourez intégralement votre page avec Tab, Shift+Tab, Entrée et Échap.</p>', 720)],
            ],
            'etats-interactifs' => [
                'chapter_summary' => 'Concevoir les états chargement, vide, erreur et respecter prefers-reduced-motion.',
                'html' => '<h2>Des retours système calmes et clairs</h2><p>Toute action asynchrone doit rendre visible son état : attente, succès, aucun résultat ou erreur récupérable. Respectez toujours <code>motion-reduce:transition-none</code>.</p>',
                'lessons' => [$this->lesson('etats-ux-complets', 'Concevoir états vides, erreurs et animations sobres', 'Donner un sentiment de maîtrise à chaque interaction.', '<p>Un message d’erreur utile explique quoi corriger sans jargon technique.</p>', 600)],
            ],
            'revue-interface' => [
                'chapter_summary' => 'Auditer cohérence visuelle, contrastes, responsive et poids CSS avant livraison.',
                'html' => '<h2>Checklist de revue UI avant fusion</h2><p>Vérifiez l’harmonie des rayons, l’alignement des grilles, le mode sombre, la navigation clavier et l’absence d’utilitaires Tailwind v3 obsolètes.</p>',
                'lessons' => [$this->lesson('audit-ui-final', 'Mener une revue qualité UX et accessibilité', 'Corriger les derniers détails qui font la différence professionnelle.', '<p>Comparez les rendus clair/sombre et mobile/desktop avant de valider.</p>', 600)],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function reactInertiaCurriculum(): array
    {
        return [
            'composants-props-etat' => [
                'chapter_summary' => 'Découper une interface React propre avec props typées et clés stables.',
                'html' => '<h2>Composants réutilisables et état prévisible</h2><p>Privilégiez des composants courts à responsabilité unique, utilisez des clés stables (<code>item.id</code>, jamais l’index si la liste bouge) et gardez la logique métier lourde côté serveur Laravel.</p>',
                'lessons' => [$this->lesson('react-composants-cles', 'Structurer props, état local et listes React', 'Éviter les re-rendus inutiles et les bugs de réconciliation.', '<p>Gardez l’état le plus proche possible des composants qui en ont besoin.</p>', 720)],
            ],
            'formulaires-react' => [
                'chapter_summary' => 'Utiliser useForm d’Inertia pour soumettre, valider et afficher les erreurs serveur.',
                'html' => '<h2>Formulaires fiables avec Inertia</h2><p>Utilisez <code>useForm()</code> pour suivre <code>processing</code> (désactiver le double clic), afficher <code>errors.champ</code> exactement sous le champ concerné et réinitialiser proprement après succès.</p>',
                'lessons' => [$this->lesson('inertia-useform', 'Maîtriser useForm, erreurs serveur et états de chargement', 'Offrir des formulaires fluides et sûrs.', '<p>Ne supprimez jamais la validation FormRequest côté Laravel.</p>', 720)],
            ],
            'navigation-inertia' => [
                'chapter_summary' => 'Partager des props minimales, préserver les filtres et exploiter les rechargements partiels.',
                'html' => '<h2>Performance et props minimales</h2><p>Transmettez uniquement les attributs nécessaires à la vue (via API Resource ou projection ciblée). Utilisez <code>preserveState</code> et <code>only</code> pour des rafraîchissements légers.</p>',
                'lessons' => [$this->lesson('inertia-props-partials', 'Props minimales, preserveState et filtres persistants', 'Accélérer la navigation sans dupliquer l’API.', '<p>Évitez de sérialiser des champs sensibles dans les props partagées.</p>', 660)],
            ],
            'autorisations-tests-react-inertia' => [
                'chapter_summary' => 'Appliquer les Policies côté serveur et tester les réponses Inertia avec Pest.',
                'html' => '<h2>Tests Inertia et sécurité serveur</h2><p>Testez les routes Inertia avec <code>assertInertia()</code> pour vérifier le composant rendu et ses props, tout en contrôlant systématiquement les refus <code>403</code> sur les mutations.</p>',
                'lessons' => [$this->lesson('pest-inertia-assertions', 'Tester les pages et autorisations Inertia avec Pest', 'Sécuriser l’intégralité du parcours full-stack.', '<p>Un bouton masqué en React ne remplace jamais une Policy Laravel.</p>', 720)],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function gitCurriculum(): array
    {
        return [
            'historique-commits' => [
                'chapter_summary' => 'Composer des commits atomiques, relire ses diffs et écrire des messages utiles.',
                'html' => '<h2>Un historique lisible est une documentation vivante</h2><p>Avant chaque commit, inspectez <code>git status</code> et <code>git diff --staged</code>. Un commit regroupe un seul changement logique et explique <em>pourquoi</em> il existe.</p>',
                'lessons' => [$this->lesson('commits-atomiques', 'Construire des commits clairs et atomiques', 'Passer des commits brouillons à un historique exploitable.', '<p>Préférez des préfixes simples (<code>feat:</code>, <code>fix:</code>, <code>refactor:</code>, <code>test:</code>).</p>', 600)],
            ],
            'branches-remotes' => [
                'chapter_summary' => 'Maîtriser branches courtes, fetch vs pull et synchronisation propre avec origin.',
                'html' => '<h2>Travailler sereinement sur branches courtes</h2><p>Créez une branche dédiée par tâche, utilisez <code>git fetch</code> pour inspecter les nouveautés distantes avant d’intégrer et maintenez vos branches petites pour limiter les conflits.</p>',
                'lessons' => [$this->lesson('branches-fetch-pull', 'Comprendre fetch, pull et tracking de branches', 'Garder le contrôle sur la synchronisation en équipe.', '<p>Ne travaillez pas directement sur <code>main</code> dans un projet d’équipe.</p>', 660)],
            ],
            'conflits-fusion' => [
                'chapter_summary' => 'Lire les marqueurs de conflit, fusionner avec méthode et relancer les tests.',
                'html' => '<h2>Résoudre un conflit sans rien perdre</h2><p>Comprenez les deux versions en présence (<code>HEAD</code> et branche entrante), réunissez l’intention fonctionnelle exacte, supprimez tous les marqueurs et relancez <strong>impérativement</strong> la suite de tests avant de finaliser le commit.</p>',
                'lessons' => [$this->lesson('resolution-conflits-git', 'Méthode pas-à-pas pour résoudre un conflit Git', 'Garder le calme et vérifier le code résultant.', '<p>En cas de doute, <code>git merge --abort</code> vous ramène instantanément à l’état propre initial.</p>', 660)],
            ],
            'revue-version-release' => [
                'chapter_summary' => 'Structurer une Pull Request claire, tagger en SemVer et publier un changelog.',
                'html' => '<h2>Livrer des versions traçables</h2><p>Décrivez dans chaque Pull Request le contexte, les changements clés, les tests exécutés et l’impact éventuel sur la base de données. Utilisez des tags sémantiques (<code>v1.4.0</code>) pour tracer chaque livraison.</p>',
                'lessons' => [$this->lesson('pr-et-semver', 'Pull Requests efficaces et versioning sémantique (SemVer)', 'Collaborer efficacement et identifier chaque release.', '<p>Une PR claire et courte est relue dix fois plus vite et avec moins d’oublis.</p>', 600)],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function algorithmiqueCurriculum(): array
    {
        return [
            'decomposition-complexite' => [
                'chapter_summary' => 'Formaliser entrées/sorties, invariants de boucle et notation asymptotique (Big-O, Ω, Θ).',
                'html' => <<<'HTML'
<h2>Passer de l’énoncé au modèle formel</h2>
<p>Avant d’écrire la première ligne de code, spécifiez systématiquement : les <strong>entrées valides</strong> (types, bornes, taille maximale <em>n</em>), la <strong>sortie attendue</strong>, les <strong>cas limites</strong> (vide, doublons, un seul élément) et l’<strong>invariant</strong> qui reste vrai à chaque étape de la boucle.</p>
<h2>Comparer la croissance avec la notation Big-O</h2>
<p>La notation <code>O(...)</code> mesure comment le nombre d’opérations (complexité temporelle) ou la mémoire auxiliaire (complexité spatiale) évolue quand la taille des données <em>n</em> augmente :</p>
<ul>
<li><code>O(1)</code> : accès direct par index ou table de hachage.</li>
<li><code>O(log n)</code> : recherche dichotomique sur une liste triée (1 million d’éléments → ~20 comparaisons).</li>
<li><code>O(n)</code> : parcours linéaire simple.</li>
<li><code>O(n log n)</code> : tris performants (tri fusion, tri rapide en moyenne, Timsort).</li>
<li><code>O(n²)</code> : doubles boucles imbriquées — à éviter dès que <em>n</em> dépasse quelques milliers.</li>
</ul>
<pre><code>// Exemple O(n) avec invariant : max contient toujours le plus grand élément de arr[0..i-1]
function trouverMaximum(array $arr): int|float {
    if ($arr === []) {
        throw new InvalidArgumentException('Le tableau ne peut pas être vide.');
    }
    $max = $arr[0];
    for ($i = 1; $i &lt; count($arr); $i++) {
        if ($arr[$i] &gt; $max) {
            $max = $arr[$i];
        }
    }
    return $max;
}</code></pre>
<blockquote>Un algorithme juste et lisible en <code>O(n)</code> surclasse presque toujours une astuce illisible qui ne gagne que quelques constantes.</blockquote>
HTML,
                'lessons' => [
                    $this->lesson('specification-invariants', 'Spécifier un problème et prouver avec un invariant', 'Éliminer les erreurs de bornes grâce aux préconditions et postconditions.', '<h3>Méthode en 4 étapes</h3><p>Définir les entrées/sorties, écrire 3 exemples (normal, limite, vide), identifier l’invariant de boucle, puis seulement traduire en code.</p>', 780),
                    $this->lesson('big-o-temps-memoire', 'Estimer la complexité temporelle et spatiale (Big-O)', 'Comparer O(1), O(log n), O(n), O(n log n) et O(n²).', '<h3>Compromis temps/mémoire</h3><p>Une table de hachage échange souvent un peu de mémoire <code>O(n)</code> contre un temps de recherche divisé par mille.</p>', 840),
                ],
            ],
            'structures-tableaux-dictionnaires' => [
                'chapter_summary' => 'Choisir entre tableaux, listes chaînées, piles (LIFO), files (FIFO), ensembles et tables de hachage.',
                'html' => <<<'HTML'
<h2>Choisir la structure selon les opérations dominantes</h2>
<p>La meilleure structure de données n’existe pas dans l’absolu : tout dépend de la fréquence de lecture, d’insertion, de suppression et de recherche.</p>
<ul>
<li><strong>Tableau contigu (Array/List)</strong> : lecture par index en <code>O(1)</code>, insertion en milieu coûteuse <code>O(n)</code>.</li>
<li><strong>Table de hachage (Map / Dictionnaire)</strong> : recherche et comptage par clé en <code>O(1)</code> amorti.</li>
<li><strong>Ensemble (Set)</strong> : unicité garantie et test d’appartenance rapide en <code>O(1)</code> amorti.</li>
<li><strong>Pile (Stack — LIFO)</strong> : historique d’annulation, appels récursifs, validation de parenthèses.</li>
<li><strong>File (Queue — FIFO)</strong> : files d’attente de tâches, parcours en largeur (BFS) d’un graphe.</li>
<li><strong>Tas / File de priorité (Heap)</strong> : extraction du minimum/maximum en <code>O(log n)</code>, algorithme de Dijkstra.</li>
</ul>
<pre><code>// Compter des occurrences en O(n) au lieu de O(n²)
function compterMots(array $mots): array {
    $index = [];
    foreach ($mots as $mot) {
        $cle = mb_strtolower(trim($mot));
        $index[$cle] = ($index[$cle] ?? 0) + 1;
    }
    arsort($index);
    return $index;
}</code></pre>
HTML,
                'lessons' => [
                    $this->lesson('tableaux-map-set', 'Tableaux, dictionnaires (Hash Maps) et ensembles (Sets)', 'Éviter les recherches imbriquées O(n²) grâce au hachage.', '<h3>Règle pratique</h3><p>Dès que vous cherchez « cet élément existe-t-il déjà ? » dans une boucle, pensez immédiatement à un <code>Set</code> ou une <code>Map</code>.</p>', 840),
                    $this->lesson('piles-files-heaps', 'Piles (LIFO), files (FIFO) et files de priorité (Heaps)', 'Modéliser workflows, undo/redo, BFS et plus court chemin.', '<h3>Usages réels</h3><p>Les files de jobs Laravel appliquent le principe FIFO ; les ordonnanceurs de tâches utilisent souvent des files de priorité.</p>', 780),
                ],
            ],
            'recherche-tri-parcours' => [
                'chapter_summary' => 'Maîtriser recherche dichotomique, tris fusion/rapide, parcours BFS/DFS et stratégies gloutonne / DP.',
                'html' => <<<'HTML'
<h2>Recherche linéaire vs dichotomique</h2>
<p>Sur des données non triées, la recherche linéaire (<code>O(n)</code>) est inévitable pour un appel unique. Sur des données triées, la <strong>recherche dichotomique</strong> divise l’intervalle par deux à chaque itération (<code>O(log n)</code>).</p>
<pre><code>function rechercheDichotomique(array $triee, int $cible): int {
    $gauche = 0;
    $droite = count($triee) - 1;

    while ($gauche &lt;= $droite) {
        $milieu = intdiv($gauche + $droite, 2);
        if ($triee[$milieu] === $cible) return $milieu;
        if ($triee[$milieu] &lt; $cible) {
            $gauche = $milieu + 1;
        } else {
            $droite = $milieu - 1;
        }
    }
    return -1;
}</code></pre>
<h2>Tris et parcours de graphes</h2>
<ul>
<li><strong>Tri fusion (Merge Sort)</strong> : stable, toujours <code>O(n log n)</code>, idéal pour de grands volumes et listes chaînées.</li>
<li><strong>Tri rapide (Quick Sort)</strong> : très rapide en place en moyenne <code>O(n log n)</code>, pivot choisi avec soin.</li>
<li><strong>DFS (profondeur)</strong> : exploration récursive ou par pile, détection de cycles, tri topologique.</li>
<li><strong>BFS (largeur)</strong> : plus court chemin dans un graphe non pondéré grâce à une file FIFO.</li>
<li><strong>Introduction à la programmation dynamique</strong> : mémoriser les sous-problèmes qui se répètent (mémoïsation ou table itérative) pour passer de l’exponentiel au polynomial.</li>
</ul>
HTML,
                'lessons' => [
                    $this->lesson('dichotomie-et-tris', 'Recherche dichotomique, Merge Sort et Quick Sort', 'Appliquer diviser-pour-régner et comparer la stabilité des tris.', '<h3>Précondition</h3><p>Ne lancez jamais une dichotomie sans garantir que la collection est triée selon le même comparateur.</p>', 900),
                    $this->lesson('graphes-bfs-dfs-dp', 'Parcours BFS/DFS et bases de la programmation dynamique', 'Résoudre dépendances, plus courts chemins et problèmes d’optimisation.', '<h3>Choix BFS vs DFS</h3><p>BFS trouve le chemin en nombre minimal d’arêtes ; DFS explore en profondeur et utilise moins de mémoire sur les graphes larges.</p>', 960),
                ],
            ],
            'tests-optimisation-algorithmes' => [
                'chapter_summary' => 'Vérifier par tests de bornes, mesurer avant d’optimiser et justifier les compromis.',
                'html' => <<<'HTML'
<h2>Prouver la robustesse avant d’optimiser</h2>
<p>Un algorithme rapide mais faux sur un tableau vide ou un doublon est inutilisable. Testez systématiquement :</p>
<ul>
<li>Entrée vide (<code>[]</code>) et taille minimale (1 élément) ;</li>
<li>Éléments tous identiques, déjà triés, triés en ordre inverse ;</li>
<li>Valeurs négatives, très grandes ou aux bornes exactes (<em>off-by-one</em>) ;</li>
<li>Comparaison de sortie avec une implémentation naïve de référence sur des jeux aléatoires déterministes (<em>property-based testing</em>).</li>
</ul>
<h2>Mesurer avec méthode</h2>
<p>Relevez toujours le temps d’exécution sur plusieurs tailles croissantes (ex. 1 000, 10 000, 100 000 éléments) pour observer la vraie courbe de croissance avant toute micro-optimisation.</p>
HTML,
                'lessons' => [
                    $this->lesson('tests-limites-benchmark', 'Tests de bornes, comparaison de référence et benchmark', 'Valider justesse et courbe de complexité réelle.', '<h3>Discipline</h3><p>Optimisez uniquement le goulot d’étranglement prouvé par la mesure, jamais à l’intuition.</p>', 720),
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function umlCurriculum(): array
    {
        return [
            'acteurs-cas-utilisation' => [
                'chapter_summary' => 'UML 2.5.1 : cadrer le périmètre fonctionnel, acteurs, relations «include», «extend» et scénarios.',
                'html' => <<<'HTML'
<h2>La place du diagramme de cas d’utilisation dans UML 2.5.1</h2>
<p>UML 2.5.1 regroupe 14 diagrammes répartis en deux grandes familles : <strong>structurels</strong> (classes, composants, déploiement, objets, paquetages) et <strong>comportementaux</strong> (cas d’utilisation, séquence, activité, états-transitions). Le diagramme de cas d’utilisation répond à une seule question : <em>que doit faire le système, et pour qui ?</em></p>
<h3>Bien modéliser acteurs et relations</h3>
<ul>
<li><strong>Acteur principal</strong> : initie le cas pour atteindre un objectif métier (ex. <em>Apprenant</em>, <em>Client</em>).</li>
<li><strong>Acteur secondaire</strong> : sollicité par le système pour accomplir l’objectif (ex. <em>Passerelle de paiement</em>, <em>Service e-mail</em>).</li>
<li><strong><code>&lt;&lt;include&gt;&gt;</code></strong> : étape obligatoire systématiquement exécutée (flèche vers le cas inclus).</li>
<li><strong><code>&lt;&lt;extend&gt;&gt;</code></strong> : comportement optionnel ou conditionnel déclenché sous une condition précise (flèche vers le cas de base).</li>
</ul>
<h3>Rédiger la fiche textuelle de chaque cas</h3>
<p>Le schéma seul ne suffit jamais : accompagnez chaque cas important de ses <strong>préconditions</strong>, du <strong>scénario nominal</strong>, des <strong>scénarios alternatifs</strong>, des <strong>exceptions</strong> et des <strong>postconditions</strong>.</p>
HTML,
                'lessons' => [
                    $this->lesson('uml-acteurs-include-extend', 'Acteurs, frontière système, include et extend', 'Éviter les erreurs classiques de direction de flèches et de granularité.', '<h3>Règle mnémotechnique</h3><p>Un cas d’utilisation commence par un verbe à l’infinitif orienté objectif utilisateur (<em>Réserver un créneau</em>, pas <em>Cliquer sur Valider</em>).</p>', 780),
                    $this->lesson('fiches-scenarios-metier', 'Documenter scénarios nominal, alternatifs et exceptions', 'Relier directement les cas d’utilisation aux critères d’acceptation.', '<h3>Qualité</h3><p>Chaque exception métier documentée devient immédiatement un scénario de test automatisé.</p>', 720),
                ],
            ],
            'classes-domaine-relations' => [
                'chapter_summary' => 'Maîtriser classes, visibilité, multiplicités, association, agrégation, composition et héritage.',
                'html' => <<<'HTML'
<h2>Construire un diagramme de classes fidèle au domaine</h2>
<p>Chaque classe porte un nom au singulier, ses <strong>attributs typés</strong> (<code>+</code> public, <code>#</code> protégé, <code>-</code> privé) et ses <strong>opérations</strong>. Concentrez-vous d’abord sur les concepts métier avant d’ajouter les classes techniques.</p>
<h3>Distinguer les relations clés</h3>
<ul>
<li><strong>Association</strong> : lien structurel simple avec multiplicités explicites (<code>1</code>, <code>0..1</code>, <code>0..*</code>, <code>1..*</code>).</li>
<li><strong>Agrégation (losange vide)</strong> : relation « tout / partie » où la partie peut survivre à la destruction du tout (ex. <em>Équipe ◇── Membre</em>).</li>
<li><strong>Composition (losange plein)</strong> : cycle de vie fortement lié ; la suppression du tout entraîne la suppression des parties (ex. <em>Commande ◆── LigneCommande</em>).</li>
<li><strong>Généralisation / Héritage</strong> : relation « est un » stricte (ex. <em>Administrateur ──▷ Utilisateur</em>).</li>
<li><strong>Réalisation d’interface</strong> : engagement sur un contrat sans héritage d’état.</li>
</ul>
<pre><code>classDiagram
    class Commande {
        +UUID id
        +DateTime creeeLe
        +total(): Decimal
    }
    class LigneCommande {
        +int quantite
        +Decimal prixUnitaire
    }
    Commande "1" *-- "1..*" LigneCommande : contient</code></pre>
HTML,
                'lessons' => [
                    $this->lesson('uml-relations-multiplicites', 'Association, agrégation, composition et héritage', 'Choisir la bonne relation et les multiplicités exactes.', '<h3>Conseil d’architecte</h3><p>En cas de doute entre héritage et composition, préférez la composition (« a un » plutôt que « est un »).</p>', 900),
                    $this->lesson('uml-vers-sql-eloquent', 'Passer du diagramme de classes au schéma SQL & Eloquent', 'Traduire chaque relation 1-N et N-N en clés étrangères et tables pivots.', '<h3>Passage au code</h3><p>Une relation <code>*..*</code> avec attributs devient une classe d’association (ex. <code>Inscription</code> entre <code>Utilisateur</code> et <code>Formation</code>).</p>', 840),
                ],
            ],
            'sequence-interactions' => [
                'chapter_summary' => 'Représenter échanges chronologiques, activations, retours et fragments alt / opt / loop.',
                'html' => <<<'HTML'
<h2>Lire et écrire un diagramme de séquence complet</h2>
<p>Le temps s’écoule de haut en bas. Chaque participant possède une ligne de vie (acteur, interface, contrôleur/service, base ou service externe). Utilisez des <strong>messages synchrones</strong> (flèche pleine) pour les appels bloquants, des <strong>retours</strong> (flèche pointillée) et des <strong>messages asynchrones</strong> pour les jobs en file.</p>
<h3>Fragments combinés indispensables</h3>
<ul>
<li><strong><code>alt</code></strong> : embranchement conditionnel (ex. <em>paiement accepté</em> vs <em>paiement refusé</em>).</li>
<li><strong><code>opt</code></strong> : séquence optionnelle (ex. <em>si code promo valide</em>).</li>
<li><strong><code>loop</code></strong> : répétition (ex. <em>pour chaque ligne de commande</em>).</li>
<li><strong><code>ref</code></strong> : renvoi vers un autre diagramme de séquence pour garder la vue lisible.</li>
</ul>
<pre><code>sequenceDiagram
    actor U as Apprenant
    participant S as ServiceInscription
    participant DB as MySQL
    participant Q as QueueMail
    U-&gt;&gt;S: inscrire(formationId)
    S-&gt;&gt;DB: verifierPlacesEtPrerequis()
    alt Places disponibles
        S-&gt;&gt;DB: insertInscription()
        S--)Q: enqueueConfirmation()
        S--&gt;&gt;U: 201 Inscrit
    else Complet ou prérequis manquant
        S--&gt;&gt;U: 422 Refus motivé
    end</code></pre>
HTML,
                'lessons' => [
                    $this->lesson('uml-sequences-fragments', 'Lignes de vie, appels async et fragments alt/opt/loop', 'Modéliser à la fois le chemin heureux et les erreurs critiques.', '<h3>Lisibilité</h3><p>Limitez chaque diagramme de séquence à un scénario clair (6 à 8 participants maximum) et découpez avec <code>ref</code>.</p>', 840),
                ],
            ],
            'activites-validation-architecture' => [
                'chapter_summary' => 'Diagrammes d’activité (swimlanes), états-transitions, composants, déploiement et UML-as-Code.',
                'html' => <<<'HTML'
<h2>Couvrir tout le cycle de conception UML 2.5.1</h2>
<p>Complétez votre dossier d’architecture avec les diagrammes qui clarifient les processus, le cycle de vie et le déploiement :</p>
<ul>
<li><strong>Diagramme d’activité avec couloirs (swimlanes)</strong> : visualise qui réalise chaque tâche métier, les décisions (losanges avec gardes <code>[valide]</code>) et les exécutions parallèles (fork/join).</li>
<li><strong>Diagramme d’états-transitions</strong> : indispensable pour les entités à workflow (commande, ticket, soumission, paiement) afin d’interdire les transitions impossibles.</li>
<li><strong>Diagramme de composants &amp; déploiement</strong> : décrit les modules logiciels, API et nœuds physiques/conteneurs (Nginx, PHP-FPM, MySQL, Redis, S3).</li>
</ul>
<h2>Versionner ses diagrammes : UML-as-Code</h2>
<p>Plutôt que des fichiers binaires figés, versionnez vos diagrammes dans Git avec <strong>Mermaid</strong> ou <strong>PlantUML</strong> : diffs lisibles en Pull Request, génération automatique en CI et documentation toujours alignée sur le code.</p>
HTML,
                'lessons' => [
                    $this->lesson('activites-etats-transitions', 'Diagrammes d’activité (swimlanes) et états-transitions', 'Formaliser workflows complexes et transitions interdites.', '<h3>Transition</h3><p>Format complet d’une transition : <code>événement [garde] / action</code>.</p>', 840),
                    $this->lesson('composants-deploiement-mermaid', 'Composants, déploiement et UML-as-Code (Mermaid/PlantUML)', 'Intégrer la documentation d’architecture directement dans le dépôt Git.', '<h3>Durabilité</h3><p>Un schéma stocké en texte à côté du code reste vivant ; un PDF oublié dans un dossier devient obsolète en deux semaines.</p>', 720),
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{chapter_summary: string, html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}>
     */
    private function dataAnalysisCurriculum(): array
    {
        return [
            'question-qualite-donnees' => [
                'chapter_summary' => 'Cadrer une question mesurable, profiler un jeu de données et tracer chaque règle de nettoyage.',
                'html' => <<<'HTML'
<h2>Commencer par la décision, jamais par le graphique</h2>
<p>Une analyse réussie suit un fil rigoureux (proche de CRISP-DM) : question métier mesurable → inventaire des sources → audit de qualité → nettoyage reproductible → exploration → visualisation → recommandation et limites.</p>
<h3>Checklist d’audit qualité d’un jeu de données</h3>
<ul>
<li><strong>Complétude</strong> : taux de valeurs manquantes (<code>NULL</code>/vides) par colonne critique.</li>
<li><strong>Unicité</strong> : doublons exacts ou métiers (ex. deux lignes pour le même <code>order_id</code>).</li>
<li><strong>Validité</strong> : types, formats de dates ISO-8601, plages plausibles (prix ≥ 0).</li>
<li><strong>Cohérence</strong> : unités identiques (USD vs CDF, HT vs TTC), fuseaux horaires harmonisés.</li>
</ul>
<blockquote>Ne modifiez jamais un fichier brut : conservez la source originale intacte et écrivez toutes vos transformations dans un script ou une requête reproductible (Power Query, SQL, Python/Pandas).</blockquote>
HTML,
                'lessons' => [
                    $this->lesson('cadrage-question-metier', 'Formuler une question mesurable et son dénominateur', 'Éviter les analyses floues qui ne déclenchent aucune décision.', '<h3>Bon réflexe</h3><p>Précisez toujours : quelle population, quelle période, quel indicateur et quel seuil déclenchent une action.</p>', 660),
                    $this->lesson('profiling-nettoyage-reproductible', 'Profiling qualité et journal de nettoyage des données', 'Détecter manquants, doublons, outliers et unités incohérentes.', '<h3>Traçabilité</h3><p>Chaque suppression ou imputation doit être comptée et justifiée dans le rapport final.</p>', 780),
                ],
            ],
            'statistiques-indicateurs' => [
                'chapter_summary' => 'Choisir moyenne, médiane, percentiles, taux et éviter les biais (Simpson, corrélation ≠ causalité).',
                'html' => <<<'HTML'
<h2>Résumer correctement une distribution</h2>
<ul>
<li><strong>Moyenne</strong> : sensible aux valeurs extrêmes (utile pour des revenus totaux par client homogène).</li>
<li><strong>Médiane (P50) et percentiles (P90, P95)</strong> : beaucoup plus fidèles pour les délais, salaires et temps de réponse.</li>
<li><strong>Écart-type / IQR</strong> : mesurent la dispersion — deux séries de même moyenne peuvent raconter deux histoires opposées.</li>
</ul>
<h2>Pièges statistiques fréquents</h2>
<ul>
<li><strong>Corrélation ≠ causalité</strong> : deux courbes qui montent ensemble peuvent partager une cause cachée (ex. saisonnalité).</li>
<li><strong>Paradoxe de Simpson</strong> : une tendance agrégée peut s’inverser lorsqu’on segmente par canal, région ou cohorte.</li>
<li><strong>Biais du survivant</strong> : ne mesurez pas uniquement les clients restés actifs en oubliant ceux qui ont quitté le service.</li>
</ul>
HTML,
                'lessons' => [
                    $this->lesson('moyenne-mediane-percentiles', 'Moyenne, médiane, dispersion et taux fiables', 'Choisir la bonne statistique selon la forme de la distribution.', '<h3>Exemple concret</h3><p>En temps de réponse applicatif, suivez le p95 plutôt que la moyenne pour détecter l’expérience des utilisateurs les plus lents.</p>', 780),
                    $this->lesson('biais-simpson-causalite', 'Repérer corrélation trompeuse et paradoxe de Simpson', 'Segmenter systématiquement avant de conclure.', '<h3>Règle d’or</h3><p>Comparez toujours des périodes et des segments homogènes.</p>', 720),
                ],
            ],
            'visualisations-donnees' => [
                'chapter_summary' => 'Associer le bon type de graphique à la question et garantir accessibilité et honnêteté visuelle.',
                'html' => <<<'HTML'
<h2>Choisir le graphique adapté</h2>
<ul>
<li><strong>Évolution temporelle</strong> : courbe (line chart) avec axe ordonné et pas de temps régulier.</li>
<li><strong>Comparaison de catégories</strong> : barres horizontales triées par valeur (idéal pour les libellés longs).</li>
<li><strong>Relation entre deux variables</strong> : nuage de points (scatter plot).</li>
<li><strong>Distribution</strong> : histogramme ou boîte à moustaches (boxplot).</li>
<li><strong>À limiter</strong> : camemberts avec plus de 4–5 parts et graphiques 3D qui déforment les proportions.</li>
</ul>
<h2>Honnêteté et accessibilité</h2>
<p>Les graphiques en barres commencent toujours à <strong>zéro</strong>. Affichez explicitement titre informatif (« Le taux de complétion a progressé de +12 pts au T4 »), unité, période, source et couleurs lisibles pour les daltoniens.</p>
HTML,
                'lessons' => [
                    $this->lesson('choix-graphique-honnete', 'Associer question et graphique sans biais visuel', 'Éliminer axes tronqués, surcharges et graphiques 3D.', '<h3>Clarté</h3><p>Un graphique réussi se comprend en moins de 5 secondes grâce à un titre orienté constat.</p>', 720),
                ],
            ],
            'rapport-recommandations' => [
                'chapter_summary' => 'Structurer un rapport exécutif séparant faits mesurés, interprétations, limites et actions.',
                'html' => <<<'HTML'
<h2>Structure d’un rapport décisionnel professionnel</h2>
<ol>
<li><strong>Synthèse exécutive</strong> : réponse directe à la question initiale en 5 lignes maximum.</li>
<li><strong>Données &amp; méthode</strong> : sources, période, filtres, traitements et exclusions.</li>
<li><strong>Constats clés</strong> : chiffres et graphiques vérifiables, sans adjectifs subjectifs.</li>
<li><strong>Limites &amp; incertitudes</strong> : taille d’échantillon, données manquantes, facteurs externes.</li>
<li><strong>Recommandations priorisées</strong> : action proposée, impact attendu, effort et indicateur de suivi.</li>
</ol>
HTML,
                'lessons' => [
                    $this->lesson('storytelling-decisionnel', 'Rédiger un rapport clair, honnête et actionnable', 'Séparer constat, interprétation et recommandation.', '<h3>Impact</h3><p>Reliez chaque recommandation à une preuve chiffrée et proposez un moyen concret de mesurer son effet.</p>', 720),
                ],
            ],
        ];
    }

    /**
     * Generate rich, honest, structured HTML + lessons from each module's real metadata
     * for foundational courses (Word, Excel, HTML5, CSS3, JS, IA, Algo, UML, Analyse de données).
     *
     * @return array{html: string, lessons: list<array{slug: string, title: string, summary: string, content: string, duration_seconds: int}>}
     */
    private function buildStructuredModuleContent(Formation $formation, FormationModule $module): array
    {
        $objectives = array_values(array_filter($module->objectives ?? [], 'is_string'));
        $project = $module->projects->first();
        $projectTitle = e($project->title ?? 'Livrable pratique du module');
        $projectDesc = e($project->description ?? 'Mettez en pratique les notions vues dans ce module et documentez vos choix.');

        $rawDescription = (string) $module->description;
        $alreadyEnriched = str_starts_with(trim($rawDescription), '<h2>Présentation du module</h2>');

        if ($alreadyEnriched) {
            preg_match('/<p>(.*?)<\/p>/s', $rawDescription, $matches);
            $summaryText = html_entity_decode(strip_tags($matches[1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } else {
            $summaryText = trim(strip_tags($rawDescription));
        }

        $objectivesHtml = '';
        foreach ($objectives as $objective) {
            $objectivesHtml .= '<li>'.e($objective).'</li>';
        }

        $html = $alreadyEnriched
            ? $rawDescription
            : '<h2>Présentation du module</h2>'
                .'<p>'.e($summaryText).'</p>'
                .'<p>Ce module s’inscrit dans le parcours <strong>'.e($formation->title).'</strong> et associe explications guidées, bonnes pratiques professionnelles et mise en application directe.</p>'
                .($objectivesHtml !== '' ? '<h2>Objectifs opérationnels</h2><ul>'.$objectivesHtml.'</ul>' : '')
                .'<h2>Méthode de progression recommandée</h2>'
                .'<ol>'
                .'<li>Lisez attentivement chaque notion clé et reproduisez les exemples dans votre environnement.</li>'
                .'<li>Notez les points d’attention et les cas limites propres à votre contexte métier.</li>'
                .'<li>Réalisez le projet pratique demandé avant de passer l’évaluation de 10 questions.</li>'
                .'</ol>'
                .'<h2>Atelier pratique : '.$projectTitle.'</h2>'
                .'<p>'.$projectDesc.'</p>'
                .'<blockquote>Prenez le temps de vérifier chaque critère attendu et de documenter brièvement les choix retenus avant de soumettre votre travail.</blockquote>';

        $lessons = [
            $this->lesson(
                'fondamentaux',
                'Comprendre les fondamentaux : '.$module->title,
                $summaryText,
                '<h3>Cadre du module</h3><p>'.e($summaryText).'</p>'.($objectivesHtml !== '' ? '<ul>'.$objectivesHtml.'</ul>' : ''),
                720,
            ),
            $this->lesson(
                'mise-en-pratique',
                'Atelier guidé : '.$projectTitle,
                'Application concrète et critères de validation du livrable.',
                '<h3>Consigne du livrable</h3><p>'.$projectDesc.'</p><p>Relisez les objectifs du module pour valider votre travail avant l’évaluation finale du chapitre.</p>',
                900,
            ),
        ];

        return ['html' => $html, 'lessons' => $lessons];
    }

    private function chapterSummary(FormationModule $module): string
    {
        return Str::limit(trim(strip_tags((string) $module->description)), 180);
    }

    /**
     * @return array{slug: string, title: string, summary: string, content: string, duration_seconds: int}
     */
    private function lesson(string $slug, string $title, string $summary, string $content, int $durationSeconds): array
    {
        return [
            'slug' => $slug,
            'title' => $title,
            'summary' => $summary,
            'content' => $content,
            'duration_seconds' => $durationSeconds,
        ];
    }
}
