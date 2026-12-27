<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\Formation;
use App\Models\FormationCategory;
use App\Models\FormationChapter;
use App\Models\FormationLesson;
use App\Models\FormationModule;
use App\Models\ModuleProject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SpecializedFormationsSeeder extends Seeder
{
    /**
     * Seed 4 complete, up-to-date specialized formations for production:
     * - Modélisation d'ontologies OWL 2 avec Protégé
     * - Linux : administration système, sécurité et automatisation Bash
     * - DAX & Power BI : modélisation sémantique et analytique avancée
     * - SPARQL & graphes de connaissances RDF
     *
     * Each formation includes freemium modules (free intro + paid advanced), practical briefs,
     * rich HTML lessons & chapters, 10-question module quizzes, 20-question final exam,
     * and real admission tests for advanced paths.
     */
    public function run(): void
    {
        $categories = FormationCategory::query()->pluck('id', 'slug');
        $author = User::query()->whereRaw('LOWER(email) = ?', ['gauthierlobanga914@gmail.com'])->first()
            ?? User::query()->first();

        if ($categories->isEmpty() || ! $author instanceof User) {
            $this->command?->warn('Les catégories de formations et un utilisateur doivent exister avant SpecializedFormationsSeeder.');

            return;
        }

        $catalog = $this->catalog();
        $now = now();

        foreach ($catalog as $index => $data) {
            $categoryId = $categories->get($data['category']);

            if (! $categoryId) {
                $this->command?->warn("Catégorie manquante : {$data['category']} (formation {$data['slug']} ignorée).");

                continue;
            }

            DB::transaction(function () use ($data, $categoryId, $author, $now, $index): void {
                $formation = Formation::query()->updateOrCreate(
                    ['slug' => $data['slug']],
                    [
                        'user_id' => $author->getKey(),
                        'formation_category_id' => $categoryId,
                        'title' => $data['title'],
                        'slug' => $data['slug'],
                        'subtitle' => $data['subtitle'],
                        'excerpt' => $data['excerpt'],
                        'content' => $this->contentDocument([
                            'Compétences visées' => $data['outcomes'],
                            'Prérequis' => $data['prerequisites'],
                            'Projet de synthèse' => [$data['capstone']],
                            'Modalités' => [
                                "{$data['hours']} heures de cours et pratique guidée",
                                'Modules d’introduction gratuits et modules avancés payants',
                                'Évaluation de 10 questions par module et examen final de 20 questions',
                            ],
                        ]),
                        'location' => 'En ligne',
                        'delivery_mode' => 'online',
                        'status' => 'ongoing',
                        'niveau' => $data['level'],
                        'is_active' => true,
                        'start_date' => $now->copy()->subWeeks(2)->toDateString(),
                        'end_date' => $now->copy()->addMonths(8)->toDateString(),
                        'published_at' => $now->copy()->subDays(10 - $index),
                        'meta' => [
                            'duree_heures' => $data['hours'],
                            'niveau' => $data['level'],
                            'langue' => 'Français',
                            'format' => 'Distanciel',
                            'prerequis' => implode(' · ', $data['prerequisites']),
                            'public_cible' => $data['audience'],
                            'certification' => true,
                            'certification_label' => 'Certificat de complétion Gaudev',
                            'tags' => $data['tags'],
                            'prix' => 0,
                            'places_limit' => 100,
                        ],
                        'sort_order' => 30 + $index,
                        'duration' => $data['hours'].' heures',
                        'price' => 0,
                        'currency' => 'USD',
                        'capacity' => 100,
                    ],
                );

                $previousModule = null;
                $finalPool = [];

                foreach ($data['modules'] as $moduleIndex => $moduleData) {
                    $moduleSlug = $data['slug'].'-'.$moduleData['slug'];
                    $module = FormationModule::query()->updateOrCreate(
                        ['slug' => $moduleSlug],
                        [
                            'formation_id' => $formation->getKey(),
                            'title' => $moduleData['title'],
                            'description' => $moduleData['html'],
                            'sort_order' => $moduleIndex + 1,
                            'is_active' => true,
                            'is_paid' => $moduleData['is_paid'],
                            'price' => $moduleData['is_paid'] ? $moduleData['price'] : null,
                            'prerequisite_module_id' => $previousModule?->getKey(),
                            'objectives' => $moduleData['objectives'],
                        ],
                    );

                    ModuleProject::query()->updateOrCreate(
                        ['slug' => $moduleSlug.'-brief'],
                        [
                            'formation_module_id' => $module->getKey(),
                            'title' => $moduleData['project_title'],
                            'description' => $moduleData['project_description'],
                            'deadline_days' => $moduleData['deadline_days'],
                            'points' => $moduleData['points'],
                            'is_mandatory' => true,
                            'is_final_evidence' => $moduleIndex === array_key_last($data['modules']),
                        ],
                    );

                    $chapter = FormationChapter::query()->updateOrCreate(
                        [
                            'formation_id' => $formation->getKey(),
                            'formation_module_id' => $module->getKey(),
                            'sort_order' => $moduleIndex + 1,
                        ],
                        [
                            'title' => $moduleData['title'],
                            'description' => $moduleData['chapter_summary'],
                            'is_published' => true,
                        ],
                    );

                    foreach ($moduleData['lessons'] as $lessonIndex => $lessonData) {
                        FormationLesson::query()->updateOrCreate(
                            [
                                'formation_chapter_id' => $chapter->getKey(),
                                'slug' => Str::slug($lessonData['slug']),
                            ],
                            [
                                'formation_module_id' => $module->getKey(),
                                'title' => $lessonData['title'],
                                'summary' => $lessonData['summary'],
                                'content' => $lessonData['content'],
                                'duration_seconds' => $lessonData['duration_seconds'],
                                'is_preview' => $moduleIndex === 0 && $lessonIndex === 0 && ! $moduleData['is_paid'],
                                'is_published' => true,
                                'sort_order' => $lessonIndex + 1,
                            ],
                        );
                    }

                    $quiz = Assessment::query()->updateOrCreate(
                        [
                            'formation_id' => $formation->getKey(),
                            'formation_module_id' => $module->getKey(),
                            'title' => 'Évaluation : '.$moduleData['title'],
                        ],
                        [
                            'description' => 'Évaluation de 10 questions pour valider les acquis du module avant la remise du projet.',
                            'type' => 'quiz',
                            'duration_minutes' => 20,
                            'attempts_limit' => 2,
                            'passing_score' => 70,
                            'is_active' => true,
                        ],
                    );

                    $this->syncQuestions($quiz, $moduleData['questions']);
                    array_push($finalPool, ...array_slice($moduleData['questions'], 0, 5));
                    $previousModule = $module;
                }

                $finalExam = Assessment::query()->updateOrCreate(
                    [
                        'formation_id' => $formation->getKey(),
                        'formation_module_id' => null,
                        'type' => 'exam',
                        'title' => 'Examen final : '.$data['title'],
                    ],
                    [
                        'description' => 'Examen final de 20 questions couvrant l’ensemble des compétences du parcours.',
                        'duration_minutes' => 45,
                        'attempts_limit' => 2,
                        'passing_score' => 70,
                        'is_active' => true,
                    ],
                );

                $this->syncQuestions($finalExam, array_slice($finalPool, 0, 20));

                if ($data['admission'] !== null) {
                    $admission = Assessment::query()->updateOrCreate(
                        [
                            'formation_id' => $formation->getKey(),
                            'formation_module_id' => null,
                            'type' => 'admission',
                        ],
                        [
                            'title' => $data['admission']['title'],
                            'description' => $data['admission']['description'],
                            'duration_minutes' => 20,
                            'attempts_limit' => 2,
                            'passing_score' => 70,
                            'is_active' => true,
                            'randomize_questions' => true,
                            'allow_backtracking' => true,
                            'feedback_mode' => 'after_submit',
                        ],
                    );

                    $this->syncQuestions($admission, $data['admission']['questions']);

                    $formation->forceFill([
                        'requires_admission_test' => true,
                        'admission_assessment_id' => $admission->getKey(),
                    ])->save();
                }
            });
        }

        $this->command?->info(count($catalog).' formations spécialisées (Protégé/OWL, Linux, DAX, SPARQL) ont été créées ou actualisées.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function catalog(): array
    {
        return [
            $this->ontologyProtegeFormation(),
            $this->linuxFormation(),
            $this->daxPowerBiFormation(),
            $this->sparqlFormation(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ontologyProtegeFormation(): array
    {
        return [
            'slug' => 'ontologie-protege-owl',
            'category' => 'web-semantique',
            'title' => 'Modélisation d’ontologies OWL 2 avec Protégé 5',
            'subtitle' => 'Concevez, raisonnez et validez des ontologies formelles réutilisables avec Protégé, OWL 2 DL, HermiT et Pellet.',
            'excerpt' => 'Passez du vocabulaire métier à une ontologie OWL 2 cohérente dans Protégé 5 : classes, propriétés objet/données, restrictions, axiomes disjoints, raisonnement automatique et export RDF/Turtle.',
            'level' => 'Intermédiaire',
            'hours' => 30,
            'audience' => 'Ingénieurs de connaissances, data engineers, architectes SI, chercheurs et étudiants en web sémantique.',
            'prerequisites' => ['Notions de modélisation conceptuelle (UML ou entité-association)', 'Culture générale web (URI, XML/JSON)'],
            'outcomes' => [
                'Structurer une hiérarchie de classes, sous-classes et disjonctions OWL 2 DL',
                'Définir object properties, data properties, domaines, co-domaines et caractéristiques algébriques',
                'Écrire des axiomes et restrictions (some, only, cardinality, exact) dans Protégé 5',
                'Exécuter les raisonneurs HermiT/Pellet pour détecter les incohérences et inférences',
                'Exporter et documenter l’ontologie en Turtle / RDF-XML pour l’interrogation SPARQL',
            ],
            'capstone' => 'Modéliser et valider une ontologie académique complète (universités, cours, enseignants, prérequis, diplômes) dans Protégé 5 sans aucune classe insatisfiable.',
            'tags' => ['Ontologie', 'OWL 2', 'Protégé 5', 'Web sémantique', 'RDF', 'HermiT'],
            'admission' => null,
            'modules' => [
                [
                    'slug' => 'fondements-rdf-rdfs-owl',
                    'title' => 'Fondements du Web sémantique : URI, RDF, RDFS et OWL 2',
                    'is_paid' => false,
                    'price' => null,
                    'chapter_summary' => 'Comprendre les triplets RDF, le monde ouvert (OWA), la différence RDFS/OWL 2 et l’installation de Protégé 5.',
                    'objectives' => ['Identifier les composants d’un triplet RDF (sujet, prédicat, objet)', 'Expliquer l’hypothèse du monde ouvert (OWA) et l’absence de nom unique (UNA)', 'Choisir entre OWL 2 EL, QL, RL et DL'],
                    'project_title' => 'Spécification de périmètre et glossaire ontologique',
                    'project_description' => 'Rédigez le document de cadrage d’une ontologie métier : 8 questions de compétence (competency questions), glossaire de 25 termes et schéma de triplets d’exemple en Turtle.',
                    'deadline_days' => 5,
                    'points' => 100,
                    'html' => <<<'HTML'
<h2>Pourquoi une ontologie plutôt qu’un simple schéma SQL ?</h2>
<p>Un schéma relationnel valide la structure de données fermées dans une base unique. Une <strong>ontologie OWL 2</strong> formalise un <em>vocabulaire partagé</em> doté d’une sémantique logique exploitable par des raisonneurs pour déduire de nouveaux faits et intégrer plusieurs sources hétérogènes.</p>
<h3>Triplets RDF et syntaxe Turtle</h3>
<pre><code>@prefix ex: &lt;https://gaudev.edu/onto#&gt; .
@prefix rdfs: &lt;http://www.w3.org/2000/01/rdf-schema#&gt; .

ex:FormationLaravel a ex:Formation ;
    rdfs:label "Laravel en production"@fr ;
    ex:dispenseePar ex:GauthierLobanga .</code></pre>
<h3>Hypothèse du monde ouvert (OWA)</h3>
<p>Contrairement à SQL (monde fermé), l’absence d’un fait ne signifie <strong>pas</strong> qu’il est faux : il est simplement <em>inconnu</em>. De plus, deux URI différentes peuvent désigner le même individu tant qu’on ne déclare pas explicitement <code>owl:differentFrom</code> (absence de UNA).</p>
<h3>Profils OWL 2 modernes</h3>
<ul>
<li><strong>OWL 2 DL</strong> : expressivité maximale tout en restant décidable (standard dans Protégé 5).</li>
<li><strong>OWL 2 EL</strong> : idéal pour les très grandes taxonomies (ex. ontologies médicales SNOMED CT).</li>
<li><strong>OWL 2 QL</strong> : conçu pour la réécriture de requêtes sur bases relationnelles.</li>
<li><strong>OWL 2 RL</strong> : conçu pour les moteurs de règles.</li>
</ul>
HTML,
                    'lessons' => [
                        $this->lesson('rdf-turtle-triplets', 'Triplets RDF, IRI et syntaxe Turtle lisible', 'Maîtriser les briques élémentaires du graphe de connaissances.', '<p>Un triplet relie une ressource sujet par un prédicat à un objet (ressource ou littéral typé).</p>', 780),
                        $this->lesson('owa-una-profils-owl2', 'OWA, absence de UNA et profils OWL 2', 'Comprendre ce qui différencie un raisonneur OWL d’une base SQL.', '<p>L’hypothèse du monde ouvert est la cause n°1 de surprise pour les développeurs SQL découvrant Protégé.</p>', 720),
                    ],
                    'questions' => [
                        $this->q('De quoi est composé un triplet RDF ?', 'D’un sujet, d’un prédicat et d’un objet', ['D’une table, d’une ligne et d’une colonne', 'D’une classe CSS et d’un sélecteur', 'D’une clé publique et d’une clé privée']),
                        $this->q('Que signifie l’hypothèse du monde ouvert (OWA) ?', 'Un fait absent n’est pas supposé faux, il est simplement inconnu', ['Toute table est publique', 'Un fait absent est automatiquement faux', 'Les classes sont toutes identiques']),
                        $this->q('Quel format RDF est le plus lisible par un humain pour rédiger des ontologies ?', 'Turtle (.ttl)', ['BMP', 'MP4', 'ZIP']),
                        $this->q('Quel profil OWL 2 est privilégié pour les grandes hiérarchies biomédicales ?', 'OWL 2 EL', ['HTML5', 'SQL92', 'OWL Full']),
                        $this->q('Quel mot-clé OWL déclare explicitement que deux individus sont distincts ?', 'owl:differentFrom', ['rdfs:label', 'owl:sameAs', 'rdf:type']),
                        $this->q('À quoi sert une question de compétence (competency question) ?', 'Définir précisément ce que l’ontologie doit permettre d’inférer et d’interroger', ['Remplacer la sauvegarde du fichier', 'Choisir la couleur de l’interface Protégé', 'Désactiver le raisonneur']),
                        $this->q('Que signifie le préfixe `@prefix` en Turtle ?', 'Définir un raccourci pour un espace de noms IRI', ['Créer une boucle conditionnelle', 'Supprimer une classe', 'Lancer un serveur HTTP']),
                        $this->q('Quelle extension ajoute un langage de contraintes logiques au-dessus de RDFS ?', 'OWL 2', ['CSS3', 'JSONP', 'CSV']),
                        $this->q('Que signifie l’absence d’UNA (Unique Name Assumption) ?', 'Deux URI différentes peuvent désigner la même entité réelle', ['Chaque utilisateur n’a qu’un mot de passe', 'Les classes ne peuvent pas avoir de label', 'Un littéral ne peut pas être traduit']),
                        $this->q('Quel outil open source de référence (Stanford) permet d’éditer des ontologies OWL 2 ?', 'Protégé 5', ['Audacity', 'GIMP', 'FileZilla']),
                    ],
                ],
                [
                    'slug' => 'classes-proprietes-protege',
                    'title' => 'Classes, propriétés et individus dans Protégé 5',
                    'is_paid' => false,
                    'price' => null,
                    'chapter_summary' => 'Construire une taxonomie propre, configurer Object/Data Properties et leurs propriétés algébriques.',
                    'objectives' => ['Créer hiérarchies de classes et disjonctions dans Protégé 5', 'Configurer domaines, co-domaines et caractéristiques (transitive, symétrique, fonctionnelle)', 'Annoter les entités avec rdfs:label et rdfs:comment multilingues'],
                    'project_title' => 'Taxonomie et propriétés sous Protégé 5',
                    'project_description' => 'Construisez le squelette d’ontologie dans Protégé 5 : 20 classes, disjonctions pertinentes, 8 object properties, 6 data properties typées (xsd:string, xsd:integer, xsd:dateTime) et annotations FR/EN.',
                    'deadline_days' => 6,
                    'points' => 150,
                    'html' => <<<'HTML'
<h2>Bonnes pratiques de nommage et d’annotation dans Protégé 5</h2>
<ul>
<li><strong>Classes</strong> : singulier en <em>PascalCase</em> (ex. <code>Enseignant</code>, <code>UniteEnseignement</code>).</li>
<li><strong>Propriétés</strong> : <em>camelCase</em> orienté verbe (ex. <code>enseigneCours</code>, <code>aPourPrerequis</code>, <code>creditECTS</code>).</li>
<li><strong>Annotations obligatoires</strong> : renseignez <code>rdfs:label</code> (FR/EN) et <code>rdfs:comment</code> pour documenter le sens exact.</li>
<li><strong>Disjonctions</strong> : déclarez <code>DisjointWith</code> entre classes mutuellement exclusives (ex. <code>Etudiant</code> et <code>Salle</code>).</li>
</ul>
<h2>Propriétés algébriques des Object Properties</h2>
<ul>
<li><strong>Functional</strong> : au plus une valeur (ex. <code>aPourResponsable</code>).</li>
<li><strong>InverseOf</strong> : relie <code>enseigne</code> et <code>estEnseignePar</code>.</li>
<li><strong>Transitive</strong> : si A précède B et B précède C, alors A précède C (ex. <code>estSousPartieDe</code>).</li>
<li><strong>Symmetric</strong> : si A collabore avec B, alors B collabore avec A.</li>
</ul>
HTML,
                    'lessons' => [
                        $this->lesson('protege-classes-disjonctions', 'Créer classes, annotations FR/EN et disjonctions', 'Éviter les ambiguïtés et hiérarchies confuses dans Protégé.', '<p>N’oubliez jamais la disjonction des classes sœurs exclusives : sans elle, le raisonneur accepte qu’un individu appartienne aux deux.</p>', 840),
                        $this->lesson('protege-object-data-properties', 'Object Properties, Data Properties et caractéristiques', 'Exploiter inverseOf, transitivité, symétrie et fonctionnalité.', '<p>Attention à ne pas sur-contraindre les domaines/co-domaines : ils déclenchent des inférences de type automatiques !</p>', 840),
                    ],
                    'questions' => [
                        $this->q('Dans Protégé, que relie une Object Property ?', 'Deux individus entre eux', ['Un individu à un nombre entier', 'Une classe à un fichier PNG', 'Un préfixe à un port TCP']),
                        $this->q('Dans Protégé, que relie une Data Property ?', 'Un individu à une valeur littérale typée (string, integer, date…)', ['Deux classes entre elles', 'Deux serveurs DNS', 'Deux ontologies distantes uniquement']),
                        $this->q('Si `aPourPrerequis` est transitive, que déduit le raisonneur si A→B et B→C ?', 'A aPourPrerequis C', ['C est disjoint de A', 'B est supprimé', 'A est équivalent à B']),
                        $this->q('Que signifie déclarer deux classes `DisjointWith` ?', 'Aucun individu ne peut appartenir simultanément aux deux classes', ['Les deux classes doivent fusionner', 'Elles partagent exactement les mêmes individus', 'Elles sont masquées dans Protégé']),
                        $this->q('Quelle caractéristique indique qu’un individu a au plus une cible par cette propriété ?', 'Functional', ['Symmetric', 'Reflexive', 'Annotation']),
                        $this->q('À quoi sert la propriété `owl:inverseOf` ?', 'Définir le lien inverse automatique entre deux Object Properties', ['Supprimer un individu', 'Crypter un fichier TTL', 'Calculer une moyenne SQL']),
                        $this->q('Quelle annotation standard stocke le libellé lisible multilingue ?', 'rdfs:label', ['owl:Nothing', 'xsd:boolean', 'rdf:List']),
                        $this->q('Que fait un `Domain` trop restrictif sur une propriété OWL ?', 'Il classe automatiquement tout sujet qui l’utilise dans la classe du domaine', ['Il génère un fichier PDF', 'Il bloque le chargement de Protégé', 'Il supprime les sous-classes']),
                        $this->q('Quelle convention de nommage est recommandée pour les classes OWL ?', 'PascalCase au singulier', ['snake_case au pluriel', 'MAJUSCULES avec espaces', 'Noms aléatoires']),
                        $this->q('Quel type XSD convient pour un nombre de crédits ?', 'xsd:integer', ['xsd:anyURI', 'xsd:boolean', 'rdfs:Literal uniquement']),
                    ],
                ],
                [
                    'slug' => 'axiomes-restrictions-owl2',
                    'title' => 'Axiomes, restrictions existentielles/universelles et classes définies',
                    'is_paid' => true,
                    'price' => 19.00,
                    'chapter_summary' => 'Maîtriser la syntaxe Manchester OWL (some, only, min/max/exactly) et distinguer SubClassOf vs EquivalentTo.',
                    'objectives' => ['Écrire des restrictions some, only et cardinalités qualifiées', 'Différencier classes primitives (SubClassOf) et classes définies (EquivalentTo)', 'Modéliser fermetures (closure axioms) pour éviter les surprises de l’OWA'],
                    'project_title' => 'Définitions formelles en Manchester Syntax',
                    'project_description' => 'Transformez 5 règles métier complexes en classes définies (`EquivalentTo`) avec restrictions `some`, `only` et cardinalités qualifiées. Expliquez chaque axiome.',
                    'deadline_days' => 7,
                    'points' => 200,
                    'html' => <<<'HTML'
<h2>Conditions nécessaires vs nécessaires et suffisantes</h2>
<ul>
<li><strong><code>SubClassOf</code></strong> (condition nécessaire) : tout <em>CoursCertifiant</em> possède une évaluation. Ne permet pas de classer automatiquement un cours dans cette classe.</li>
<li><strong><code>EquivalentTo</code></strong> (classe définie) : un <em>CoursCertifiant</em> est <strong>exactement</strong> un <code>Cours and (aPourEvaluation some Evaluation)</code>. Le raisonneur reclasse automatiquement tout individu qui vérifie l’expression !</li>
</ul>
<h2>Syntaxe Manchester essentielle dans Protégé 5</h2>
<pre><code>CoursAvance EquivalentTo:
    Cours and (aPourPrerequis min 2 Cours)

CoursPureEnLigne EquivalentTo:
    Cours and (aModalite some ModaliteEnLigne)
          and (aModalite only ModaliteEnLigne)</code></pre>
<p>L’association <code>some</code> + <code>only</code> forme un <strong>axiome de fermeture</strong> (<em>closure axiom</em>) indispensable en monde ouvert pour interdire toute valeur inattendue.</p>
HTML,
                    'lessons' => [
                        $this->lesson('some-only-closure', 'Restrictions some, only et axiomes de fermeture', 'Maîtriser la logique de description derrière Protégé.', '<p>Souvenez-vous : <code>only</code> est vrai même s’il n’y a aucune valeur (vacuously true) ! Associez-le souvent à <code>some</code>.</p>', 900),
                        $this->lesson('equivalent-to-vs-subclass', 'Classes primitives vs classes définies (EquivalentTo)', 'Activer la classification automatique par le raisonneur.', '<p>Les classes définies sont le cœur de la valeur d’OWL 2.</p>', 840),
                    ],
                    'questions' => [
                        $this->q('Que permet `EquivalentTo` par rapport à un simple `SubClassOf` ?', 'Reclasser automatiquement tout individu ou classe satisfaisant les conditions', ['Supprimer les annotations', 'Désactiver les disjonctions', 'Éviter de sauvegarder']),
                        $this->q('Que signifie `aModalite some EnLigne` ?', 'Il existe au moins une relation aModalite vers un individu de type EnLigne', ['Toutes les modalités sont en ligne', 'Aucune modalité n’est en ligne', 'Exactement dix modalités']),
                        $this->q('Quel est le rôle d’un axiome de fermeture (`some` + `only`) ?', 'Garantir l’existence d’au moins une valeur tout en interdisant les valeurs hors de l’ensemble autorisé', ['Autoriser tout type inconnu', 'Accélérer le réseau Wi-Fi', 'Convertir en CSV']),
                        $this->q('Que signifie `aPourPrerequis min 2 Cours` ?', 'Au moins deux prérequis distincts de type Cours', ['Au plus deux cours', 'Zéro prérequis', 'Exactement un cours']),
                        $this->q('Sous l’OWA, `p only A` est-il satisfait si l’individu n’a aucune relation `p` ?', 'Oui (vrai par vacuité)', ['Non, jamais', 'Cela supprime l’individu', 'Protégé plante']),
                        $this->q('Quelle syntaxe conviviale utilise Protégé 5 pour saisir des expressions de classe ?', 'Manchester OWL Syntax', ['Regex POSIX', 'LaTeX mathématique', 'CSS Grid']),
                        $this->q('Que produit une classe définie contradictoire avec une disjonction ?', 'Une classe insatisfiable (sous-classe de owl:Nothing)', ['Une classe prioritaire', 'Un index SQL', 'Un nouveau namespace']),
                        $this->q('Quelle expression traduit « exactement 1 responsable » ?', 'aPourResponsable exactly 1 Enseignant', ['aPourResponsable some Enseignant', 'aPourResponsable only Enseignant', 'aPourResponsable max 10 Enseignant']),
                        $this->q('Quel mot-clé permet d’énumérer une classe fermée d’individus fixes ?', 'OneOf ({ind1, ind2})', ['UnionOf', 'SameAs', 'SubPropertyOf']),
                        $this->q('Pourquoi tester la classification dès qu’on ajoute un `EquivalentTo` ?', 'Vérifier immédiatement les inférences attendues et détecter les effets de bord', ['Pour augmenter la taille du fichier', 'Pour changer la langue', 'Pour supprimer les individus']),
                    ],
                ],
                [
                    'slug' => 'raisonnement-hermit-validation-publication',
                    'title' => 'Raisonnement (HermiT/Pellet), débogage et export pour la production',
                    'is_paid' => true,
                    'price' => 24.00,
                    'chapter_summary' => 'Lancer HermiT, expliquer les incohérences, vérifier les règles SWRL et publier une ontologie propre.',
                    'objectives' => ['Exécuter HermiT et interpréter la vue Inferred', 'Déboguer une ontologie incohérente avec Explanations', 'Exporter et versionner l’ontologie (Turtle, RDF/XML, JSON-LD)'],
                    'project_title' => 'Ontologie académique validée et documentée',
                    'project_description' => 'Remettez l’ontologie finale (.ttl et .owl) passée sans erreur au raisonneur HermiT, accompagnée d’un jeu d’individus de test, des inférences obtenues et d’une documentation HTML (ex. WIDOCO).',
                    'deadline_days' => 8,
                    'points' => 250,
                    'html' => <<<'HTML'
<h2>Exécuter et exploiter les raisonneurs dans Protégé 5</h2>
<p>Activez <strong>Reasoner → HermiT</strong> (ou Pellet) puis <strong>Start reasoner</strong>. Protégé compare la hiérarchie <em>Asserted</em> (écrite à la main) et la hiérarchie <em>Inferred</em> (déduite logiquement).</p>
<h2>Déboguer une classe rouge (<code>owl:Nothing</code>)</h2>
<p>Cliquez sur le point d’interrogation <code>?</code> (<em>Explanation</em>) à côté d’un axiome incohérent : Protégé affiche l’ensemble minimal d’axiomes responsables de la contradiction. Corrigez la cause logique plutôt que de supprimer la disjonction.</p>
<h2>Publication et réutilisation</h2>
<ul>
<li>Versionnez le fichier <code>.ttl</code> dans Git avec un numéro de version (<code>owl:versionInfo</code>).</li>
<li>Publiez la documentation lisible par des humains (ex. WIDOCO) et testez le chargement dans un triplestore (Apache Jena Fuseki ou GraphDB).</li>
</ul>
HTML,
                    'lessons' => [
                        $this->lesson('hermit-explanations', 'Lancer HermiT/Pellet et lire les Explanations', 'Corriger proprement toute inconsistance ou classe insatisfiable.', '<p>Vérifiez toujours les deux indicateurs : <strong>consistance globale</strong> et <strong>absence de classes rouges</strong>.</p>', 840),
                        $this->lesson('export-ttl-widoco-fuseki', 'Exporter en Turtle/JSON-LD et charger dans Fuseki', 'Passer de Protégé à une ontologie exploitable en production.', '<p>Le format Turtle (<code>.ttl</code>) produit des diffs Git propres lors des revues en équipe.</p>', 780),
                    ],
                    'questions' => [
                        $this->q('Quel est l’indicateur d’une classe logique impossible après raisonnement ?', 'Elle apparaît comme équivalente à owl:Nothing (en rouge)', ['Elle passe en vert', 'Elle disparaît de la mémoire RAM', 'Son label est traduit']),
                        $this->q('Quel outil intégré à Protégé affiche le sous-ensemble minimal d’axiomes causant une erreur ?', 'Explanation (icône ?)', ['Search bar', 'Font switcher', 'Color picker']),
                        $this->q('Quelle différence entre les vues Asserted et Inferred ?', 'Asserted montre ce que vous avez écrit ; Inferred ajoute ce que le raisonneur a déduit', ['Inferred supprime les classes', 'Asserted ne montre que les individus', 'Aucune différence']),
                        $this->q('Quel raisonneur open source est nativement fourni dans Protégé 5 ?', 'HermiT', ['Composer', 'Nginx', 'Redis']),
                        $this->q('Quelle propriété OWL documente le numéro de version d’une ontologie ?', 'owl:versionInfo', ['rdfs:domain', 'xsd:int', 'owl:disjointWith']),
                        $this->q('Quel triplestore open source d’Apache permet d’exposer l’ontologie via SPARQL ?', 'Apache Jena Fuseki', ['Memcached', 'Supervisor', 'Vite']),
                        $this->q('Quel format JSON standard représente du RDF lié pour le Web moderne ?', 'JSON-LD', ['INI', 'TOML', 'YAML uniquement']),
                        $this->q('Que risque-t-on si on supprime une disjonction juste pour faire disparaître une erreur ?', 'Accepter des modèles logiquement faux sans résoudre la vraie cause', ['Améliorer la sécurité', 'Accélérer les requêtes', 'Valider l’ontologie']),
                        $this->q('Quel outil génère automatiquement une documentation HTML professionnelle depuis un fichier OWL ?', 'WIDOCO', ['Pint', 'Tailwind', 'Docker']),
                        $this->q('Pourquoi versionner une ontologie en Turtle dans Git ?', 'Suivre précisément chaque changement d’axiome par diff lisible', ['Éviter toute revue', 'Remplacer les raisonneurs', 'Désactiver les IRI']),
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function linuxFormation(): array
    {
        return [
            'slug' => 'linux-administration-moderne',
            'category' => 'devops-outils',
            'title' => 'Linux : administration système, sécurité et automatisation Bash',
            'subtitle' => 'Maîtrisez le shell, les permissions, systemd, SSH, le pare-feu et les scripts Bash robustes pour exploiter vos serveurs.',
            'excerpt' => 'Un parcours pratique pour administrer des serveurs Ubuntu/Debian modernes : navigation filesystem, droits POSIX, processus et systemd, réseau, SSH durci, UFW, journaux et automatisation.',
            'level' => 'Débutant à intermédiaire',
            'hours' => 32,
            'audience' => 'Développeurs web, futurs DevOps, administrateurs système et étudiants travaillant sur des serveurs Linux.',
            'prerequisites' => ['Utilisation de base d’un ordinateur', 'Aucun prérequis serveur exigé'],
            'outcomes' => [
                'Naviguer et manipuler fichiers, flux et pipelines en ligne de commande avec aisance',
                'Gérer utilisateurs, groupes, permissions POSIX (rwx, chmod, chown, sudo)',
                'Piloter services, journaux et ressources avec systemd, journalctl et ss',
                'Durcir un serveur SSH, configurer le pare-feu UFW et Fail2ban',
                'Écrire des scripts Bash sûrs et automatiser des tâches de sauvegarde via cron/timers',
            ],
            'capstone' => 'Provisionner et documenter un serveur Linux sécurisé (SSH par clé, UFW, utilisateur non-root sudo, service systemd, timer de sauvegarde et rotation de logs).',
            'tags' => ['Linux', 'Bash', 'SSH', 'systemd', 'Sécurité', 'DevOps'],
            'admission' => null,
            'modules' => [
                [
                    'slug' => 'shell-filesystem-pipelines',
                    'title' => 'Shell Linux, arborescence et maîtrise des pipelines',
                    'is_paid' => false,
                    'price' => null,
                    'chapter_summary' => 'Se repérer dans /etc, /var, /srv, /opt et combiner stdin/stdout/stderr avec grep, sed, awk et find.',
                    'objectives' => ['Comprendre la hiérarchie FHS (/etc, /var/log, /home, /srv)', 'Enchaîner filtres et redirections (|, >, 2>&1)', 'Rechercher rapidement fichiers et motifs avec find et grep'],
                    'project_title' => 'Diagnostic rapide d’un répertoire de logs',
                    'project_description' => 'Écrivez un enchaînement de commandes qui extrait les 10 IP générant le plus d’erreurs HTTP 404/500 dans un fichier de log Nginx et sauvegarde le résumé horodaté.',
                    'deadline_days' => 5,
                    'points' => 100,
                    'html' => <<<'HTML'
<h2>Repères essentiels de l’arborescence Linux</h2>
<ul>
<li><code>/etc</code> : fichiers de configuration système et services (Nginx, SSH, PHP).</li>
<li><code>/var/log</code> : journaux d’activité et d’erreurs.</li>
<li><code>/var/www</code> ou <code>/srv</code> : applications et données servies.</li>
<li><code>/tmp</code> : fichiers temporaires (purgés régulièrement).</li>
</ul>
<h2>Redirections et pipelines Unix</h2>
<pre><code># Extraire les 10 IPs les plus fréquentes en erreur 500
grep ' 500 ' /var/log/nginx/access.log \
  | awk '{print $1}' \
  | sort | uniq -c | sort -nr | head -n 10</code></pre>
<p>Maîtrisez les trois flux : <code>stdin (0)</code>, <code>stdout (1)</code> et <code>stderr (2)</code>. Utilisez <code>2&gt;/dev/null</code> pour masquer le bruit d’erreurs mineures ou <code>2&gt;&amp;1</code> pour rediriger erreurs et sorties ensemble.</p>
HTML,
                    'lessons' => [
                        $this->lesson('fhs-et-navigation', 'Arborescence FHS et manipulation sûre de fichiers', 'Savoir exactement où vivent configurations, données et logs.', '<p>Vérifiez toujours votre chemin courant avec <code>pwd</code> avant d’exécuter une suppression récursive.</p>', 720),
                        $this->lesson('pipelines-grep-awk-find', 'Pipelines Unix : grep, awk, sort, uniq et find', 'Analyser logs et fichiers serveur sans outil lourd.', '<p>La philosophie Unix assemble de petits outils simples pour résoudre de gros diagnostics.</p>', 840),
                    ],
                    'questions' => [
                        $this->q('Quel répertoire Linux contient les fichiers de configuration des services ?', '/etc', ['/tmp', '/dev', '/proc']),
                        $this->q('Quel opérateur envoie la sortie standard d’une commande vers l’entrée de la suivante ?', '| (pipe)', ['&&', ';', '#']),
                        $this->q('Que signifie `2>&1` dans une commande Bash ?', 'Rediriger le flux d’erreurs (stderr) vers la sortie standard (stdout)', ['Supprimer le fichier', 'Lancer deux fois la commande', 'Ouvrir un port réseau']),
                        $this->q('Quelle commande recherche récursivement un motif texte dans un dossier ?', 'grep -rn "motif" /chemin', ['ls -la "motif"', 'chmod "motif"', 'mv "motif"']),
                        $this->q('Où sont généralement stockés les journaux système et serveurs ?', '/var/log', ['/bin', '/usr/bin', '/boot']),
                        $this->q('Que fait `head -n 20 fichier.log` ?', 'Affiche les 20 premières lignes du fichier', ['Supprime 20 lignes', 'Renomme le fichier', 'Affiche la taille du disque']),
                        $this->q('Quelle commande permet de suivre en temps réel la fin d’un log ?', 'tail -f /var/log/app.log', ['cat -r /var/log/app.log', 'rm -f /var/log/app.log', 'pwd']),
                        $this->q('Quelle option de `find` cible uniquement les fichiers normaux ?', '-type f', ['-type d', '-name *', '-delete']),
                        $this->q('Que fait `uniq -c` après un `sort` ?', 'Compte les occurrences consécutives identiques', ['Chiffre le fichier', 'Supprime le dossier', 'Redémarre le serveur']),
                        $this->q('Quel numéro de descripteur correspond à la sortie d’erreur standard (stderr) ?', '2', ['0', '1', '3']),
                    ],
                ],
                [
                    'slug' => 'utilisateurs-permissions-paquets',
                    'title' => 'Utilisateurs, permissions POSIX et gestion des paquets',
                    'is_paid' => false,
                    'price' => null,
                    'chapter_summary' => 'Maîtriser chmod, chown, sudo, moindre privilège et mises à jour de sécurité APT.',
                    'objectives' => ['Lire et modifier les permissions rwx (octal et symbolique)', 'Gérer comptes utilisateurs, groupes et sudoers proprement', 'Mettre à jour paquets et dépôts officiels avec apt'],
                    'project_title' => 'Configuration des droits d’une application web',
                    'project_description' => 'Créez un compte de déploiement dédié, configurez le groupe partagé avec www-data et appliquez des droits minimaux (jamais de chmod 777) sur un répertoire d’application simulé.',
                    'deadline_days' => 5,
                    'points' => 125,
                    'html' => <<<'HTML'
<h2>Lire les droits POSIX d’un coup d’œil</h2>
<p><code>-rw-r-----</code> signifie : propriétaire (<code>rw-</code> = 6), groupe (<code>r--</code> = 4), autres (<code>---</code> = 0) → <code>640</code>. Ne utilisez <strong>jamais</strong> <code>chmod 777</code> en production : accordez les permissions exactes au bon propriétaire/groupe.</p>
<pre><code>sudo chown -R deploy:www-data /var/www/app
sudo find /var/www/app -type d -exec chmod 755 {} \;
sudo find /var/www/app -type f -exec chmod 644 {} \;
sudo chmod -R ug+rwX /var/www/app/storage /var/www/app/bootstrap/cache</code></pre>
<h2>Mises à jour propres sur Debian/Ubuntu</h2>
<pre><code>sudo apt update &amp;&amp; sudo apt upgrade -y</code></pre>
HTML,
                    'lessons' => [
                        $this->lesson('chmod-chown-posix', 'Lire et appliquer permissions rwx, chmod et chown', 'Éliminer définitivement le réflexe chmod 777.', '<p>La permission <code>x</code> sur un répertoire autorise à le traverser ; sur un fichier, elle autorise à l’exécuter.</p>', 780),
                        $this->lesson('sudo-moindre-privilege', 'Comptes dédiés, groupes et sudo', 'Ne jamais travailler au quotidien directement en root.', '<p>Utilisez <code>visudo</code> pour éditer la configuration sudo sans risque de syntaxe bloquante.</p>', 660),
                    ],
                    'questions' => [
                        $this->q('Que signifie la permission octale `640` sur un fichier ?', 'Propriétaire rw-, groupe r--, autres aucun droit', ['Tout le monde peut exécuter', 'Seul root peut lire', 'Droits complets pour tous']),
                        $this->q('Pourquoi bannir `chmod 777` en production ?', 'Tout compte local peut lire, modifier ou exécuter le fichier sans restriction', ['Cela ralentit le CPU', 'Cela efface le fichier', 'Cela désactive HTTPS']),
                        $this->q('Quelle commande modifie à la fois le propriétaire et le groupe d’un fichier ?', 'chown user:groupe fichier', ['chmod user:groupe fichier', 'ls -l user fichier', 'apt install user']),
                        $this->q('Quel fichier définit de façon sûre les droits sudo via `visudo` ?', '/etc/sudoers', ['/var/log/sudo', '/tmp/root.txt', '/etc/hostname']),
                        $this->q('Que fait `apt update` avant un `apt upgrade` ?', 'Actualise l’index local des paquets disponibles', ['Supprime les utilisateurs', 'Redémarre le noyau', 'Formate le disque']),
                        $this->q('Que signifie le caractère `x` sur un répertoire ?', 'L’autorisation de traverser/entrer dans le répertoire', ['Supprimer le répertoire', 'Le compresser', 'Le partager en FTP']),
                        $this->q('Quelle commande ajoute un utilisateur existant au groupe `www-data` sans retirer ses autres groupes ?', 'usermod -aG www-data alice', ['usermod -G www-data alice', 'userdel alice', 'chmod www-data alice']),
                        $this->q('Quelle valeur octale correspond couramment à un fichier de configuration secret (.env) ?', '600 ou 640', ['777', '666', '755']),
                        $this->q('Quel commande affiche l’identité et les groupes de l’utilisateur courant ?', 'id', ['df -h', 'free -m', 'uname -a']),
                        $this->q('Pourquoi éviter de se connecter directement en tant que `root` ?', 'Limiter l’impact d’une erreur et tracer qui exécute chaque action via sudo', ['root ne peut pas installer de paquets', 'root n’a pas accès à /etc', 'Pour désactiver les logs']),
                    ],
                ],
                [
                    'slug' => 'systemd-reseau-ssh-ufw',
                    'title' => 'Processus, systemd, réseau, SSH durci et pare-feu UFW',
                    'is_paid' => true,
                    'price' => 19.00,
                    'chapter_summary' => 'Gérer services et journaux via systemctl/journalctl, diagnostiquer les ports avec ss et sécuriser SSH.',
                    'objectives' => ['Créer et piloter une unité systemd (ex. worker Laravel)', 'Consulter les journaux filtrés avec journalctl', 'Durcir sshd_config (clés Ed25519, sans mot de passe, sans root) et activer UFW'],
                    'project_title' => 'Service systemd et durcissement SSH/UFW',
                    'project_description' => 'Rédigez une unité systemd avec redémarrage automatique, une configuration sshd_config durcie et le plan de règles UFW minimal (22, 80, 443) avec procédure de test sans s’auto-bloquer.',
                    'deadline_days' => 7,
                    'points' => 200,
                    'html' => <<<'HTML'
<h2>Piloter les services avec systemd et journalctl</h2>
<pre><code>sudo systemctl status nginx
sudo systemctl restart php8.4-fpm
sudo journalctl -u laravel-worker.service -n 50 --no-pager</code></pre>
<h2>Durcir SSH avant d’ouvrir le serveur</h2>
<ol>
<li>Générez une paire de clés <strong>Ed25519</strong> : <code>ssh-keygen -t ed25519 -C "ops@domaine"</code>.</li>
<li>Copiez la clé publique et <strong>testez la connexion par clé dans un second terminal</strong> avant toute désactivation.</li>
<li>Dans <code>/etc/ssh/sshd_config</code> : <code>PermitRootLogin no</code> et <code>PasswordAuthentication no</code>.</li>
<li>Activez UFW : autorisez <code>OpenSSH</code>, <code>80/tcp</code> et <code>443/tcp</code>, puis <code>sudo ufw enable</code>.</li>
</ol>
HTML,
                    'lessons' => [
                        $this->lesson('systemd-journalctl-ss', 'Maîtriser systemctl, journalctl et ss -tulpn', 'Diagnostiquer rapidement un service arrêté ou un port occupé.', '<p>La commande <code>ss -tulpn</code> remplace avantageusement l’ancien <code>netstat</code>.</p>', 840),
                        $this->lesson('ssh-ufw-fail2ban', 'Clés SSH Ed25519, UFW et protection Fail2ban', 'Fermer les ports inutiles et bloquer le brute-force SSH.', '<p>Testez toujours votre nouvelle session SSH dans une fenêtre parallèle avant de fermer la session courante !</p>', 900),
                    ],
                    'questions' => [
                        $this->q('Quelle commande moderne liste les ports TCP/UDP en écoute et les processus associés ?', 'ss -tulpn', ['ping localhost', 'ls /etc', 'tar -xf']),
                        $this->q('Quel algorithme de clé SSH moderne est recommandé ?', 'Ed25519', ['DSA', 'MD5', 'RC4']),
                        $this->q('Quelle commande affiche les 100 dernières lignes de logs d’un service systemd ?', 'journalctl -u nom.service -n 100', ['systemctl delete nom', 'df -h nom', 'cat /etc/shadow']),
                        $this->q('Que désactive `PasswordAuthentication no` dans `sshd_config` ?', 'La connexion SSH par mot de passe (impose les clés)', ['Le pare-feu UFW', 'Le service Nginx', 'Les mises à jour APT']),
                        $this->q('Que faut-il toujours faire avant d’activer `ufw enable` à distance ?', 'Autoriser d’abord le port SSH pour ne pas se couper l’accès', ['Supprimer /etc/ssh', 'Redémarrer sans sauvegarder', 'Fermer son terminal']),
                        $this->q('Que signifie `PermitRootLogin no` ?', 'Interdire la connexion SSH directe en tant que root', ['Supprimer le compte root', 'Ouvrir tous les ports', 'Activer HTTP']),
                        $this->q('Quelle commande active un service systemd au démarrage du serveur ?', 'systemctl enable nom.service', ['systemctl mask nom.service', 'kill -9 nom', 'chmod +x nom']),
                        $this->q('Quel outil complémentaire bannit temporairement les IP faisant du brute-force SSH ?', 'Fail2ban', ['Vim', 'Nano', 'Composer']),
                        $this->q('Comment vérifier la syntaxe de `/etc/ssh/sshd_config` avant de recharger SSH ?', 'sudo sshd -t', ['sudo sshd --delete', 'ls /etc/ssh', 'uptime']),
                        $this->q('Quelle commande affiche l’espace disque disponible de façon lisible ?', 'df -h', ['free -h', 'whoami', 'date']),
                    ],
                ],
                [
                    'slug' => 'bash-automatisation-sauvegardes',
                    'title' => 'Scripting Bash robuste, cron et timers systemd',
                    'is_paid' => true,
                    'price' => 22.00,
                    'chapter_summary' => 'Écrire des scripts défensifs (`set -euo pipefail`), planifier les sauvegardes et surveiller les erreurs.',
                    'objectives' => ['Appliquer `set -euo pipefail`, guillemets stricts et gestion d’erreurs', 'Créer un script de sauvegarde MySQL + fichiers avec rétention automatique', 'Planifier via cron ou systemd timer et tester le script à blanc'],
                    'project_title' => 'Script de sauvegarde automatisé et testé',
                    'project_description' => 'Livrez un script Bash complet avec mode strict, vérification de dépendances, compression datée, rotation (14 jours), journalisation et fichier `.timer`/crontab associé.',
                    'deadline_days' => 7,
                    'points' => 225,
                    'html' => <<<'HTML'
<h2>Écrire un script Bash sûr pour la production</h2>
<pre><code>#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="/var/backups/app"
DATE="$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BACKUP_DIR"

# Sauvegarde MySQL compressée + rétention 14 jours
mysqldump --single-transaction --quick "$DB_NAME" | gzip &gt; "${BACKUP_DIR}/db_${DATE}.sql.gz"
find "$BACKUP_DIR" -name 'db_*.sql.gz' -mtime +14 -delete</code></pre>
<p>Protégez toujours vos variables entre guillemets doubles (<code>"$VAR"</code>) et vérifiez vos scripts avec <strong>ShellCheck</strong> avant de les déployer.</p>
HTML,
                    'lessons' => [
                        $this->lesson('bash-mode-strict', 'Mode strict (set -euo pipefail) et ShellCheck', 'Éviter les scripts silencieux qui continuent après une panne.', '<p><code>-e</code> stoppe sur erreur, <code>-u</code> refuse les variables non définies, <code>-o pipefail</code> propage les erreurs dans un pipeline.</p>', 840),
                        $this->lesson('cron-systemd-timers', 'Automatiser sauvegardes et rotations (cron / timers)', 'Planifier proprement et vérifier l’exécution réelle.', '<p>Les timers systemd offrent une journalisation native dans <code>journalctl</code> et une reprise en cas de redémarrage.</p>', 780),
                    ],
                    'questions' => [
                        $this->q('Que garantit `set -e` au début d’un script Bash ?', 'Arrêter le script dès qu’une commande retourne un code d’erreur non nul', ['Ignorer les erreurs', 'Lancer le script en boucle', 'Afficher le contenu de /etc']),
                        $this->q('Que fait `set -u` ?', 'Déclencher une erreur lorsqu’une variable non définie est utilisée', ['Supprimer les utilisateurs', 'Trier les lignes', 'Ouvrir un port']),
                        $this->q('À quoi sert `set -o pipefail` ?', 'Faire échouer un pipeline si n’importe quelle commande intermédiaire échoue', ['Écrire dans /dev/null', 'Accélérer grep', 'Désactiver les pipes']),
                        $this->q('Pourquoi entourer les variables de guillemets doubles `"$VAR"` ?', 'Éviter la coupure sur les espaces et les expansions involontaires (globbing)', ['Pour les rendre globales', 'Pour les chiffrer', 'Pour les transformer en entiers']),
                        $this->q('Quel outil analyse statiquement un script Bash pour détecter les pièges courants ?', 'ShellCheck', ['Pint', 'Prettier', 'ESLint']),
                        $this->q('Que signifie l’expression cron `0 2 * * *` ?', 'Tous les jours à 02h00', ['Toutes les 2 minutes', 'Le 2e jour du mois uniquement', 'Toutes les heures']),
                        $this->q('Quel drapeau `mysqldump` assure une sauvegarde cohérente InnoDB sans verrouiller toutes les tables ?', '--single-transaction', ['--drop-all', '--force-crash', '--no-data']),
                        $this->q('Que fait `find /backups -mtime +14 -delete` ?', 'Supprime les fichiers modifiés il y a plus de 14 jours', ['Crée 14 dossiers', 'Copie vers le cloud', 'Change les permissions']),
                        $this->q('Quel avantage offre un systemd timer par rapport à cron ?', 'Journalisation centralisée native dans journalctl et meilleure observabilité', ['Il fonctionne sans système d’exploitation', 'Il remplace SSH', 'Il chiffre automatiquement les e-mails']),
                        $this->q('Quelle première ligne indique l’interpréteur portable d’un script Bash ?', '#!/usr/bin/env bash', ['// bash', '<?bash', '/* bash */']),
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function daxPowerBiFormation(): array
    {
        return [
            'slug' => 'dax-power-bi-avance',
            'category' => 'analyse-de-donnees',
            'title' => 'DAX & Power BI : modélisation sémantique et analytique avancée',
            'subtitle' => 'Maîtrisez le schéma en étoile, le contexte d’évaluation, CALCULATE, Time Intelligence et l’optimisation VertiPaq.',
            'excerpt' => 'Écrivez des mesures DAX propres, justes et ultra-rapides pour Power BI / Microsoft Fabric : contextes de ligne et de filtre, CALCULATE, itérateurs X, Time Intelligence et diagnostic DAX Studio.',
            'level' => 'Intermédiaire à avancé',
            'hours' => 28,
            'audience' => 'Analystes BI, contrôleurs de gestion, data analysts et développeurs décisionnels utilisant Power BI.',
            'prerequisites' => ['Bases d’Excel ou Power BI Desktop', 'Compréhension des relations entre tables (1-N)'],
            'outcomes' => [
                'Concevoir un modèle sémantique en étoile (faits, dimensions, table Date dédiée)',
                'Distinguer précisément contexte de ligne, contexte de filtre et transition de contexte',
                'Écrire des mesures avancées avec CALCULATE, ALL, REMOVEFILTERS, VARIABLES (VAR/RETURN)',
                'Implémenter les calculs temporels (YTD, YoY, glissant 12 mois) fiables',
                'Mesurer et optimiser les requêtes lentes avec DAX Studio et l’analyseur de performances',
            ],
            'capstone' => 'Livrer un modèle sémantique Power BI en étoile documenté avec 15 mesures DAX (CA, marge, YoY, YTD, part du total, classement Top N) et rapport de performance.',
            'tags' => ['DAX', 'Power BI', 'BI', 'Fabric', 'Modélisation', 'Time Intelligence'],
            'admission' => [
                'title' => 'Test d’admission : Fondations Power BI & tables de données',
                'description' => 'Validez vos bases en modélisation tabulaire, relations 1-N, agrégations et logique de filtre avant le parcours DAX avancé.',
                'questions' => [
                    $this->q('Dans un schéma en étoile, que contient principalement une table de faits ?', 'Les événements mesurables (ventes, quantités, montants) et les clés étrangères vers les dimensions', ['Uniquement des couleurs de graphique', 'La liste des utilisateurs Windows', 'Les logos d’entreprise']),
                    $this->q('Quel type de relation est privilégié entre une dimension Date et une table de faits Ventes ?', 'Un-à-plusieurs (1 → *) à sens unique', ['Plusieurs-à-plusieurs bidirectionnelle partout', 'Aucune relation', 'Un-à-un']),
                    $this->q('Quelle différence entre une colonne calculée et une mesure DAX ?', 'La colonne est calculée à l’actualisation (stockée) ; la mesure est évaluée à la volée selon les filtres', ['Aucune différence', 'Une mesure occupe toujours plus de RAM', 'Une colonne ne peut pas contenir de nombre']),
                    $this->q('Quel outil prépare et nettoie les données avant le modèle DAX dans Power BI ?', 'Power Query (langage M)', ['CSS Grid', 'Nginx', 'Git']),
                    $this->q('Quelle fonction agrège la somme d’une colonne numérique ?', 'SUM()', ['COUNTROWS()', 'TRIM()', 'CONCAT()']),
                    $this->q('Pourquoi créer une table Calendrier (Date) dédiée et marquée comme table de dates ?', 'Fiabiliser tous les calculs temporels (YTD, YoY, cumul) même avec des jours sans ventes', ['Accélérer la souris', 'Remplacer la table Produits', 'Éviter les couleurs sombres']),
                    $this->q('Quelle opération divise sans risque d’erreur par zéro en DAX ?', 'DIVIDE(numérateur, dénominateur, 0)', ['num / den', 'SPLIT(num, den)', 'SUM(num, den)']),
                    $this->q('Que risque un filtre bidirectionnel généralisé dans un modèle complexe ?', 'Ambiguïtés de filtrage et dégradation des performances', ['Amélioration automatique de l’exactitude', 'Meilleure accessibilité WCAG', 'Suppression des doublons']),
                    $this->q('Quel type de valeur renvoie COUNTROWS(Table) ?', 'Le nombre de lignes visibles dans le contexte de filtre courant', ['La somme de toutes les colonnes', 'La moyenne des dates', 'Le poids du fichier PBIX']),
                    $this->q('Pourquoi nommer explicitement ses mesures et les ranger dans une table dédiée ?', 'Rendre le modèle lisible, maintenable et simple à explorer pour les métiers', ['Pour obliger la duplication', 'Pour désactiver les filtres', 'Pour contourner Power Query']),
                ],
            ],
            'modules' => [
                [
                    'slug' => 'modele-etoile-contexte-evaluation',
                    'title' => 'Modèle en étoile et contextes d’évaluation DAX',
                    'is_paid' => false,
                    'price' => null,
                    'chapter_summary' => 'Maîtriser schéma en étoile, table Date, contexte de ligne et contexte de filtre.',
                    'objectives' => ['Construire un schéma en étoile propre sans bi-directionnel superflu', 'Expliquer le contexte de ligne vs contexte de filtre', 'Utiliser VAR / RETURN pour lisibilité et performance'],
                    'project_title' => 'Modèle sémantique commercial en étoile',
                    'project_description' => 'Organisez faits (Ventes) et dimensions (Date, Produit, Client, Région) avec relations 1→* à direction unique et 6 mesures de base écrites avec VAR/RETURN et DIVIDE.',
                    'deadline_days' => 5,
                    'points' => 125,
                    'html' => <<<'HTML'
<h2>Les deux contextes qui expliquent 90 % du DAX</h2>
<ul>
<li><strong>Contexte de ligne</strong> : savoir sur <em>quelle ligne</em> on se trouve (colonnes calculées et itérateurs <code>SUMX</code>, <code>FILTER</code>, <code>AVERAGEX</code>). Ne filtre pas automatiquement les autres tables !</li>
<li><strong>Contexte de filtre</strong> : ensemble des filtres actifs provenant des visuels, segments (slicers) et relations avant le calcul de la mesure.</li>
</ul>
<h2>Écrire des mesures propres avec <code>VAR / RETURN</code></h2>
<pre><code>Marge % =
VAR CA = [Chiffre d'affaires]
VAR Cout = SUMX(Ventes, Ventes[Quantite] * Ventes[CoutUnitaire])
VAR Marge = CA - Cout
RETURN
    DIVIDE(Marge, CA, BLANK())</code></pre>
<p>Chaque variable est évaluée <strong>une seule fois</strong> dans son contexte : le code est à la fois plus lisible et plus rapide.</p>
HTML,
                    'lessons' => [
                        $this->lesson('dax-ligne-vs-filtre', 'Comprendre contexte de ligne vs contexte de filtre', 'La clé indispensable pour ne plus subir de totaux incompréhensibles.', '<p>Un <code>SUM(Ventes[Montant])</code> respecte le contexte de filtre ; <code>Ventes[Qte] * Ventes[PU]</code> nécessite un contexte de ligne.</p>', 840),
                        $this->lesson('dax-var-return-divide', 'Bonnes pratiques : VAR/RETURN, DIVIDE et formatage', 'Rédiger des mesures lisibles et sans répétition.', '<p>Préférez <code>BLANK()</code> plutôt que <code>0</code> lorsque l’absence de donnée doit masquer une ligne vide.</p>', 720),
                    ],
                    'questions' => [
                        $this->q('Quel intérêt principal offrent `VAR / RETURN` en DAX ?', 'Éviter de recalculer une expression plusieurs fois et clarifier la mesure', ['Supprimer le schéma en étoile', 'Exporter en PDF', 'Désactiver les relations']),
                        $this->q('Un contexte de ligne filtre-t-il automatiquement les autres tables ?', 'Non, seule la transition de contexte (CALCULATE ou mesure) le fait', ['Oui, toujours', 'Seulement le lundi', 'Uniquement en SQL']),
                        $this->q('Quelle fonction gère proprement une division par zéro en DAX ?', 'DIVIDE()', ['IFERROR_ZERO()', 'MOD()', 'ABS()']),
                        $this->q('Quel itérateur calcule une somme ligne par ligne d’une expression ?', 'SUMX()', ['SUM()', 'COUNT()', 'MIN()']),
                        $this->q('Que préférer pour ne pas fausser les moyennes par des zéros artificiels ?', 'Retourner BLANK() quand le dénominateur est vide', ['Retourner 999', 'Supprimer la dimension Date', 'Remplacer par texte "N/A"']),
                        $this->q('Dans quel sens circulent les filtres dans un schéma en étoile sain ?', 'Des dimensions (1) vers la table de faits (*)', ['De la table de faits vers les dimensions par défaut', 'Sans aucune relation', 'Uniquement vers les mesures']),
                        $this->q('Pourquoi éviter les tables « plates » géantes dans Power BI ?', 'Moins bonne compression VertiPaq, duplication de libellés et mesures Time Intelligence plus fragiles', ['Power BI interdit les colonnes texte', 'Les graphiques ne s’affichent plus', 'Les slicers sont bloqués']),
                        $this->q('Que retourne `RELATED(Produit[Categorie])` dans un contexte de ligne de Ventes ?', 'La catégorie associée au produit de la ligne courante via la relation 1→*', ['Toutes les catégories', 'Une erreur systématique', 'Le nombre de produits']),
                        $this->q('Quel rôle joue le moteur VertiPaq ?', 'Stocker et compresser les données en mémoire en mode colonnaire ultra-rapide', ['Dessiner les icônes SVG', 'Gérer les certificats TLS', 'Exécuter Bash']),
                        $this->q('Où créer idéalement les colonnes de nettoyage simples avant d’arriver en DAX ?', 'En amont dans la source SQL ou dans Power Query', ['Uniquement dans chaque graphique', 'Dans une mesure', 'Dans le titre du rapport']),
                    ],
                ],
                [
                    'slug' => 'calculate-modificateurs-filtres',
                    'title' => 'CALCULATE, transition de contexte et modificateurs de filtre',
                    'is_paid' => false,
                    'price' => null,
                    'chapter_summary' => 'Maîtriser la fonction la plus puissante du DAX : CALCULATE, REMOVEFILTERS, KEEPFILTERS et ALLSELECTED.',
                    'objectives' => ['Comprendre la transition de contexte déclenchée par CALCULATE', 'Calculer parts du total avec REMOVEFILTERS / ALLSELECTED', 'Éviter l’écrasement involontaire grâce à KEEPFILTERS'],
                    'project_title' => 'Parts du total et comparaisons par segment',
                    'project_description' => 'Créez les mesures : Part du CA global, Part du CA de la sélection (slicers actifs), CA Hors Promotion et CA Catégorie Électronique sans écraser les autres filtres.',
                    'deadline_days' => 6,
                    'points' => 175,
                    'html' => <<<'HTML'
<h2>CALCULATE : le chef d’orchestre du DAX</h2>
<p><code>CALCULATE</code> évalue une expression dans un contexte de filtre modifié : il peut <strong>ajouter</strong>, <strong>remplacer</strong> ou <strong>supprimer</strong> des filtres, et réalise une <strong>transition de contexte</strong> lorsqu’il est appelé dans un contexte de ligne.</p>
<pre><code>Part du CA Sélection % =
VAR CA = [Chiffre d'affaires]
VAR TotalSelection =
    CALCULATE([Chiffre d'affaires], ALLSELECTED(Produit))
RETURN
    DIVIDE(CA, TotalSelection)

CA Produits Actifs =
CALCULATE(
    [Chiffre d'affaires],
    KEEPFILTERS(Produit[Statut] = "Actif")
)</code></pre>
<p>Préférez <code>REMOVEFILTERS()</code> à <code>ALL()</code> lorsque votre unique intention est de lever un filtre : l’intention est immédiatement lisible.</p>
HTML,
                    'lessons' => [
                        $this->lesson('calculate-removefilters-allselected', 'REMOVEFILTERS vs ALLSELECTED pour les ratios %', 'Choisir le bon dénominateur pour les parts du total.', '<p><code>ALLSELECTED</code> respecte les segments (slicers) de l’utilisateur ; <code>REMOVEFILTERS</code> ignore tout filtre sur la colonne ou table ciblée.</p>', 900),
                        $this->lesson('keepfilters-transition', 'KEEPFILTERS et transition de contexte expliquée', 'Éviter les surprises dans les matrices et totaux.', '<p>Un filtre booléen dans <code>CALCULATE</code> écrase par défaut les filtres existants sur la même colonne ; <code>KEEPFILTERS</code> en fait une intersection.</p>', 840),
                    ],
                    'questions' => [
                        $this->q('Que fait `KEEPFILTERS(Produit[Statut] = "Actif")` dans `CALCULATE` ?', 'Intersecte la condition avec le filtre déjà présent au lieu de l’écraser', ['Supprime la table Produit', 'Ignore tous les slicers', 'Remplace NULL par 0']),
                        $this->q('Quelle fonction exprime le plus clairement la suppression de filtres sans retourner de table ?', 'REMOVEFILTERS()', ['FILTER()', 'VALUES()', 'ROW()']),
                        $this->q('Quelle fonction respecte les filtres sélectionnés dans un slicer tout en retirant le filtre de la ligne du visuel ?', 'ALLSELECTED()', ['REMOVEFILTERS()', 'SUM()', 'TODAY()']),
                        $this->q('Quelle fonction est appelée automatiquement autour d’une référence de mesure dans un itérateur ?', 'CALCULATE (transition de contexte)', ['DIVIDE', 'FORMAT', 'COALESCE']),
                        $this->q('Quel piège comporte `FILTER(ALL(Ventes), ...)` sur une grande table de faits ?', 'Itérer sur toute la table de faits au lieu de filtrer uniquement la petite colonne/dimension', ['Aucun, c’est toujours optimal', 'Cela efface la base SQL', 'Cela désactive DAX']),
                        $this->q('Dans `CALCULATE`, plusieurs arguments filtres sont combinés avec quel opérateur logique ?', 'ET (AND)', ['OU (OR)', 'XOR', 'NOT']),
                        $this->q('À quoi sert `USERELATIONSHIP()` dans `CALCULATE` ?', 'Activer ponctuellement une relation inactive (ex. date d’expédition vs date de commande)', ['Créer une nouvelle table', 'Supprimer une clé étrangère', 'Masquer une page']),
                        $this->q('Que se passe-t-il si vous appelez une mesure dans une colonne calculée ?', 'Elle déclenche une transition de contexte sur la ligne courante', ['Elle retourne toujours 0', 'Elle supprime la colonne', 'Elle échoue systématiquement']),
                        $this->q('Quel modificateur empêche un filtre sur `Region` d’être modifié ?', 'KEEPFILTERS()', ['VALUES()', 'ISBLANK()', 'SELECTEDVALUE()']),
                        $this->q('Que retourne `SELECTEDVALUE(Annee[Annee], "Toutes")` si plusieurs années sont sélectionnées ?', '"Toutes" (la valeur de repli)', ['La somme des années', 'Une erreur fatale', 'La première année']),
                    ],
                ],
                [
                    'slug' => 'time-intelligence-dax-patterns',
                    'title' => 'Time Intelligence : YTD, YoY, glissant 12 mois et semaines ISO',
                    'is_paid' => true,
                    'price' => 19.00,
                    'chapter_summary' => 'Construire des comparaisons temporelles fiables avec une table Date continue.',
                    'objectives' => ['Implémenter YTD, QTD, MTD, N-1 et écart YoY %', 'Calculer une moyenne ou somme glissante sur 12 mois (R12M)', 'Gérer les périodes partielles sans comparer 3 mois à 12 mois'],
                    'project_title' => 'Suite Time Intelligence complète',
                    'project_description' => 'Construisez un rapport de tendance mensuelle incluant CA, CA N-1, Écart YoY %, YTD, YTD N-1 et Cumul glissant 12 mois, vérifié sur une année en cours incomplète.',
                    'deadline_days' => 6,
                    'points' => 200,
                    'html' => <<<'HTML'
<h2>Prérequis absolu : une table Date continue</h2>
<p>Les fonctions de Time Intelligence exigent une table calendrier sans trou, couvrant des années civiles complètes, avec une colonne <code>Date</code> unique et marquée comme <em>Table de dates</em>.</p>
<pre><code>CA N-1 =
CALCULATE([Chiffre d'affaires], SAMEPERIODLASTYEAR('Date'[Date]))

CA YoY % =
VAR Actuel = [Chiffre d'affaires]
VAR Precedent = [CA N-1]
RETURN
    DIVIDE(Actuel - Precedent, Precedent)

CA Glissant 12M =
CALCULATE(
    [Chiffre d'affaires],
    DATESINPERIOD('Date'[Date], MAX('Date'[Date]), -12, MONTH)
)</code></pre>
HTML,
                    'lessons' => [
                        $this->lesson('ytd-yoy-glissant', 'Patterns TOTALYTD, SAMEPERIODLASTYEAR et DATESINPERIOD', 'Produire des comparaisons temporelles justes et dynamiques.', '<p>Vérifiez toujours les totaux sur une année incomplète pour ne pas biaiser les écarts YoY.</p>', 840),
                    ],
                    'questions' => [
                        $this->q('Quelle condition est indispensable pour que `SAMEPERIODLASTYEAR` fonctionne correctement ?', 'Une table Date continue sans trous de dates et marquée comme table de dates', ['Une relation N-N', 'Un graphique 3D', 'Une table sans date']),
                        $this->q('Que calcule `TOTALYTD([CA], \'Date\'[Date])` ?', 'Le cumul depuis le début de l’année jusqu’à la date courante du contexte', ['La moyenne mensuelle', 'Le total de l’année prochaine', 'Le nombre de clients']),
                        $this->q('Quelle fonction sélectionne une fenêtre glissante de 12 mois en arrière ?', 'DATESINPERIOD()', ['YEAR()', 'TODAY()', 'FIRSTDATE()']),
                        $this->q('Comment calculer proprement le taux de croissance YoY % ?', 'DIVIDE([CA] - [CA N-1], [CA N-1])', ['[CA] / [CA N-1]', '[CA] - [CA N-1]', 'SUM([CA])']),
                        $this->q('Quel piège arrive lorsqu’on compare une année en cours (partielle) à N-1 complète ?', 'Une baisse apparente artificiellement gonflée si l’on ne borne pas N-1 à la même date', ['Aucun piège', 'Les chiffres doublent', 'Power BI corrige toujours seul']),
                        $this->q('Que retourne `DATEADD(\'Date\'[Date], -1, MONTH)` ?', 'Le même intervalle de dates décalé d’un mois en arrière', ['La date du jour + 1', 'Le nombre de jours du mois', 'Le nom du mois']),
                        $this->q('Quelle fonction récupère la dernière date de vente réellement présente dans les faits ?', 'MAX(Ventes[DateCommande])', ['MIN(Produit[Id])', 'COUNT(Client[Id])', 'NOW()']),
                        $this->q('Pour un exercice fiscal clôturant le 30 juin, que passer à `TOTALYTD` ?', 'Le paramètre optionnel `year_end_date = "30/06"`', ['Changer la langue Windows', 'Supprimer janvier–juin', 'Multiplier par 2']),
                        $this->q('Quel avantage offre une table `Date` générée en Power Query ou SQL ?', 'Disponibilité immédiate des attributs Année, Trimestre, Mois, Semaine ISO et indicateurs', ['Aucune compression', 'Remplace les mesures', 'Supprime le besoin de faits']),
                        $this->q('Quel outil DAX retourne le dernier jour de l’année courante ?', 'ENDOFYEAR()', ['STARTOFMONTH()', 'TODAY()', 'WEEKDAY()']),
                    ],
                ],
                [
                    'slug' => 'optimisation-dax-studio-vertipaq',
                    'title' => 'Performance VertiPaq, DAX Studio et bonnes pratiques avancées',
                    'is_paid' => true,
                    'price' => 24.00,
                    'chapter_summary' => 'Réduire la cardinalité, lire les Server Timings dans DAX Studio et éliminer les goulots Formula Engine.',
                    'objectives' => ['Identifier les colonnes haute cardinalité dans VertiPaq Analyzer', 'Mesurer Storage Engine (SE) vs Formula Engine (FE) dans DAX Studio', 'Remplacer les mesures coûteuses (IF avec BLANK/0, filtres de table entière)'],
                    'project_title' => 'Rapport d’audit et d’optimisation DAX',
                    'project_description' => 'Optimisez 3 mesures lentes d’un modèle Power BI, fournissez les mesures de temps avant/après relevées dans DAX Studio et justifiez vos réductions de cardinalité.',
                    'deadline_days' => 7,
                    'points' => 250,
                    'html' => <<<'HTML'
<h2>Comprendre les deux moteurs DAX</h2>
<ul>
<li><strong>Storage Engine (SE)</strong> : multi-threadé, ultra-rapide sur les colonnes compressées VertiPaq.</li>
<li><strong>Formula Engine (FE)</strong> : mono-threadé, gère la logique complexe. Les requêtes lentes passent trop de temps dans le FE ou génèrent des <em>callbacks</em> coûteux.</li>
</ul>
<h2>Gains immédiats de performance</h2>
<ul>
<li>Supprimez les colonnes inutiles et séparez les <code>DateTime</code> en <code>Date</code> + <code>Heure</code> (baisse drastique de cardinalité).</li>
<li>Filtrez toujours les <strong>colonnes</strong> (<code>ALL(Table[Col])</code>), pas les tables entières.</li>
<li>Évitez <code>IFERROR()</code> et les mesures qui retournent <code>0</code> au lieu de <code>BLANK()</code> sur des matrices géantes.</li>
</ul>
HTML,
                    'lessons' => [
                        $this->lesson('dax-studio-se-fe', 'Lire Server Timings et VertiPaq Analyzer dans DAX Studio', 'Diagnostiquer précisément pourquoi un visuel Power BI est lent.', '<p>Un bon objectif est d’exécuter l’essentiel du travail dans le Storage Engine en moins de 300 ms.</p>', 900),
                    ],
                    'questions' => [
                        $this->q('Quel facteur pèse le plus lourd sur la mémoire du modèle VertiPaq ?', 'La cardinalité (nombre de valeurs distinctes) des colonnes', ['La couleur des graphiques', 'Le nom des mesures', 'La taille du moniteur']),
                        $this->q('Quelle différence entre Storage Engine (SE) et Formula Engine (FE) ?', 'Le SE est multi-threadé et rapide ; le FE est mono-threadé pour la logique complexe', ['Le FE est stocké sur disque USB', 'Le SE dessine les cartes', 'Ils sont identiques']),
                        $this->q('Quel outil communautaire de référence permet d’analyser les requêtes DAX et VertiPaq ?', 'DAX Studio', ['Notepad', 'Postman', 'Paint']),
                        $this->q('Pourquoi séparer une colonne `DateTime` précise à la seconde en `Date` et `Heure` ?', 'Réduire fortement la cardinalité et améliorer la compression mémoire', ['Multiplier la taille du PBIX', 'Supprimer les ventes', 'Désactiver les filtres']),
                        $this->q('Que provoque une mesure qui force `0` au lieu de `BLANK()` dans une matrice à deux grandes dimensions ?', 'Une explosion du nombre de lignes matérialisées et un ralentissement fort', ['Une accélération 10x', 'Une compression totale', 'Aucun effet']),
                        $this->q('Que recommande-t-on plutôt que `FILTER(GrandeTable, GrandeTable[Col] = "X")` ?', 'Filtrer directement la colonne : `GrandeTable[Col] = "X"`', ['Dupliquer la table', 'Ajouter 10 relations', 'Utiliser un camembert']),
                        $this->q('Quel outil natif de Power BI Desktop mesure le temps de rendu de chaque visuel ?', 'Performance Analyzer (Analyseur de performances)', ['Menu Police', 'Zoom page', 'Thème clair']),
                        $this->q('Que signifie un grand nombre de requêtes `CallbackDataID` dans DAX Studio ?', 'Le Storage Engine doit rappeler fréquemment le Formula Engine (coûteux)', ['Le fichier est compressé à 100 %', 'Aucune donnée', 'Le réseau est débranché']),
                        $this->q('Quelle bonne pratique réduit le temps de rafraîchissement d’une table de faits ?', 'Supprimer les colonnes techniques inutilisées dès Power Query', ['Les laisser toutes en texte', 'Désactiver le cache', 'Créer 50 colonnes calculées']),
                        $this->q('À quoi sert `EVALUATE` dans DAX Studio ?', 'Exécuter une requête DAX retournant une table pour tester et mesurer les mesures', ['Supprimer une mesure', 'Créer un utilisateur', 'Changer de thème']),
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sparqlFormation(): array
    {
        return [
            'slug' => 'sparql-web-semantique',
            'category' => 'web-semantique',
            'title' => 'SPARQL 1.1 & graphes de connaissances RDF en pratique',
            'subtitle' => 'Interrogez, filtrez, agrégez et mettez à jour des graphes RDF (Wikidata, DBpedia, Fuseki, GraphDB).',
            'excerpt' => 'Maîtrisez le langage standard du Web de données : SELECT/CONSTRUCT/ASK, OPTIONAL, FILTER, PROPERTY PATHS, agrégations, requêtes fédérées SERVICE sur Wikidata et optimisation sur triplestore.',
            'level' => 'Intermédiaire',
            'hours' => 24,
            'audience' => 'Développeurs, data engineers, bibliothécaires numériques, chercheurs et architectes de graphes de connaissances.',
            'prerequisites' => ['Bases du format RDF / Turtle', 'Notions de requêtes SQL ou logique de filtres'],
            'outcomes' => [
                'Écrire des requêtes SELECT, ASK, CONSTRUCT et DESCRIBE sur de vrais endpoints publics',
                'Combiner OPTIONAL, FILTER, UNION, MINUS, FILTER NOT EXISTS et VALUES',
                'Parcourir des hiérarchies profondes avec les Property Paths (`+`, `*`, `/`, `^`)',
                'Agréger, regrouper et interroger plusieurs endpoints grâce à SERVICE (requêtes fédérées)',
                'Exécuter des opérations SPARQL Update de façon sûre sur Apache Jena Fuseki',
            ],
            'capstone' => 'Construire un jeu de 10 requêtes SPARQL documentées exploitant une ontologie OWL + une requête fédérée Wikidata pour enrichir automatiquement le graphe.',
            'tags' => ['SPARQL', 'RDF', 'Wikidata', 'Fuseki', 'Graphes', 'Web sémantique'],
            'admission' => [
                'title' => 'Test d’admission : Bases RDF & logique de requêtes',
                'description' => 'Vérifiez vos bases sur les triplets RDF, préfixes URI et principes de filtrage avant le parcours SPARQL.',
                'questions' => [
                    $this->q('Dans un graphe RDF, comment identifie-t-on de manière globale et non ambiguë une ressource ?', 'Par un IRI / URI', ['Par un numéro de ligne Excel', 'Par un nom de dossier local', 'Par une couleur RGB']),
                    $this->q('Quel est le rôle de la syntaxe `a` dans un motif Turtle/SPARQL (`?x a ex:Cours`) ?', 'Raccourci de `rdf:type`', ['Déclare une variable', 'Crée une boucle', 'Supprime le triplet']),
                    $this->q('Que représente un littéral suivi de `@fr` en RDF ?', 'Une chaîne de caractères en langue française', ['Une adresse e-mail', 'Un nombre flottant', 'Un commentaire']),
                    $this->q('Que relie un triplet RDF ?', 'Sujet → Prédicat → Objet', ['Serveur → Client → CSS', 'Table → Index → Trigger', 'HTML → JS → DOM']),
                    $this->q('En SQL, quelle clause joue un rôle analogue à `FILTER` en SPARQL ?', 'WHERE', ['ORDER BY', 'LIMIT', 'OFFSET']),
                    $this->q('Quelle différence entre un graphe RDF et une table relationnelle rigide ?', 'RDF est centré sur des triplets flexibles et extensibles identifiés par URI', ['RDF ne supporte pas le texte', 'RDF interdit les requêtes', 'Une table SQL n’a pas de colonnes']),
                    $this->q('À quoi sert le préfixe `xsd:` dans les littéraux ?', 'Typer les valeurs (entier, date, booléen, décimal…)', ['Colorer la console', 'Authentifier l’API', 'Stocker des images']),
                    $this->q('Quel format permet d’écrire un graphe RDF de manière compacte et lisible ?', 'Turtle', ['MP3', 'EXE', 'PNG']),
                    $this->q('Dans une requête sur une base, pourquoi utiliser `LIMIT` pendant la phase d’exploration ?', 'Éviter de saturer le serveur et le navigateur avec des millions de résultats', ['Supprimer les doublons', 'Trier par date', 'Modifier le graphe']),
                    $this->q('Quel célèbre graphe de connaissances ouvert dispose d’un endpoint SPARQL public ?', 'Wikidata Query Service', ['Notepad++', 'VLC', 'Photoshop']),
                ],
            ],
            'modules' => [
                [
                    'slug' => 'requetes-base-select-filter',
                    'title' => 'Motifs de triplets, SELECT, OPTIONAL et FILTER',
                    'is_paid' => false,
                    'price' => null,
                    'chapter_summary' => 'Écrire ses premières requêtes SPARQL 1.1 propres sur Fuseki et Wikidata.',
                    'objectives' => ['Construire des motifs de graphes de base (BGP)', 'Gérer les informations optionnelles avec OPTIONAL', 'Filtrer textes, langues, dates et expressions régulières'],
                    'project_title' => 'Explorateur SPARQL d’un catalogue de cours',
                    'project_description' => 'Livrez 6 requêtes SELECT/ASK filtrées (langue FR, plage de crédits, optionnels, tri et pagination) avec résultats d’exemple vérifiés.',
                    'deadline_days' => 5,
                    'points' => 125,
                    'html' => <<<'HTML'
<h2>Structure d’une requête SPARQL 1.1</h2>
<pre><code>PREFIX rdfs: &lt;http://www.w3.org/2000/01/rdf-schema#&gt;
PREFIX ex:   &lt;https://gaudev.edu/onto#&gt;

SELECT DISTINCT ?cours ?titre ?credits
WHERE {
  ?cours a ex:Formation ;
         rdfs:label ?titre .
  OPTIONAL { ?cours ex:credits ?credits . }
  FILTER(LANG(?titre) = "fr")
  FILTER(!BOUND(?credits) || ?credits &gt;= 4)
}
ORDER BY ?titre
LIMIT 25</code></pre>
<p>Utilisez systématiquement <code>LIMIT</code> lors de la mise au point sur un endpoint public comme <strong>Wikidata</strong>.</p>
HTML,
                    'lessons' => [
                        $this->lesson('sparql-bgp-select-optional', 'BGP, SELECT DISTINCT, OPTIONAL et BOUND()', 'Construire des jointures RDF et préserver les lignes incomplètes.', '<p>Placez toujours les motifs les plus sélectifs en premier dans votre clause <code>WHERE</code>.</p>', 780),
                        $this->lesson('sparql-filter-lang-regex', 'FILTER, LANG(), REGEX() et comparaisons typées', 'Maîtriser les filtres texte, langue et numériques.', '<p>Utilisez <code>LANGMATCHES(LANG(?label), "fr")</code> pour gérer proprement variantes régionales (<code>fr-FR</code>, <code>fr-CD</code>).</p>', 720),
                    ],
                    'questions' => [
                        $this->q('Quel caractère préfixe systématiquement un nom de variable en SPARQL ?', '? (ou $)', ['@', '#', '!']),
                        $this->q('Quelle clause joue un rôle équivalent au LEFT JOIN SQL dans SPARQL ?', 'OPTIONAL { ... }', ['ORDER BY', 'DISTINCT', 'PREFIX']),
                        $this->q('Quelle fonction vérifie qu’une variable optionnelle a reçu une valeur ?', 'BOUND(?var)', ['IS_URL(?var)', 'COUNT(?var)', 'SUM(?var)']),
                        $this->q('Quelle forme de requête retourne simplement vrai ou faux ?', 'ASK', ['SELECT', 'DESCRIBE', 'DELETE']),
                        $this->q('Quelle fonction filtre un littéral selon sa balise de langue (@fr) ?', 'LANG(?label) = "fr"', ['STR(?label)', 'TYPE(?label)', 'LIMIT(?label)']),
                        $this->q('À quoi sert `DISTINCT` après `SELECT` ?', 'Éliminer les combinaisons de résultats strictement identiques', ['Trier par ordre alphabétique', 'Supprimer du graphe', 'Ajouter un préfixe']),
                        $this->q('Quelle clause permet d’ignorer les n premiers résultats ?', 'OFFSET n', ['SKIP n', 'DROP n', 'TOP n']),
                        $this->q('Que signifie la ponctuation `;` entre deux couples prédicat-objet ?', 'Ils partagent le même sujet', ['Fin de requête', 'Union logique', 'Commentaire']),
                        $this->q('Quelle fonction convertit un littéral ou URI en chaîne simple ?', 'STR(?x)', ['NOW()', 'RAND()', 'ABS()']),
                        $this->q('Pourquoi placer un `LIMIT` sur les endpoints publics ?', 'Limiter le temps de calcul et la charge réseau pendant les tests', ['Chiffrer les résultats', 'Changer de langue', 'Écrire dans la base']),
                    ],
                ],
                [
                    'slug' => 'property-paths-construct-union',
                    'title' => 'Property Paths, UNION, MINUS et transformations CONSTRUCT',
                    'is_paid' => false,
                    'price' => null,
                    'chapter_summary' => 'Parcourir les hiérarchies transitives (`rdfs:subClassOf*`), exclure des motifs et générer de nouveaux graphes.',
                    'objectives' => ['Utiliser les opérateurs de chemins /, ^, +, * et ?', 'Comparer MINUS et FILTER NOT EXISTS', 'Produire un sous-graphe RDF propre avec CONSTRUCT'],
                    'project_title' => 'Requêtes hiérarchiques et extraction CONSTRUCT',
                    'project_description' => 'Écrivez des requêtes traversant toute la hiérarchie de classes (`rdfs:subClassOf*`) et une requête CONSTRUCT exportant un sous-graphe simplifié en Turtle.',
                    'deadline_days' => 6,
                    'points' => 150,
                    'html' => <<<'HTML'
<h2>Traverser les hiérarchies avec les Property Paths</h2>
<pre><code># Tous les descendants directs et indirects de Formation
SELECT ?sousClasse ?label
WHERE {
  ?sousClasse rdfs:subClassOf+ ex:Formation ;
              rdfs:label ?label .
}</code></pre>
<ul>
<li><code>p/q</code> : séquence (enchaînement).</li>
<li><code>^p</code> : parcours inverse.</li>
<li><code>p+</code> : 1 ou plusieurs sauts.</li>
<li><code>p*</code> : 0 ou plusieurs sauts (inclut le nœud de départ).</li>
</ul>
<h2>Générer un nouveau graphe avec <code>CONSTRUCT</code></h2>
<p>Contrairement à <code>SELECT</code> (tableau), <code>CONSTRUCT</code> renvoie un véritable graphe RDF prêt à être importé dans une autre application ou un pipeline ETL sémantique.</p>
HTML,
                    'lessons' => [
                        $this->lesson('sparql-property-paths', 'Chemins de propriétés (+, *, /, ^, |)', 'Interroger facilement taxonomies et réseaux sans jointures répétées.', '<p>Combinez <code>rdfs:subClassOf*</code> avec <code>rdf:type</code> pour retrouver toutes les instances d’une classe et de ses sous-classes.</p>', 840),
                        $this->lesson('sparql-construct-minus', 'CONSTRUCT, UNION et FILTER NOT EXISTS', 'Transformer des graphes et exprimer la négation sans erreur.', '<p>Dans la majorité des cas, <code>FILTER NOT EXISTS</code> est plus intuitif et performant que <code>MINUS</code>.</p>', 780),
                    ],
                    'questions' => [
                        $this->q('Que signifie `rdfs:subClassOf*` dans un motif SPARQL ?', 'Zéro, un ou plusieurs sauts de sous-classe (inclut la classe de départ)', ['Exactement deux sauts', 'Un saut inverse', 'Aucun saut']),
                        $this->q('Quel opérateur parcourt une propriété dans le sens inverse ?', '^prop', ['!prop', 'prop/', 'prop?']),
                        $this->q('Que retourne une requête `CONSTRUCT` ?', 'Un nouveau graphe RDF construit à partir du modèle spécifié', ['Un entier', 'Un booléen', 'Une erreur SQL']),
                        $this->q('Que fait `rdf:type/rdfs:subClassOf*` ?', 'Associe chaque instance à sa classe directe et à toutes ses super-classes', ['Supprime les instances', 'Compte les propriétés', 'Renomme les préfixes']),
                        $this->q('Quelle clause exprime une négation « il n’existe pas de triplet correspondant » ?', 'FILTER NOT EXISTS { ... }', ['OPTIONAL { ... }', 'VALUES { ... }', 'BIND(...)']),
                        $this->q('Quel opérateur combine deux ensembles de résultats alternatifs ?', 'UNION', ['INTERSECT', 'GROUP BY', 'HAVING']),
                        $this->q('Que signifie `a/b` dans un Property Path ?', 'Suivre la propriété a puis la propriété b', ['Division arithmétique', 'Ou exclusif', 'Négation logique']),
                        $this->q('Que signifie `prop+` ?', 'Un ou plusieurs sauts successifs', ['Zéro saut uniquement', 'Exactement 10 sauts', 'Un littéral positif']),
                        $this->q('Quel usage courant a `BIND(expr AS ?nouvelleVar)` ?', 'Calculer une valeur dérivée (concaténation, calcul) dans la requête', ['Modifier la base', 'Créer une table SQL', 'Lancer un raisonneur']),
                        $this->q('Quelle forme est pratique pour inspecter rapidement tous les faits d’une ressource ?', 'DESCRIBE <URI>', ['DROP <URI>', 'CLEAR <URI>', 'CREATE <URI>']),
                    ],
                ],
                [
                    'slug' => 'agregations-requetes-federees-wikidata',
                    'title' => 'Agrégations, sous-requêtes et requêtes fédérées (SERVICE)',
                    'is_paid' => true,
                    'price' => 19.00,
                    'chapter_summary' => 'GROUP BY, HAVING, GROUP_CONCAT, VALUES et enrichissement via SERVICE sur Wikidata.',
                    'objectives' => ['Agréger avec COUNT, SUM, AVG, GROUP_CONCAT et HAVING', 'Injecter des listes ciblées via VALUES', 'Écrire une requête fédérée SERVICE propre et bornée'],
                    'project_title' => 'Enrichissement fédéré avec Wikidata',
                    'project_description' => 'Croisez votre graphe local (Fuseki) avec des entités Wikidata publiques via `SERVICE` et produisez un tableau agrégé (par domaine, pays ou type) avec `GROUP BY` et `COUNT`.',
                    'deadline_days' => 7,
                    'points' => 200,
                    'html' => <<<'HTML'
<h2>Agréger des connaissances avec GROUP BY &amp; HAVING</h2>
<pre><code>SELECT ?categorie (COUNT(DISTINCT ?cours) AS ?total) (GROUP_CONCAT(?code; separator=", ") AS ?codes)
WHERE {
  ?cours ex:categorie ?categorie ; ex:code ?code .
}
GROUP BY ?categorie
HAVING (COUNT(DISTINCT ?cours) &gt;= 2)
ORDER BY DESC(?total)</code></pre>
<h2>Requêtes fédérées avec <code>SERVICE</code></h2>
<p><code>SERVICE &lt;https://query.wikidata.org/sparql&gt; { ... }</code> permet d’interroger un endpoint distant dans la même requête. Limitez strictement le volume échangé en liant les URI connues avec <code>VALUES</code> avant l’appel distant.</p>
HTML,
                    'lessons' => [
                        $this->lesson('sparql-group-by-values', 'GROUP BY, HAVING, GROUP_CONCAT et VALUES', 'Produire des synthèses analytiques précises sur un graphe.', '<p>Utilisez toujours <code>COUNT(DISTINCT ?x)</code> lorsque plusieurs chemins peuvent atteindre le même nœud.</p>', 840),
                        $this->lesson('sparql-service-federe', 'Requêtes fédérées SERVICE vers Wikidata', 'Enrichir un graphe local sans tout répliquer.', '<p>Fournissez un ensemble réduit d’identifiants via <code>VALUES</code> avant d’appeler <code>SERVICE</code> pour éviter les timeouts.</p>', 900),
                    ],
                    'questions' => [
                        $this->q('Quelle clause filtre les groupes après un `GROUP BY` ?', 'HAVING', ['WHERE', 'PREFIX', 'LIMIT']),
                        $this->q('Quelle fonction concatène plusieurs valeurs d’un groupe en une seule chaîne ?', 'GROUP_CONCAT()', ['COUNT()', 'SUM()', 'LANG()']),
                        $this->q('Quel mot-clé permet d’exécuter une partie de la requête sur un endpoint SPARQL distant ?', 'SERVICE <endpoint>', ['REMOTE', 'CURL', 'FETCH']),
                        $this->q('À quoi sert la clause `VALUES ?x { ... }` ?', 'Injecter une liste explicite de valeurs/URI pour contraindre la requête', ['Supprimer des triplets', 'Renommer le graphe', 'Créer une sauvegarde']),
                        $this->q('Pourquoi utiliser `COUNT(DISTINCT ?x)` dans un graphe dense ?', 'Éviter de compter plusieurs fois la même entité atteinte par des triplets multiples', ['Trier les résultats', 'Changer la langue', 'Désactiver les filtres']),
                        $this->q('Quelle précaution rend une requête `SERVICE` beaucoup plus rapide ?', 'Restreindre en amont les URI interrogées avant de solliciter le serveur distant', ['Enlever tous les filtres', 'Appeler 10 endpoints sans limite', 'Désactiver TIMEOUT']),
                        $this->q('Dans un `SELECT` contenant un `GROUP BY`, que peut-on projeter directement ?', 'Les variables du `GROUP BY` et les expressions agrégées', ['N’importe quelle variable libre', 'Uniquement des URI', 'Aucune expression']),
                        $this->q('Quel préfixe est utilisé sur Wikidata pour les identifiants d’entités (ex. Q10234) ?', 'wd:', ['css:', 'php:', 'env:']),
                        $this->q('Que permet une sous-requête `{ SELECT ... LIMIT 10 }` dans un `WHERE` ?', 'Pré-filtrer ou paginer un sous-ensemble avant de joindre les détails', ['Modifier le serveur', 'Exporter un PNG', 'Désactiver PREFIX']),
                        $this->q('Quelle bonne pratique assure l’interopérabilité avec Wikidata ?', 'Conserver la référence `owl:sameAs` ou `skos:exactMatch` vers l’URI Wikidata', ['Dupliquer tous les libellés manuellement', 'Supprimer les préfixes', 'Utiliser uniquement des entiers locaux']),
                    ],
                ],
                [
                    'slug' => 'sparql-update-securite-performance',
                    'title' => 'SPARQL Update, graphes nommés et exploitation sécurisée',
                    'is_paid' => true,
                    'price' => 22.00,
                    'chapter_summary' => 'Gérer les graphes nommés (`GRAPH`), les mises à jour atomiques (`DELETE/INSERT`) et la sécurité d’un endpoint.',
                    'objectives' => ['Organiser les données en graphes nommés (datasets RDF)', 'Écrire des opérations INSERT DATA / DELETE-INSERT ciblées', 'Séparer endpoint lecture seule public et endpoint Update protégé'],
                    'project_title' => 'Pipeline sécurisé de mise à jour RDF',
                    'project_description' => 'Rédigez un script de mise à jour idempotent sur graphe nommé (`WITH ... DELETE ... INSERT ... WHERE ...`), documentez la séparation lecture/écriture et les règles de timeout.',
                    'deadline_days' => 7,
                    'points' => 225,
                    'html' => <<<'HTML'
<h2>Mettre à jour proprement avec SPARQL Update</h2>
<pre><code>PREFIX ex: &lt;https://gaudev.edu/onto#&gt;

WITH &lt;https://gaudev.edu/graph/catalogue&gt;
DELETE { ?s ex:statut "brouillon" . }
INSERT { ?s ex:statut "publie" . }
WHERE  { ?s a ex:Formation ; ex:statut "brouillon" ; ex:valide true . }</code></pre>
<h2>Sécurité en production</h2>
<ul>
<li>Ne exposez <strong>jamais</strong> l’endpoint <code>/update</code> publiquement sans authentification stricte.</li>
<li>Fixez un <strong>timeout</strong> et une taille maximale de résultat sur le endpoint de lecture (<code>/sparql</code>) pour éviter les requêtes abusives (DoS).</li>
<li>Organisez vos imports par <strong>graphe nommé</strong> pour pouvoir recharger une source sans toucher aux autres.</li>
</ul>
HTML,
                    'lessons' => [
                        $this->lesson('sparql-named-graphs-update', 'Graphes nommés et transactions DELETE/INSERT', 'Maintenir et recharger des sources multiples proprement.', '<p>Testez toujours la clause <code>WHERE</code> de votre update avec un <code>SELECT</code> préalable.</p>', 840),
                    ],
                    'questions' => [
                        $this->q('Pourquoi organiser un triplestore en graphes nommés ?', 'Isoler chaque source de données pour faciliter audit, provenance et rechargement', ['Ralentir les requêtes', 'Supprimer les URI', 'Empêcher l’export Turtle']),
                        $this->q('Quelle combinaison modifie proprement un triplet existant en SPARQL Update ?', 'DELETE { ... } INSERT { ... } WHERE { ... }', ['SELECT { ... }', 'ASK { ... }', 'PREFIX { ... }']),
                        $this->q('Quelle vérification faire avant un `DELETE/INSERT` en production ?', 'Tester la clause `WHERE` avec un `SELECT` et sauvegarder le graphe', ['Supprimer le graphe nommé', 'Désactiver les logs', 'Ouvrir /update au public']),
                        $this->q('Quelle règle de sécurité est essentielle sur un endpoint SPARQL public ?', 'Lecture seule stricte + authentification séparée pour Update + timeout', ['Tout ouvrir en lecture/écriture', 'Désactiver HTTPS', 'Autoriser les requêtes infinies']),
                        $this->q('Que fait `GRAPH ?g { ... }` dans une requête SPARQL ?', 'Cibler ou récupérer l’identifiant du graphe nommé contenant les triplets', ['Dessiner un graphique', 'Compresser la réponse', 'Valider l’ontologie']),
                        $this->q('Quel danger présente un endpoint SPARQL sans timeout ni limite de lignes ?', 'Déni de service (saturation CPU/RAM) par une requête trop coûteuse', ['Aucun danger', 'Meilleure précision', 'Conversion JSON automatique']),
                        $this->q('Quelle instruction SPARQL Update vide un graphe nommé spécifique ?', 'CLEAR GRAPH <URI>', ['DROP TABLE', 'SELECT *', 'RESET']),
                        $this->q('Quelle pratique rend l’import périodique d’une source externe idempotent ?', 'Recharger un graphe nommé dédié de manière atomique', ['Ajouter à l’aveugle au graphe par défaut', 'Supprimer tous les utilisateurs', 'Désactiver les index']),
                        $this->q('Quelle différence entre `INSERT DATA` et `INSERT ... WHERE` ?', 'INSERT DATA insère des triplets constants sans variables ni clause WHERE', ['INSERT DATA supprime les données', 'Aucune différence', 'INSERT DATA est en lecture seule']),
                        $this->q('Où configurer l’authentification d’un triplestore comme Apache Jena Fuseki ?', 'Dans sa configuration Shiro / reverse proxy HTTPS devant `/update`', ['Dans le navigateur visiteur', 'Dans un commentaire TTL', 'Dans la balise title HTML']),
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  list<array{question: string, correct: string, distractors: list<string>}>  $questions
     */
    private function syncQuestions(Assessment $assessment, array $questions): void
    {
        $keptOrders = [];

        foreach ($questions as $index => $questionData) {
            $sortOrder = $index + 1;
            $keptOrders[] = $sortOrder;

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

        $assessment->questions()->whereNotIn('sort_order', $keptOrders)->delete();
    }

    /**
     * @param  array<string, list<string>>  $sections
     * @return array<string, mixed>
     */
    private function contentDocument(array $sections): array
    {
        $content = [];

        foreach ($sections as $heading => $items) {
            $content[] = [
                'type' => 'heading',
                'attrs' => ['level' => 2],
                'content' => [['type' => 'text', 'text' => $heading]],
            ];

            $content[] = [
                'type' => 'bulletList',
                'content' => array_map(fn (string $item): array => [
                    'type' => 'listItem',
                    'content' => [[
                        'type' => 'paragraph',
                        'content' => [['type' => 'text', 'text' => $item]],
                    ]],
                ], $items),
            ];
        }

        return ['type' => 'doc', 'content' => $content];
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
