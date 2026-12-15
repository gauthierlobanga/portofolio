<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\Formation;
use App\Models\FormationCategory;
use App\Models\FormationModule;
use App\Models\ModuleProject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Mysql8CompleteFormationSeeder extends Seeder
{
    private const FORMATION_SLUG = 'formation-complete-sql-mysql-8';

    /**
     * Seed the complete MySQL 8 course and its assessments.
     */
    public function run(): void
    {
        $category = FormationCategory::query()->where('slug', 'bases-de-donnees')->first();
        $author = User::query()->first();

        if (! $category || ! $author) {
            $this->command?->warn('La catégorie bases-de-donnees et un utilisateur doivent exister avant cette formation.');

            return;
        }

        DB::transaction(function () use ($category, $author): void {
            $formation = Formation::query()->updateOrCreate(
                ['slug' => self::FORMATION_SLUG],
                [
                    'user_id' => $author->getKey(),
                    'formation_category_id' => $category->getKey(),
                    'title' => 'Formation complète SQL : LMD, LCT et LCD sur MySQL 8',
                    'slug' => self::FORMATION_SLUG,
                    'subtitle' => 'De la première requête aux transactions concurrentes et aux privilèges MySQL.',
                    'excerpt' => 'Progressez avec MySQL 8 sur une base fil rouge : requêtes LMD, jointures, agrégations, CTE, JSON, transactions LCT et contrôle des accès LCD.',
                    'content' => $this->formationContent(),
                    'location' => 'En ligne',
                    'delivery_mode' => 'online',
                    'status' => 'ongoing',
                    'niveau' => 'Débutant à avancé',
                    'is_active' => true,
                    'start_date' => now()->subDay()->toDateString(),
                    'end_date' => now()->addMonths(6)->toDateString(),
                    'published_at' => now()->subDay(),
                    'meta' => [
                        'duree_heures' => 50,
                        'niveau' => 'Débutant à avancé',
                        'langue' => 'Français',
                        'format' => 'Distanciel',
                        'prerequis' => 'Aucun prérequis SQL. Un ordinateur et la possibilité d’installer MySQL 8 ou Docker suffisent.',
                        'public_cible' => 'Développeurs et étudiants souhaitant maîtriser SQL avec MySQL 8.',
                        'certification' => true,
                        'certification_label' => 'Certificat de complétion Gaudev',
                        'tags' => ['SQL', 'MySQL 8', 'LMD', 'LCT', 'LCD', 'transactions', 'projet pratique'],
                        'prix' => 0,
                        'places_limit' => 100,
                    ],
                    'sort_order' => 20,
                    'price' => 0,
                    'currency' => 'USD',
                    'capacity' => 100,
                ],
            );

            $modules = $this->curriculum();
            $previousModule = null;

            foreach ($modules as $index => $data) {
                $moduleSlug = self::FORMATION_SLUG.'-'.$data['slug'];
                $module = FormationModule::query()->updateOrCreate(
                    ['slug' => $moduleSlug],
                    [
                        'formation_id' => $formation->getKey(),
                        'title' => $data['title'],
                        'description' => $data['lesson'],
                        'sort_order' => $index + 1,
                        'is_active' => true,
                        'is_paid' => $data['is_paid'],
                        'price' => $data['price'],
                        'prerequisite_module_id' => $previousModule?->getKey(),
                        'objectives' => $data['objectives'],
                    ],
                );

                ModuleProject::query()->updateOrCreate(
                    ['slug' => $moduleSlug.'-brief'],
                    [
                        'formation_module_id' => $module->getKey(),
                        'title' => $data['project_title'],
                        'description' => $data['project_description'],
                        'deadline_days' => $data['deadline_days'],
                        'points' => $data['points'],
                        'is_mandatory' => true,
                        'is_final_evidence' => $index === array_key_last($modules),
                    ],
                );

                $assessment = Assessment::query()->updateOrCreate(
                    [
                        'formation_id' => $formation->getKey(),
                        'formation_module_id' => $module->getKey(),
                        'title' => 'Évaluation : '.$data['title'],
                    ],
                    [
                        'description' => 'Dix questions pour vérifier les acquis du module. La correction est affichée après la remise de l’évaluation.',
                        'type' => 'quiz',
                        'duration_minutes' => 15,
                        'attempts_limit' => 2,
                        'passing_score' => 70,
                        'is_active' => true,
                    ],
                );

                $this->syncQuestions($assessment, $data['questions']);
                $previousModule = $module;
            }

            $finalQuestions = [];
            foreach ($modules as $moduleData) {
                array_push($finalQuestions, ...array_slice($moduleData['questions'], 0, 2));
            }

            $finalExam = Assessment::query()->updateOrCreate(
                [
                    'formation_id' => $formation->getKey(),
                    'formation_module_id' => null,
                    'title' => 'Examen final : SQL et MySQL 8',
                ],
                [
                    'description' => 'Examen de synthèse de 20 questions portant sur le LMD, les transactions LCT et les privilèges LCD.',
                    'type' => 'exam',
                    'duration_minutes' => 60,
                    'attempts_limit' => 2,
                    'passing_score' => 70,
                    'is_active' => true,
                ],
            );

            $this->syncQuestions($finalExam, $finalQuestions);
        });

        $this->command?->info('La formation SQL MySQL 8, ses 10 modules, projets et 11 évaluations ont été créés ou actualisés.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formationContent(): array
    {
        return [
            'type' => 'doc',
            'content' => [
                ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Parcours et objectifs']]],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'La formation suit une progression en dix modules, d’abord sur le langage de manipulation de données (LMD), puis sur le contrôle des transactions (LCT/TCL) et le contrôle des privilèges (LCD/DCL). Les exemples utilisent MySQL 8, InnoDB et la base pédagogique boutique_ecole.']]],
                ['type' => 'bulletList', 'content' => array_map(fn (string $item): array => ['type' => 'listItem', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $item]]]]], [
                    'Interroger, filtrer, agréger et modifier des données sans compromettre leur intégrité.',
                    'Combiner des tables avec des jointures, des sous-requêtes, des CTE et des fonctions de fenêtre.',
                    'Manipuler des documents JSON et interpréter un plan d’exécution.',
                    'Utiliser les transactions pour garantir l’atomicité et raisonner sur la concurrence.',
                    'Créer des comptes et rôles MySQL en appliquant le principe du moindre privilège.',
                ])],
                ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Modalités']]],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Comptez environ 40 à 60 heures de lecture et de pratique. Chaque module comprend un cours, un exercice guidé, un projet à remettre et une évaluation de 10 questions. Les trois modules LCT/LCD sont payants et déverrouillés séparément; l’examen final comporte 20 questions.']]],
            ],
        ];
    }

    /**
     * @return list<array{slug: string, title: string, lesson: string, objectives: list<string>, project_title: string, project_description: string, deadline_days: int, points: int, is_paid: bool, price: ?float, questions: list<array{question: string, correct: string, distractors: list<string>}>}>
     */
    private function curriculum(): array
    {
        return [
            [
                'slug' => 'environnement-et-base-fil-rouge',
                'title' => 'Installer MySQL 8 et préparer la base fil rouge',
                'lesson' => <<<'HTML'
<h2>Objectif du module</h2>
<p>Installez MySQL 8 Community Server ou démarrez-le dans Docker. Vérifiez la version, le mode SQL et l’isolation par défaut, puis utilisez un client graphique ou la ligne de commande.</p>
<h2>Les familles SQL</h2>
<p>Le LDD (DDL) définit les objets; le LMD (DML) lit et modifie leur contenu; le LCT (TCL) contrôle les transactions; le LCD (DCL) gère les privilèges. La formation approfondit le LMD, le LCT et le LCD.</p>
<h2>Base boutique_ecole</h2>
<p>Le fil rouge relie catégories, produits, clients, commandes et lignes de commande. InnoDB permet les transactions et les clés étrangères. La base utilise utf8mb4; les références produit et les e-mails sont uniques. Une ligne de commande porte sa quantité et son prix de vente historique.</p>
<pre><code>SELECT VERSION();
SELECT @@sql_mode;
SELECT @@transaction_isolation;</code></pre>
<h2>Exercice guidé</h2>
<p>Créez les tables boutique_ecole depuis le script fourni, vérifiez la version et le mode SQL, puis dessinez les relations entre commandes, clients, lignes et produits.</p>
HTML,
                'objectives' => ['Distinguer LDD, LMD, LCT et LCD.', 'Installer ou démarrer MySQL 8 avec InnoDB.', 'Lire un schéma relationnel et ses contraintes.'],
                'project_title' => 'Préparer un environnement SQL reproductible',
                'project_description' => 'Remettez le script d’installation complet de boutique_ecole, un schéma relationnel lisible et un README avec les commandes, la version MySQL, le moteur, l’encodage et la collation choisis.',
                'deadline_days' => 5, 'points' => 100, 'is_paid' => false, 'price' => null,
                'questions' => [
                    $this->q('Quelle famille SQL définit les tables et les contraintes ?', 'LDD (DDL)', ['LMD (DML)', 'LCT (TCL)', 'LCD (DCL)']),
                    $this->q('Quel moteur MySQL prend en charge les transactions et les clés étrangères ?', 'InnoDB', ['MyISAM', 'MEMORY', 'CSV']),
                    $this->q('Quel encodage convient aux textes multilingues ?', 'utf8mb4', ['latin1', 'ascii', 'binary uniquement']),
                    $this->q('Que relie lignes_commande ?', 'Les commandes et les produits avec quantité et prix de vente', ['Les mots de passe clients', 'Les utilisateurs et leurs rôles', 'Les bases et leurs serveurs']),
                    $this->q('À quoi sert une clé étrangère entre produits et catégories ?', 'Garantir que la catégorie référencée existe', ['Trier automatiquement les produits', 'Chiffrer le libellé', 'Empêcher la lecture de la table']),
                    $this->q('Que vérifie SELECT VERSION() ?', 'La version du serveur MySQL', ['La version de chaque table', 'Le niveau de privilège', 'Le nombre de connexions']),
                    $this->q('Quel sous-langage lit et modifie les lignes ?', 'LMD (DML)', ['LDD (DDL)', 'LCD (DCL)', 'TCL uniquement']),
                    $this->q('Pourquoi reference est-elle UNIQUE dans produits ?', 'Pour empêcher deux produits de partager la même référence métier', ['Pour accélérer chaque INSERT sans contrainte', 'Pour imposer des références NULL', 'Pour créer une vue automatiquement']),
                    $this->q('À quoi sert @@sql_mode ?', 'À connaître les règles SQL actives du serveur', ['À sauvegarder la base', 'À choisir l’éditeur SQL', 'À afficher les rôles']),
                    $this->q('Quelle instruction est une opération LCT ?', 'COMMIT', ['CREATE TABLE', 'GRANT SELECT', 'ALTER TABLE']),
                ],
            ],
            [
                'slug' => 'select-filtres-et-fonctions',
                'title' => 'Lire et filtrer les données avec SELECT',
                'lesson' => <<<'HTML'
<h2>Projection et ordre logique</h2>
<p>Écrivez SELECT avec les colonnes utiles, des alias et des expressions calculées. DISTINCT élimine les doublons. L’ordre logique est FROM, WHERE, GROUP BY, HAVING, SELECT, ORDER BY, LIMIT.</p>
<h2>Filtres fiables</h2>
<p>Combinez les comparaisons avec AND, OR et NOT en utilisant des parenthèses. BETWEEN inclut ses bornes; IN exprime une liste; LIKE utilise % et _. NULL se teste avec IS NULL ou IS NOT NULL, jamais avec = NULL.</p>
<h2>Tri, pagination et fonctions</h2>
<p>Ajoutez un tri déterministe avant LIMIT/OFFSET. COALESCE renvoie la première valeur non NULL. Les fonctions de chaîne, de nombre et de date enrichissent les résultats sans modifier la table.</p>
<pre><code>SELECT reference, libelle, prix_unitaire
FROM produits
WHERE prix_unitaire &gt;= 100 AND stock &gt; 0
ORDER BY prix_unitaire DESC, reference ASC
LIMIT 10 OFFSET 0;</code></pre>
<h2>Exercice guidé</h2>
<p>Écrivez des requêtes pour les produits chers, les clients actifs de Kinshasa, les références commençant par ACC, les dates de naissance inconnues et la deuxième page de clients.</p>
HTML,
                'objectives' => ['Projeter uniquement les colonnes nécessaires.', 'Combiner filtres, NULL, motifs et listes.', 'Trier et paginer de façon reproductible.'],
                'project_title' => 'Créer un catalogue SQL consultable',
                'project_description' => 'Livrez des requêtes de catalogue produit et de recherche client qui couvrent projection, alias, DISTINCT, filtres, NULL, fonctions simples, tri multi-colonnes et pagination. Associez chaque requête à un besoin métier.',
                'deadline_days' => 5, 'points' => 100, 'is_paid' => false, 'price' => null,
                'questions' => [
                    $this->q('Quelle clause choisit les colonnes renvoyées ?', 'SELECT', ['WHERE', 'ORDER BY', 'HAVING']),
                    $this->q('Quel ordre logique explique la disponibilité d’un alias dans ORDER BY ?', 'FROM, WHERE, GROUP BY, HAVING, SELECT, ORDER BY, LIMIT', ['SELECT, FROM, LIMIT, WHERE, GROUP BY, HAVING', 'WHERE, SELECT, FROM, ORDER BY, HAVING, LIMIT', 'ORDER BY, FROM, SELECT, WHERE, LIMIT, GROUP BY']),
                    $this->q('Que fait SELECT DISTINCT ville FROM clients ?', 'Renvoie chaque ville une seule fois', ['Supprime les villes de la table', 'Trie les villes', 'Remplace NULL par une chaîne vide']),
                    $this->q('Quelle expression teste une date de naissance absente ?', 'date_naissance IS NULL', ['date_naissance = NULL', 'date_naissance == NULL', 'date_naissance IN NULL']),
                    $this->q('Que signifie BETWEEN 10 AND 20 ?', 'Une valeur comprise entre 10 et 20, bornes incluses', ['Une valeur strictement entre les bornes', 'Une valeur égale à 10 ou NULL', 'Un motif de chaîne']),
                    $this->q('Quel motif LIKE sélectionne les références commençant par ACC ?', 'ACC%', ['%ACC', '_ACC_', 'ACC']),
                    $this->q('Quelle combinaison garantit une pagination stable ?', 'ORDER BY déterministe puis LIMIT/OFFSET', ['LIMIT sans tri', 'OFFSET seul', 'DISTINCT sans ordre']),
                    $this->q('Quelle fonction renvoie la première valeur non NULL ?', 'COALESCE', ['COUNT', 'LENGTH', 'ROW_NUMBER']),
                    $this->q('Que fait WHERE ?', 'Filtre les lignes avant le regroupement', ['Filtre les groupes après agrégation', 'Trie le résultat', 'Crée une contrainte']),
                    $this->q('Quelle condition sélectionne les clients actifs de Kinshasa ?', "actif = 1 AND ville = 'Kinshasa'", ["actif = 1 OR ville = 'Kinshasa'", "actif IS NULL AND ville = 'Kinshasa'", 'ville seule sans filtre actif']),
                ],
            ],
            [
                'slug' => 'ecritures-lmd-securisees',
                'title' => 'Insérer, mettre à jour et supprimer sans risque',
                'lesson' => <<<'HTML'
<h2>INSERT et UPSERT</h2>
<p>INSERT ajoute une ou plusieurs lignes; précisez les colonnes et contrôlez les contraintes. INSERT … SELECT copie un jeu filtré. ON DUPLICATE KEY UPDATE traite une collision de clé unique comme une mise à jour.</p>
<h2>UPDATE et DELETE</h2>
<p>Un UPDATE ou DELETE sans WHERE peut toucher toute la table. Vérifiez d’abord le filtre avec un SELECT et utilisez une transaction pour les opérations groupées. sql_safe_updates peut ajouter une protection dans l’environnement de travail.</p>
<p>DELETE retire des lignes; TRUNCATE vide une table avec des règles différentes; DROP supprime l’objet. Les clés étrangères et ON DELETE déterminent le sort des lignes dépendantes.</p>
<pre><code>UPDATE produits SET stock = stock - 1
WHERE id = 42 AND stock &gt; 0;</code></pre>
<h2>Exercice guidé</h2>
<p>Ajoutez un produit, appliquez un UPSERT, mettez à jour un prix avec un filtre contrôlé, puis supprimez uniquement des paniers expirés après avoir vérifié le nombre de lignes ciblées.</p>
HTML,
                'objectives' => ['Écrire des INSERT explicites et des UPSERT.', 'Sécuriser UPDATE et DELETE par des prédicats vérifiables.', 'Comprendre contraintes et suppressions en cascade.'],
                'project_title' => 'Automatiser une mise à jour de catalogue',
                'project_description' => 'Préparez un script idempotent qui ajoute ou actualise des produits, corrige un stock selon une règle documentée et archive les paniers expirés. Fournissez les contrôles avant et après les écritures.',
                'deadline_days' => 6, 'points' => 125, 'is_paid' => false, 'price' => null,
                'questions' => [
                    $this->q('Pourquoi préciser les colonnes dans INSERT INTO ?', 'Pour rendre l’insertion explicite et moins fragile aux évolutions du schéma', ['Pour désactiver les clés étrangères', 'Pour contourner les types', 'Pour trier les lignes']),
                    $this->q('Que permet INSERT … SELECT ?', 'Insérer le résultat d’une requête dans une table', ['Lire sans résultat', 'Supprimer les lignes sélectionnées', 'Créer un index']),
                    $this->q('Que fait ON DUPLICATE KEY UPDATE ?', 'Met à jour une ligne en cas de conflit de clé unique', ['Ignore toujours la ligne', 'Supprime toute la table', 'Convertit la clé en clé étrangère']),
                    $this->q('Quel est le risque d’un UPDATE sans WHERE ?', 'Modifier toutes les lignes de la table', ['Modifier uniquement la première ligne', 'Échouer automatiquement', 'Rendre la table en lecture seule']),
                    $this->q('Quelle vérification est prudente avant DELETE ?', 'Tester le filtre en SELECT et vérifier les lignes ciblées', ['Retirer les clés étrangères', 'Faire un SELECT sans filtre', 'Désactiver les journaux']),
                    $this->q('Quelle différence décrit DELETE et DROP ?', 'DELETE enlève des lignes; DROP supprime la table', ['DELETE supprime la base; DROP enlève une ligne', 'Ce sont des opérations identiques', 'DROP annule la dernière transaction']),
                    $this->q('Quelle description correspond à TRUNCATE ?', 'Vider une table avec des règles différentes de DELETE ligne par ligne', ['Filtrer des lignes comme WHERE', 'Joindre deux tables', 'Créer un alias']),
                    $this->q('Que garantit stock >= quantité dans le filtre de baisse de stock ?', 'Ne pas décrémenter si le stock est insuffisant', ['Forcer un stock négatif', 'Désactiver un index', 'Convertir la quantité en prix']),
                    $this->q('Que peut faire ON DELETE CASCADE ?', 'Supprimer les lignes dépendantes avec la ligne parente', ['Copier les enfants dans une autre base', 'Empêcher les INSERT', 'Annuler les UPDATE']),
                    $this->q('Pourquoi grouper plusieurs écritures liées dans une transaction ?', 'Pour valider l’ensemble ou annuler en cas d’échec', ['Pour ignorer les contraintes', 'Pour interdire tous les SELECT', 'Pour convertir les écritures en vues']),
                ],
            ],
            [
                'slug' => 'agregations-et-jointures',
                'title' => 'Agréger les résultats et relier les tables',
                'lesson' => <<<'HTML'
<h2>Agrégations</h2>
<p>COUNT(*), COUNT(colonne) et COUNT(DISTINCT …) ne comptent pas la même chose : COUNT(colonne) ignore les NULL. SUM, AVG, MIN et MAX résument un groupe. GROUP BY définit les groupes et HAVING les filtre après agrégation.</p>
<h2>Jointures</h2>
<p>INNER JOIN conserve les correspondances. LEFT JOIN garde toutes les lignes de gauche, même sans correspondance à droite; placez dans ON les critères de la table facultative si les lignes absentes doivent rester. Une auto-jointure relie une table à elle-même.</p>
<p>NOT EXISTS est un motif robuste pour repérer les clients sans commande. UNION fusionne des résultats compatibles en supprimant les doublons; UNION ALL les conserve. INTERSECT et EXCEPT natifs nécessitent MySQL 8.0.31 ou supérieur.</p>
<pre><code>SELECT c.nom, COUNT(cmd.id) AS nombre_commandes
FROM clients AS c
LEFT JOIN commandes AS cmd ON cmd.client_id = c.id
GROUP BY c.id, c.nom
HAVING COUNT(cmd.id) &gt;= 2;</code></pre>
<h2>Exercice guidé</h2>
<p>Calculez le chiffre d’affaires par catégorie, le panier moyen, les produits jamais vendus et les clients sans commande.</p>
HTML,
                'objectives' => ['Choisir une agrégation et traiter les NULL.', 'Respecter ONLY_FULL_GROUP_BY.', 'Construire des jointures utiles et détecter les lignes orphelines.'],
                'project_title' => 'Construire un rapport de ventes relationnel',
                'project_description' => 'Remettez un rapport SQL donnant le chiffre d’affaires net par catégorie et par mois, les produits les plus vendus, le panier moyen et les clients sans commande. Justifiez les jointures et préservez les groupes à zéro.',
                'deadline_days' => 7, 'points' => 150, 'is_paid' => false, 'price' => null,
                'questions' => [
                    $this->q('Quelle différence existe entre COUNT(*) et COUNT(colonne) ?', 'COUNT(colonne) ignore les valeurs NULL', ['COUNT(*) ignore les lignes NULL', 'COUNT(*) compte seulement les doublons', 'Ils sont toujours différents']),
                    $this->q('Quelle clause filtre le résultat d’une agrégation ?', 'HAVING', ['WHERE', 'ON', 'LIMIT']),
                    $this->q('Que requiert ONLY_FULL_GROUP_BY ?', 'Les colonnes non agrégées sélectionnées doivent être groupées ou fonctionnellement déterminées', ['Toutes les requêtes doivent utiliser DISTINCT', 'Les jointures externes sont interdites', 'Les index doivent être supprimés']),
                    $this->q('Que conserve un LEFT JOIN ?', 'Toutes les lignes de gauche, même sans correspondance à droite', ['Uniquement les correspondances des deux côtés', 'Toutes les lignes de droite', 'Aucune ligne avec NULL']),
                    $this->q('Où placer un filtre de table droite pour préserver les lignes absentes du LEFT JOIN ?', 'Dans la condition ON', ['Toujours dans WHERE', 'Dans ORDER BY', 'Dans SELECT uniquement']),
                    $this->q('Quel motif robuste recherche les clients sans commande ?', 'NOT EXISTS', ['NOT IN si la sous-requête renvoie NULL', 'SUM sans GROUP BY', 'CROSS JOIN']),
                    $this->q('Que fait UNION par défaut ?', 'Fusionne les résultats compatibles en éliminant les doublons', ['Concatène toutes les colonnes en texte', 'Conserve toujours les doublons', 'Trie les tables sources']),
                    $this->q('Quel opérateur conserve les doublons des résultats ?', 'UNION ALL', ['UNION', 'INTERSECT', 'EXCEPT']),
                    $this->q('Quelles expressions sont des agrégats SQL courants ?', 'SUM, AVG, MIN et MAX', ['WHERE, ON, USING et LIMIT', 'CREATE, ALTER, DROP et RENAME', 'GRANT, REVOKE, ROLE et USER']),
                    $this->q('Quelle version permet INTERSECT natif selon le cours ?', 'MySQL 8.0.31', ['MySQL 5.0', 'MySQL 5.7', 'MySQL 8.0.20']),
                ],
            ],
            [
                'slug' => 'sous-requetes-vues-et-requetes-metier',
                'title' => 'Combiner sous-requêtes, CASE et vues',
                'lesson' => <<<'HTML'
<h2>Sous-requêtes</h2>
<p>Une sous-requête scalaire renvoie une valeur; IN compare à un ensemble; EXISTS teste la présence d’une ligne. Une sous-requête corrélée référence la ligne externe. Une table dérivée dans FROM doit recevoir un alias. ANY et ALL comparent une valeur à un ensemble.</p>
<h2>Expressions conditionnelles et fonctions</h2>
<p>CASE traduit les règles métier en catégories. Les fonctions de dates et de chaînes enrichissent les rapports. GROUP_CONCAT rassemble des libellés dans un groupe; sa taille est limitée par la configuration.</p>
<h2>Écritures avancées et vues</h2>
<p>UPDATE avec jointure et INSERT … SELECT avec agrégation réalisent des traitements ensemblistes. REPLACE INTO supprime puis recrée une ligne en conflit et peut déclencher les effets des clés étrangères. Une vue nomme une requête et peut simplifier un usage récurrent.</p>
<pre><code>SELECT p.reference, p.prix_unitaire
FROM produits AS p
WHERE p.prix_unitaire &gt; (
    SELECT AVG(p2.prix_unitaire)
    FROM produits AS p2
    WHERE p2.categorie_id = p.categorie_id
);</code></pre>
<h2>Exercice guidé</h2>
<p>Listez les produits plus chers que la moyenne de leur catégorie, classez les commandes par statut avec CASE et créez une vue de synthèse clients-commandes.</p>
HTML,
                'objectives' => ['Choisir entre sous-requête, jointure et EXISTS.', 'Exprimer des règles de classement avec CASE.', 'Créer des vues lisibles et des écritures multi-tables prudentes.'],
                'project_title' => 'Livrer une vue de pilotage des clients',
                'project_description' => 'Créez une vue qui retourne chaque client actif, son nombre de commandes et son total net finalisé, y compris les clients sans achat. Ajoutez un classement et expliquez vos choix de requête.',
                'deadline_days' => 7, 'points' => 150, 'is_paid' => false, 'price' => null,
                'questions' => [
                    $this->q('Que doit renvoyer une sous-requête scalaire utilisée comme valeur ?', 'Une seule valeur', ['Une table entière sans limite', 'Deux colonnes et plusieurs lignes', 'Toujours aucune valeur']),
                    $this->q('Que teste EXISTS ?', 'Si la sous-requête renvoie au moins une ligne', ['Si toutes les colonnes sont non NULL', 'Si la table a un index', 'Si le résultat est trié']),
                    $this->q('Qu’est-ce qu’une sous-requête corrélée ?', 'Une sous-requête qui référence une colonne de la requête englobante', ['Une requête exécutée sans serveur', 'Une requête qui modifie la clé primaire', 'Une vue à plusieurs tables']),
                    $this->q('Quel élément est obligatoire à une table dérivée dans FROM ?', 'Un alias de table', ['Un COMMIT préalable', 'Une clé primaire', 'Un LIMIT 1']),
                    $this->q('À quoi sert CASE dans une requête ?', 'Produire une valeur selon des branches conditionnelles', ['Ouvrir une transaction', 'Accorder un privilège', 'Supprimer une table']),
                    $this->q('Quelle fonction rassemble des chaînes d’un groupe ?', 'GROUP_CONCAT', ['JSON_KEYS', 'ROW_NUMBER', 'DATEDIFF']),
                    $this->q('Quelle opération peut supprimer puis recréer une ligne lors d’un conflit ?', 'REPLACE INTO', ['COALESCE', 'EXPLAIN ANALYZE', 'LEFT JOIN']),
                    $this->q('Quel usage d’une vue est pertinent ?', 'Nommer une requête récurrente et contrôler les colonnes exposées', ['Stocker automatiquement tout historique', 'Remplacer une transaction', 'Désactiver les privilèges']),
                    $this->q('À quoi sert UPDATE avec jointure ?', 'Mettre à jour une table à partir de lignes liées dans une autre table', ['Fusionner durablement les tables', 'Créer une clé primaire', 'Rendre SELECT récursif']),
                    $this->q('Quel opérateur compare à toutes les valeurs renvoyées ?', 'ALL', ['LIKE', 'DISTINCT', 'ROLLUP']),
                ],
            ],
            [
                'slug' => 'cte-fenetres-et-analytique',
                'title' => 'Analyser avec CTE, récursivité et fenêtres',
                'lesson' => <<<'HTML'
<h2>CTE simples et récursives</h2>
<p>WITH nomme une requête temporaire et clarifie une transformation. WITH RECURSIVE associe une ancre à une étape récursive, réunies par UNION ALL. Définissez une condition d’arrêt et une profondeur maximale pour éviter une récursion incontrôlée.</p>
<h2>Fonctions de fenêtre</h2>
<p>OVER calcule une valeur sans réduire les lignes. PARTITION BY redémarre le calcul par groupe; ORDER BY fixe l’ordre. ROW_NUMBER numérote chaque ligne; RANK partage les rangs ex æquo et laisse des trous; DENSE_RANK n’en laisse pas. LAG et LEAD lisent une ligne voisine.</p>
<p>Les agrégats de fenêtre calculent un cumul ou une moyenne mobile. Définissez le cadre ROWS/RANGE explicitement. Une clause WINDOW nommée permet de réutiliser une configuration.</p>
<pre><code>WITH ventes AS (
    SELECT produit_id, SUM(quantite) AS unites
    FROM lignes_commande GROUP BY produit_id
)
SELECT produit_id, DENSE_RANK() OVER (ORDER BY unites DESC) AS rang
FROM ventes;</code></pre>
<h2>Exercice guidé</h2>
<p>Classez les produits dans chaque catégorie, calculez un cumul mensuel et parcourez la hiérarchie des employés avec une CTE récursive protégée contre les cycles.</p>
HTML,
                'objectives' => ['Décomposer une requête en CTE réutilisables.', 'Construire une récursion avec ancrage et garde-fou.', 'Calculer rangs, valeurs voisines et agrégats de fenêtre.'],
                'project_title' => 'Créer un tableau de bord analytique SQL',
                'project_description' => 'Livrez une analyse qui classe les meilleurs produits par catégorie, calcule le chiffre d’affaires mensuel cumulé et compare chaque mois au précédent. Conservez les égalités et documentez les fenêtres.',
                'deadline_days' => 8, 'points' => 175, 'is_paid' => false, 'price' => null,
                'questions' => [
                    $this->q('Quel rôle joue une CTE déclarée avec WITH ?', 'Nommer un résultat temporaire utilisé par la requête suivante', ['Créer une table permanente', 'Créer un compte MySQL', 'Valider une transaction']),
                    $this->q('Quelles parties composent généralement une CTE récursive ?', 'Une ancre et une partie récursive', ['Un GRANT et un REVOKE', 'Un index et une vue', 'Un WHERE et un DELETE']),
                    $this->q('Pourquoi ajouter une condition d’arrêt à une CTE récursive ?', 'Limiter sa profondeur et arrêter la récursion', ['Convertir le résultat en JSON', 'Garantir le tri alphabétique', 'Activer autocommit']),
                    $this->q('Quelle différence distingue ROW_NUMBER de RANK en cas d’égalité ?', 'ROW_NUMBER attribue un numéro distinct; RANK partage le rang et laisse un trou', ['ROW_NUMBER ignore les lignes', 'RANK trie seulement les chaînes', 'Ils sont identiques']),
                    $this->q('Que fait DENSE_RANK après des lignes ex æquo ?', 'Continue sans laisser de trou dans le classement', ['Recommence à 1', 'Supprime les ex æquo', 'Convertit le score en pourcentage']),
                    $this->q('Quelle fonction lit généralement la valeur de la ligne précédente ?', 'LAG', ['LEAD', 'NTILE', 'GROUPING']),
                    $this->q('Quel effet a PARTITION BY dans OVER ?', 'Redémarrer le calcul de fenêtre par groupe', ['Filtrer avant WHERE', 'Verrouiller la partition disque', 'Fusionner les bases']),
                    $this->q('Pourquoi choisir explicitement ROWS ou RANGE ?', 'Pour maîtriser les lignes incluses et le comportement avec les ex æquo', ['Pour autoriser UPDATE dans une vue', 'Pour remplacer les clés étrangères', 'Pour changer l’isolation']),
                    $this->q('Comment trouver le meilleur produit de chaque catégorie ?', 'Classer par partition de catégorie puis filtrer le rang dans une requête externe', ['LIMIT 1 sans tri', 'Supprimer les catégories vides', 'Appliquer GRANT']),
                    $this->q('Une fonction de fenêtre réduit-elle chaque groupe à une ligne ?', 'Non, elle calcule une valeur tout en conservant les lignes', ['Oui, toujours comme GROUP BY', 'Oui, uniquement avec LAG', 'Seulement sans ORDER BY']),
                ],
            ],
            [
                'slug' => 'json-optimisation-et-pieges',
                'title' => 'Exploiter JSON et optimiser les requêtes',
                'lesson' => <<<'HTML'
<h2>Documents JSON</h2>
<p>MySQL valide le type JSON à l’écriture. JSON_EXTRACT ou -&gt; lit un chemin; -&gt;&gt; extrait une valeur texte non citée. JSON_CONTAINS vérifie une valeur, JSON_KEYS liste les clés et JSON_TABLE transforme un document en lignes.</p>
<p>JSON_SET ajoute ou remplace une valeur; JSON_REMOVE retire un chemin. Pour filtrer souvent une propriété, exposez-la dans une colonne générée et indexez cette colonne.</p>
<h2>Plans et index</h2>
<p>EXPLAIN décrit le plan estimé; EXPLAIN ANALYZE exécute la requête et présente des mesures. Un index composite suit le principe du préfixe gauche. Une condition SARGable laisse l’index chercher directement dans la colonne, par exemple une plage de dates plutôt que YEAR(date) = ….</p>
<p>Évitez SELECT *, limitez les résultats et contrôlez le tri. Faites attention à ONLY_FULL_GROUP_BY, aux conversions implicites, aux fuseaux, aux montants et à la sémantique de NULL.</p>
<h2>Exercice guidé</h2>
<p>Filtrez les produits par propriété JSON, aplatissez un tableau avec JSON_TABLE, puis comparez EXPLAIN et EXPLAIN ANALYZE pour une recherche par date indexée.</p>
HTML,
                'objectives' => ['Lire, rechercher et modifier une propriété JSON.', 'Interpréter EXPLAIN et EXPLAIN ANALYZE.', 'Choisir des index et écrire des filtres SARGable.'],
                'project_title' => 'Optimiser le catalogue boutique_ecole',
                'project_description' => 'Ajoutez des attributs JSON aux produits, rédigez des requêtes de recherche, proposez un index relationnel ou généré, puis joignez les plans EXPLAIN avant et après et justifiez les résultats.',
                'deadline_days' => 8, 'points' => 175, 'is_paid' => false, 'price' => null,
                'questions' => [
                    $this->q('Que renvoie généralement l’opérateur JSON -&gt;&gt; ?', 'La valeur du chemin convertie en texte non citée', ['Un objet complet obligatoirement', 'Le nombre de clés étrangères', 'Une ligne verrouillée']),
                    $this->q('Quel rôle joue JSON_CONTAINS ?', 'Tester la présence d’une valeur dans un document JSON', ['Supprimer un index', 'Créer un utilisateur', 'Compter les transactions']),
                    $this->q('Quelle fonction transforme un tableau JSON en lignes ?', 'JSON_TABLE', ['JSON_KEYS', 'JSON_REMOVE', 'JSON_STORAGE_SIZE']),
                    $this->q('À quoi sert JSON_SET ?', 'Ajouter ou remplacer une valeur à un chemin JSON', ['Retirer une ligne', 'Définir une clé étrangère', 'Lister les vues']),
                    $this->q('Comment indexer une propriété JSON filtrée souvent ?', 'L’exposer dans une colonne générée puis indexer cette colonne', ['Indexer une chaîne sans chemin', 'Remplacer InnoDB par CSV', 'Convertir JSON en clé primaire']),
                    $this->q('Quelle commande examine un plan estimé sans exécuter la requête ?', 'EXPLAIN', ['COMMIT', 'SHOW GRANTS', 'SAVEPOINT']),
                    $this->q('Que fait EXPLAIN ANALYZE ?', 'Exécute la requête et rapporte des mesures réelles', ['Supprime les lignes lues', 'Ajoute tous les index automatiquement', 'Réécrit les privilèges']),
                    $this->q('Quel filtre est le plus SARGable pour une colonne date indexée ?', 'date_commande >= début AND date_commande < fin', ['YEAR(date_commande) = année', 'CAST(date_commande AS CHAR) = ...', 'DATE_FORMAT(date_commande, ...) = ...']),
                    $this->q('Quel principe s’applique à un index composite (a, b, c) ?', 'Le préfixe gauche permet les recherches commençant par a', ['Seule c peut être recherchée', 'L’ordre des colonnes est sans effet', 'Il remplace toutes les clés primaires']),
                    $this->q('Quel choix réduit souvent les données lues ?', 'Sélectionner les colonnes nécessaires plutôt que SELECT *', ['Ajouter DISTINCT partout', 'Retirer WHERE et LIMIT', 'Convertir les nombres en texte']),
                ],
            ],
            [
                'slug' => 'lct-transactions-acid',
                'title' => 'LCT : garantir l’atomicité avec les transactions',
                'lesson' => <<<'HTML'
<h2>Rôle du LCT</h2>
<p>Le LCT (TCL) contrôle la validation des modifications. Une transaction forme une unité de travail. ACID signifie atomicité, cohérence, isolation et durabilité. InnoDB prend en charge les transactions; autocommit valide chaque instruction seule par défaut.</p>
<h2>Valider ou annuler</h2>
<p>START TRANSACTION ou BEGIN ouvre une transaction; COMMIT rend ses changements permanents; ROLLBACK les annule. SAVEPOINT marque un point de reprise et ROLLBACK TO SAVEPOINT annule seulement la partie suivante. MySQL ne fournit pas de transactions imbriquées indépendantes.</p>
<p>Regroupez les écritures qui forment une règle métier — commande, lignes et baisse de stock — et validez seulement si les contrôles réussissent. Gardez les transactions courtes et traitez les erreurs dans l’application.</p>
<pre><code>START TRANSACTION;
UPDATE produits SET stock = stock - 2 WHERE id = 7 AND stock &gt;= 2;
INSERT INTO journal_stock (produit_id, variation, motif)
VALUES (7, -2, 'Commande validee');
COMMIT;</code></pre>
<h2>Exercice guidé</h2>
<p>Simulez une commande à deux produits : si un stock est insuffisant, annulez toute la transaction. Ajoutez un SAVEPOINT pour n’annuler qu’une ligne erronée.</p>
HTML,
                'objectives' => ['Expliquer les propriétés ACID.', 'Utiliser autocommit, START TRANSACTION, COMMIT et ROLLBACK.', 'Créer et utiliser un point de sauvegarde.'],
                'project_title' => 'Sécuriser la validation d’une commande',
                'project_description' => 'Créez un scénario qui insère la commande, vérifie et réserve le stock, écrit le journal puis valide. Documentez les erreurs, l’annulation attendue et les invariants garantis.',
                'deadline_days' => 7, 'points' => 200, 'is_paid' => true, 'price' => 49.00,
                'questions' => [
                    $this->q('Que signifie l’atomicité d’une transaction ?', 'Toutes les opérations sont validées ensemble ou annulées ensemble', ['Chaque SELECT est verrouillé à vie', 'Les colonnes deviennent uniques', 'Les écritures sont sans ordre']),
                    $this->q('Quel moteur prend en charge les transactions dans ce cours ?', 'InnoDB', ['MyISAM', 'CSV', 'MEMORY uniquement']),
                    $this->q('Que fait autocommit quand il est activé ?', 'Chaque instruction réussie est validée automatiquement', ['Chaque instruction est annulée', 'Les privilèges sont accordés', 'Les résultats SELECT sont stockés']),
                    $this->q('Quelle commande rend permanents les changements ?', 'COMMIT', ['ROLLBACK', 'SAVEPOINT', 'REVOKE']),
                    $this->q('Quelle commande annule les changements non validés ?', 'ROLLBACK', ['COMMIT', 'GRANT', 'EXPLAIN']),
                    $this->q('À quoi sert SAVEPOINT ?', 'Marquer un point de reprise dans la transaction', ['Créer une transaction indépendante', 'Sauvegarder la base sur disque', 'Créer un index']),
                    $this->q('Que fait ROLLBACK TO SAVEPOINT ?', 'Annuler les opérations postérieures au point de reprise', ['Valider toute la transaction', 'Valider et fermer la connexion', 'Annuler une transaction déjà validée']),
                    $this->q('MySQL prend-il en charge les transactions imbriquées indépendantes ?', 'Non; les savepoints offrent des reprises partielles', ['Oui sans limite', 'Oui uniquement avec MyISAM', 'Oui si chaque requête utilise une vue']),
                    $this->q('Pourquoi inclure création de commande et baisse de stock dans la même transaction ?', 'Éviter une commande partielle si une étape échoue', ['Contourner le contrôle du stock', 'Indexer une colonne JSON', 'Uniformiser les prix']),
                    $this->q('Que faire si une étape métier échoue avant COMMIT ?', 'Annuler la transaction et traiter l’erreur', ['Valider les écritures partielles', 'Exécuter DROP DATABASE', 'Appeler FLUSH PRIVILEGES']),
                ],
            ],
            [
                'slug' => 'lct-isolation-verrous-concurrence',
                'title' => 'LCT : isolation, verrous et interblocages',
                'lesson' => <<<'HTML'
<h2>Anomalies de concurrence</h2>
<p>Une lecture sale voit une donnée non validée; une lecture non répétable relit une ligne modifiée; une lecture fantôme observe de nouvelles lignes. READ UNCOMMITTED, READ COMMITTED, REPEATABLE READ et SERIALIZABLE définissent des compromis. REPEATABLE READ est le niveau InnoDB par défaut.</p>
<h2>Verrouillage et traitements concurrents</h2>
<p>SELECT … FOR UPDATE verrouille les lignes sélectionnées jusqu’à la fin de la transaction. SKIP LOCKED permet à un travailleur de sauter certaines lignes déjà prises. Acquérez et libérez les verrous rapidement.</p>
<p>Un deadlock survient lorsque deux transactions attendent des verrous détenus l’une par l’autre. InnoDB choisit une transaction victime; l’application doit annuler puis rejouer l’unité complète si elle peut l’être sans danger. Traiter les lignes dans le même ordre réduit le risque.</p>
<pre><code>START TRANSACTION;
SELECT stock FROM produits WHERE id = 7 FOR UPDATE;
UPDATE produits SET stock = stock - 1 WHERE id = 7;
COMMIT;</code></pre>
<h2>Exercice guidé</h2>
<p>Dans deux sessions, simulez l’achat des dernières unités, observez l’attente et le deadlock, puis corrigez l’accès par un verrou ciblé et un ordre stable.</p>
HTML,
                'objectives' => ['Distinguer les anomalies de lecture.', 'Choisir un niveau d’isolation selon le besoin.', 'Diagnostiquer et réduire les attentes de verrou et deadlocks.'],
                'project_title' => 'Traiter les commandes sans double réservation',
                'project_description' => 'Concevez un traitement concurrent de réservation de stock avec verrouillage adapté et ordre d’accès stable. Prévoyez la gestion des attentes et une stratégie sûre de reprise après deadlock.',
                'deadline_days' => 8, 'points' => 225, 'is_paid' => true, 'price' => 39.00,
                'questions' => [
                    $this->q('Qu’est-ce qu’une lecture sale ?', 'Lire une modification non validée par une autre transaction', ['Relire une ligne validée inchangée', 'Lire une vue', 'Lire un index']),
                    $this->q('Qu’est-ce qu’une lecture non répétable ?', 'Relire la même ligne et obtenir une valeur modifiée', ['Lire une ligne d’une autre table', 'Obtenir un doublon après UNION ALL', 'Répéter une requête préparée']),
                    $this->q('Qu’est-ce qu’une lecture fantôme ?', 'Observer de nouvelles lignes répondant au même prédicat', ['Relire deux fois la même valeur', 'Lire une donnée non validée', 'Lire un JSON absent']),
                    $this->q('Quel niveau InnoDB est indiqué comme valeur par défaut ?', 'REPEATABLE READ', ['READ UNCOMMITTED', 'READ COMMITTED', 'SERIALIZABLE']),
                    $this->q('À quoi sert SELECT … FOR UPDATE ?', 'Verrouiller les lignes lues pour un traitement de mise à jour', ['Créer une vue', 'Modifier le mode SQL global', 'Interdire les SELECT']),
                    $this->q('Quel effet peut avoir SKIP LOCKED dans une file de travail ?', 'Ignorer les lignes déjà verrouillées par un autre travailleur', ['Supprimer les lignes verrouillées', 'Ignorer les clés étrangères', 'Valider la transaction']),
                    $this->q('Que fait généralement InnoDB lorsqu’il détecte un deadlock ?', 'Choisir une transaction victime à annuler', ['Valider les deux transactions', 'Désactiver tous les verrous', 'Supprimer la table']),
                    $this->q('Quelle pratique réduit le risque de deadlock ?', 'Verrouiller les ressources dans le même ordre', ['Verrouiller dans des ordres opposés', 'Garder les transactions ouvertes', 'Désactiver les contraintes']),
                    $this->q('Comment limiter les blocages inutiles ?', 'Garder les transactions courtes et verrouiller les lignes nécessaires', ['Faire des transactions très longues', 'Utiliser FOR UPDATE partout', 'Désactiver InnoDB']),
                    $this->q('À quoi sert @@transaction_isolation ?', 'Consulter le niveau d’isolation courant', ['Compter les utilisateurs', 'Lister les rôles', 'Afficher les index']),
                ],
            ],
            [
                'slug' => 'lcd-comptes-privileges-roles',
                'title' => 'LCD : contrôler les comptes, privilèges et rôles',
                'lesson' => <<<'HTML'
<h2>Comptes et moindre privilège</h2>
<p>Le LCD (DCL) organise les droits d’accès à la base. Un compte MySQL est défini par un nom et un hôte. Créez des comptes applicatifs distincts et évitez d’utiliser root. Accordez seulement les privilèges nécessaires au niveau base, table ou colonne.</p>
<h2>GRANT, REVOKE et rôles</h2>
<p>GRANT accorde un privilège; REVOKE le retire; SHOW GRANTS contrôle l’état effectif. MySQL 8 permet de créer des rôles, de leur attribuer des droits et d’assigner ces rôles à des comptes. Définissez les rôles par défaut pour les activer à la connexion. FLUSH PRIVILEGES n’est pas requis après GRANT/REVOKE.</p>
<p>MySQL ne fournit pas DENY : retirez le rôle ou le privilège qui donne l’accès. Une vue peut exposer uniquement les colonnes nécessaires. Côté application, les requêtes préparées protègent les valeurs contre l’injection SQL; les privilèges minimaux forment une défense complémentaire.</p>
<pre><code>CREATE ROLE 'role_lecture_catalogue';
GRANT SELECT ON boutique_ecole.v_catalogue_public TO 'role_lecture_catalogue';
GRANT 'role_lecture_catalogue' TO 'catalogue_web'@'localhost';
SET DEFAULT ROLE 'role_lecture_catalogue' TO 'catalogue_web'@'localhost';</code></pre>
<h2>Exercice guidé</h2>
<p>Créez un compte de lecture limité à une vue, un compte stockier autorisé à modifier uniquement stock, puis retirez un privilège accordé par erreur.</p>
HTML,
                'objectives' => ['Créer des comptes définis par leur hôte.', 'Accorder et retirer des droits au périmètre minimal.', 'Organiser les autorisations avec des rôles et des vues.'],
                'project_title' => 'Définir la matrice des accès de boutique_ecole',
                'project_description' => 'Livrez un script de comptes et rôles pour lecture du catalogue, gestion de stock et vente. Limitez les droits, ajoutez une vue publique, prouvez les droits avec SHOW GRANTS et expliquez la protection contre l’injection SQL.',
                'deadline_days' => 8, 'points' => 225, 'is_paid' => true, 'price' => 39.00,
                'questions' => [
                    $this->q('Comment MySQL distingue-t-il un compte utilisateur ?', 'Par le nom de compte et l’hôte', ['Par le mot de passe seulement', 'Par le nom de la base', 'Par le rôle root']),
                    $this->q('Quel est le principe du moindre privilège ?', 'N’accorder que les droits et le périmètre nécessaires', ['Donner tous les privilèges à chacun', 'Partager root', 'Retirer toutes les contraintes']),
                    $this->q('Quelle instruction accorde un privilège ?', 'GRANT', ['REVOKE', 'ROLLBACK', 'EXPLAIN']),
                    $this->q('Quelle instruction retire un privilège ?', 'REVOKE', ['GRANT', 'COMMIT', 'JSON_SET']),
                    $this->q('Que permet SHOW GRANTS ?', 'Vérifier les privilèges accordés à un compte ou rôle', ['Lire le journal des commandes', 'Créer un index', 'Modifier JSON']),
                    $this->q('Comment réutiliser un ensemble de privilèges pour plusieurs comptes ?', 'Créer un rôle et l’attribuer aux comptes', ['Copier le mot de passe root', 'Créer une table applicative sans GRANT', 'Utiliser UNION']),
                    $this->q('Pourquoi définir un rôle par défaut ?', 'Pour l’activer automatiquement à l’ouverture de session', ['Pour le supprimer à la connexion', 'Pour le rendre administrateur global', 'Pour remplacer l’hôte du compte']),
                    $this->q('Faut-il exécuter FLUSH PRIVILEGES après GRANT ou REVOKE ?', 'Non, ces instructions mettent directement à jour les droits', ['Oui après chaque SELECT', 'Oui seulement avec InnoDB', 'Oui uniquement après COMMIT']),
                    $this->q('MySQL possède-t-il une instruction DENY ?', 'Non; il faut retirer le droit ou le rôle qui accorde l’accès', ['Oui, DENY SELECT', 'Oui, ROLLBACK DENY', 'Oui, ALTER USER DENY']),
                    $this->q('Quel mécanisme protège les valeurs contre l’injection SQL ?', 'Les requêtes préparées avec paramètres liés', ['La concaténation manuelle de chaînes', 'Le masquage du bouton dans le navigateur', 'ORDER BY']),
                ],
            ],
        ];
    }

    /**
     * @param  list<array{question: string, correct: string, distractors: list<string>}>  $questions
     */
    private function syncQuestions(Assessment $assessment, array $questions): void
    {
        foreach ($questions as $index => $questionData) {
            $question = AssessmentQuestion::query()->updateOrCreate(
                ['assessment_id' => $assessment->getKey(), 'sort_order' => $index + 1],
                [
                    'question_text' => $questionData['question'],
                    'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
                    'allows_multiple_answers' => false,
                    'allows_justification' => false,
                    'requires_justification' => false,
                    'points' => 1,
                    'accepted_answers' => null,
                    'code_test_input' => null,
                    'expected_output' => null,
                ],
            );

            $optionTexts = [$questionData['correct'], ...$questionData['distractors']];

            foreach ($optionTexts as $optionIndex => $optionText) {
                $question->options()->updateOrCreate(
                    ['option_text' => $optionText],
                    ['is_correct' => $optionIndex === 0],
                );
            }

            $question->options()->whereNotIn('option_text', $optionTexts)->delete();
        }

        AssessmentQuestion::query()
            ->where('assessment_id', $assessment->getKey())
            ->whereNotIn('sort_order', range(1, count($questions)))
            ->delete();
    }

    /**
     * @param  list<string>  $distractors
     * @return array{question: string, correct: string, distractors: list<string>}
     */
    private function q(string $question, string $correct, array $distractors): array
    {
        return compact('question', 'correct', 'distractors');
    }
}
