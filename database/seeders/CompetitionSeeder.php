<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\CompetitionSeason;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CompetitionSeeder extends Seeder
{
    /**
     * Seed every supported competition format with its own timed assessment.
     */
    public function run(): void
    {
        $this->call(CompetitionSeasonSeeder::class);

        $season = CompetitionSeason::query()
            ->where('slug', 'gaudev-saison-'.now()->year)
            ->firstOrFail();
        $creatorId = User::query()
            ->where('email', 'gauthierlobanga914@gmail.com')
            ->value('id');

        DB::transaction(function () use ($season, $creatorId): void {
            foreach ($this->competitionCatalog() as $competition) {
                $eventStartsAt = now()->addDays($competition['days_until_event']);
                $eventEndsAt = $eventStartsAt->copy()->addDays($competition['submission_window_days']);
                $assessment = $this->seedAssessment($competition);
                $announcement = Announcement::query()->firstOrNew([
                    'title' => $competition['title'],
                    'event_type' => 'competition',
                ]);

                if (! $announcement->exists || ! $announcement->registrations()->exists()) {
                    $announcement->fill([
                        'target_audience' => 'all',
                        'type' => 'feature',
                        'event_format' => $competition['event_format'],
                        'event_location' => $competition['event_location'],
                        'event_starts_at' => $eventStartsAt,
                        'event_ends_at' => $eventEndsAt,
                        'competition_format' => $competition['format'],
                        'competition_registration_deadline' => $eventStartsAt->copy()->subDays(2),
                        'competition_submission_deadline' => $eventEndsAt,
                        'competition_rules' => $competition['rules'],
                        'competition_prize' => $competition['prize'],
                        'competition_judging_criteria' => $competition['judging_criteria'],
                        'competition_show_leaderboard' => true,
                        'competition_season_id' => $season->getKey(),
                        'competition_assessment_id' => $assessment->getKey(),
                        'competition_rubric' => $competition['rubric'],
                        'competition_question_count' => count($competition['questions']),
                        'competition_duration_minutes' => $competition['duration_minutes'],
                        'competition_max_participants' => $competition['maximum_participants'],
                        'competition_max_laureates' => 3,
                        'competition_finalist_places' => 5,
                        'competition_finalist_discount_percent' => 10,
                        'competition_reward_sessions' => 4,
                        'requires_paid_registration' => true,
                        'price' => 0,
                        'currency' => 'USD',
                        'created_by' => $creatorId,
                        'message' => $competition['message'],
                        'starts_at' => now(),
                        'ends_at' => $eventEndsAt,
                        'is_active' => true,
                    ])->save();
                }
            }
        });

        $this->command?->info('Les cinq formats de concours et leurs évaluations sont prêts.');
    }

    /**
     * @param  array{
     *     assessment_title: string,
     *     assessment_description: string,
     *     duration_minutes: int,
     *     questions: list<array{question: string, correct: string, distractors: list<string>}>
     * }  $competition
     */
    private function seedAssessment(array $competition): Assessment
    {
        $assessment = Assessment::query()->firstOrNew([
            'title' => $competition['assessment_title'],
            'formation_id' => null,
            'formation_module_id' => null,
        ]);

        if ($assessment->exists && $assessment->attempts()->exists()) {
            return $assessment;
        }

        $assessment->fill([
            'description' => $competition['assessment_description'],
            'type' => 'quiz',
            'duration_minutes' => $competition['duration_minutes'],
            'attempts_limit' => 1,
            'passing_score' => 60,
            'is_active' => true,
        ])->save();

        foreach ($competition['questions'] as $questionIndex => $questionData) {
            $question = AssessmentQuestion::query()->updateOrCreate(
                [
                    'assessment_id' => $assessment->getKey(),
                    'sort_order' => $questionIndex + 1,
                ],
                [
                    'question_text' => $questionData['question'],
                    'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
                    'allows_multiple_answers' => false,
                    'allows_justification' => false,
                    'points' => 10,
                ],
            );

            $options = [$questionData['correct'], ...$questionData['distractors']];
            $correctPosition = $questionIndex % count($options);
            $orderedOptions = [
                ...array_slice($options, $correctPosition),
                ...array_slice($options, 0, $correctPosition),
            ];

            foreach ($orderedOptions as $optionIndex => $optionText) {
                $question->options()->updateOrCreate(
                    ['sort_order' => $optionIndex + 1],
                    [
                        'option_text' => $optionText,
                        'is_correct' => $optionText === $questionData['correct'],
                    ],
                );
            }
        }

        return $assessment;
    }

    /**
     * @return list<array{
     *     format: string,
     *     title: string,
     *     message: string,
     *     event_format: string,
     *     event_location: string,
     *     rules: string,
     *     judging_criteria: string,
     *     prize: string,
     *     assessment_title: string,
     *     assessment_description: string,
     *     days_until_event: int,
     *     submission_window_days: int,
     *     duration_minutes: int,
     *     maximum_participants: int,
     *     rubric: list<array{label: string, max_points: int}>,
     *     questions: list<array{question: string, correct: string, distractors: list<string>}>
     * }>
     */
    private function competitionCatalog(): array
    {
        return [
            [
                'format' => 'weekly_league',
                'title' => 'Challenge Gaudev · Ligue Full-Stack',
                'message' => 'Un rendez-vous régulier pour concevoir, tester et améliorer une fonctionnalité web complète. Le classement valorise la qualité de la solution et la progression, pas seulement la vitesse.',
                'event_format' => 'online',
                'event_location' => 'Épreuve et remise en ligne sur Gaudev.',
                'rules' => 'Réalisez l’épreuve avec vos propres travaux. Les bibliothèques et documentations publiques sont autorisées si elles sont citées. Le partage de réponses, l’usurpation d’identité et la réutilisation du travail d’un autre participant entraînent l’annulation de la participation. Remettez une solution reproductible avant la clôture.',
                'judging_criteria' => 'La correction examine le respect du besoin, la qualité des choix techniques, les tests et la capacité à expliquer les compromis. Les égalités sont départagées par la qualité des preuves et la date de remise.',
                'prize' => 'Les trois premiers reçoivent jusqu’à quatre séances de mentorat. Les cinq finalistes reçoivent une attestation de participation et une réduction de 10 % sur une formation éligible.',
                'assessment_title' => 'Qualification · Ligue Full-Stack Gaudev',
                'assessment_description' => 'Épreuve de qualification de 10 questions sur les pratiques web full-stack. Une tentative, 30 minutes, score maximal de 100 points.',
                'days_until_event' => 7,
                'submission_window_days' => 7,
                'duration_minutes' => 30,
                'maximum_participants' => 200,
                'rubric' => [
                    ['label' => 'Fonctionnalité et respect du besoin', 'max_points' => 35],
                    ['label' => 'Architecture et qualité du code', 'max_points' => 25],
                    ['label' => 'Expérience et accessibilité', 'max_points' => 20],
                    ['label' => 'Tests et démonstration reproductible', 'max_points' => 20],
                ],
                'questions' => [
                    ['question' => 'Quel est l’objectif principal d’une validation côté serveur ?', 'correct' => 'Empêcher les données invalides ou forgées d’atteindre la logique métier.', 'distractors' => ['Améliorer uniquement l’apparence du formulaire.', 'Remplacer toutes les contraintes de la base de données.', 'Éviter d’afficher les erreurs à l’utilisateur.']],
                    ['question' => 'Où appliquer une autorisation qui doit protéger une action métier ?', 'correct' => 'Côté serveur, via une policy ou une règle d’autorisation appelée par l’action.', 'distractors' => ['Uniquement en masquant le bouton dans le navigateur.', 'Dans le texte d’aide du formulaire.', 'Dans une variable JavaScript modifiable par le client.']],
                    ['question' => 'Quand une transaction de base de données est-elle particulièrement utile ?', 'correct' => 'Quand plusieurs écritures doivent réussir ou être annulées ensemble.', 'distractors' => ['Pour accélérer une requête de lecture simple.', 'Pour remplacer une validation utilisateur.', 'Pour conserver une connexion HTTP ouverte.']],
                    ['question' => 'Quel est le bénéfice principal d’un index adapté à une colonne filtrée souvent ?', 'correct' => 'Réduire le coût de recherche sur les lignes correspondant au filtre.', 'distractors' => ['Garantir que toutes les valeurs sont uniques.', 'Chiffrer les valeurs de cette colonne.', 'Éviter de définir les relations Eloquent.']],
                    ['question' => 'Comment éviter les injections SQL lors d’une recherche ?', 'correct' => 'Utiliser les paramètres liés des requêtes ou les méthodes Eloquent prévues.', 'distractors' => ['Concaténer directement la saisie dans une chaîne SQL.', 'Supprimer les espaces de la saisie uniquement.', 'Encoder la requête SQL en HTML.']],
                    ['question' => 'À quoi sert un test de régression après une correction ?', 'correct' => 'Vérifier que le comportement corrigé fonctionne et que le défaut ne réapparaît pas.', 'distractors' => ['Remplacer la revue de code et la validation métier.', 'Mesurer la vitesse de frappe du développeur.', 'Publier automatiquement la fonctionnalité.']],
                    ['question' => 'Quel choix rend une interface plus accessible au clavier ?', 'correct' => 'Utiliser des contrôles natifs, un ordre de tabulation logique et un focus visible.', 'distractors' => ['Remplacer les boutons par des éléments sans rôle.', 'Désactiver le focus pour alléger le style.', 'Rendre toutes les actions disponibles au survol seulement.']],
                    ['question' => 'Pourquoi limiter les données renvoyées par une API ?', 'correct' => 'Réduire l’exposition d’informations et le volume inutile transmis au client.', 'distractors' => ['Empêcher tout contrôle d’autorisation.', 'Éviter de documenter les champs retournés.', 'Permettre au navigateur de modifier la base directement.']],
                    ['question' => 'Où stocker un secret utilisé par une application déployée ?', 'correct' => 'Dans une configuration de secrets protégée et injectée dans l’environnement.', 'distractors' => ['Dans le dépôt Git avec le code source.', 'Dans une feuille CSS publique.', 'Dans un commentaire affiché dans l’interface.']],
                    ['question' => 'Quelle information rend une remise technique facile à vérifier ?', 'correct' => 'Les étapes de lancement, les décisions importantes et les vérifications exécutées.', 'distractors' => ['Le nom du fichier final uniquement.', 'Une capture sans indication du résultat attendu.', 'Une liste de dépendances sans instructions.']],
                ],
            ],
            [
                'format' => 'code_challenge',
                'title' => 'Challenge Gaudev · Défi Algorithmes',
                'message' => 'Résolvez une série de problèmes de programmation avec une attention particulière portée aux cas limites, à la complexité et à la lisibilité.',
                'event_format' => 'online',
                'event_location' => 'Épreuve chronométrée en ligne sur Gaudev.',
                'rules' => 'Écrivez une solution personnelle dans l’environnement prévu. Les bibliothèques standard du langage sont autorisées. Les réponses copiées, les échanges de solutions pendant l’épreuve et les attaques contre la plateforme sont interdits. Vérifiez les entrées vides, les doublons et les tailles limites avant la remise.',
                'judging_criteria' => 'Les solutions sont évaluées sur la correction fonctionnelle, la complexité temporelle et mémoire, le traitement des cas limites et la clarté du code. Les résultats automatisés sont complétés par une revue des remises finalistes.',
                'prize' => 'Les trois premiers reçoivent jusqu’à quatre séances de mentorat algorithmique. Les cinq finalistes obtiennent une attestation et une réduction de 10 % sur une formation éligible.',
                'assessment_title' => 'Qualification · Défi Algorithmes Gaudev',
                'assessment_description' => 'Épreuve de qualification de 10 questions sur les algorithmes, structures de données et analyses de complexité. Une tentative, 45 minutes, score maximal de 100 points.',
                'days_until_event' => 14,
                'submission_window_days' => 10,
                'duration_minutes' => 45,
                'maximum_participants' => 150,
                'rubric' => [
                    ['label' => 'Exactitude fonctionnelle', 'max_points' => 40],
                    ['label' => 'Complexité et efficacité', 'max_points' => 25],
                    ['label' => 'Lisibilité et structure', 'max_points' => 20],
                    ['label' => 'Cas limites et tests', 'max_points' => 15],
                ],
                'questions' => [
                    ['question' => 'Quelle complexité décrit une recherche binaire dans un tableau trié ?', 'correct' => 'O(log n)', 'distractors' => ['O(n)', 'O(n log n)', 'O(1) pour toute entrée.']],
                    ['question' => 'Quelle structure convient pour vérifier rapidement si une valeur a déjà été vue ?', 'correct' => 'Un ensemble basé sur une table de hachage.', 'distractors' => ['Une file FIFO parcourue entièrement.', 'Une pile triée sans index.', 'Une liste chaînée parcourue depuis la tête à chaque fois.']],
                    ['question' => 'Quelle structure suit naturellement l’ordre premier entré, premier sorti ?', 'correct' => 'Une file.', 'distractors' => ['Une pile.', 'Un tas max.', 'Un arbre binaire de recherche.']],
                    ['question' => 'Quelle structure convient à une exploration en profondeur d’un graphe ?', 'correct' => 'Une pile explicite ou la pile d’appels récursive.', 'distractors' => ['Une file de priorité obligatoire.', 'Un tableau trié par ordre alphabétique.', 'Une table de hachage utilisée seule.']],
                    ['question' => 'Pour trouver le plus court chemin dans un graphe non pondéré, quel parcours est adapté ?', 'correct' => 'Un parcours en largeur.', 'distractors' => ['Un parcours en profondeur sans suivi des distances.', 'Un tri par ordre alphabétique des sommets.', 'Un parcours qui ignore les arêtes.']],
                    ['question' => 'Pourquoi une table de hachage peut-elle avoir un coût défavorable dans certains cas ?', 'correct' => 'Des collisions nombreuses peuvent dégrader les opérations.', 'distractors' => ['Elle ne peut stocker que des nombres.', 'Elle trie toujours ses clés en O(n).', 'Elle interdit toute recherche par clé.']],
                    ['question' => 'Que garantit l’invariant d’une fenêtre glissante dans un tableau ?', 'correct' => 'La fenêtre représente le sous-ensemble courant pendant son déplacement contrôlé.', 'distractors' => ['Le tableau devient automatiquement trié.', 'Chaque élément n’est jamais relu.', 'La mémoire utilisée devient toujours constante.']],
                    ['question' => 'Quel est le coût asymptotique usuel du tri fusion ?', 'correct' => 'O(n log n)', 'distractors' => ['O(log n)', 'O(n²) dans tous les cas.', 'O(1)']],
                    ['question' => 'Pourquoi analyser aussi la complexité mémoire d’un algorithme ?', 'correct' => 'Pour anticiper les besoins en mémoire selon la taille des entrées.', 'distractors' => ['Pour connaître le temps exact sur chaque machine.', 'Pour éviter d’écrire des tests.', 'Pour rendre les entrées automatiquement valides.']],
                    ['question' => 'Quel ensemble de tests aide le mieux à valider une fonction de recherche ?', 'correct' => 'Valeur présente, valeur absente, tableau vide, doublons et limites de taille.', 'distractors' => ['Un seul tableau moyen avec une valeur présente.', 'Uniquement des entrées aléatoires sans résultat attendu.', 'Des cas qui ne déclenchent jamais la fonction.']],
                ],
            ],
            [
                'format' => 'ctf',
                'title' => 'Challenge Gaudev · CTF Sécurité Web',
                'message' => 'Une compétition de cybersécurité défensive dans un environnement isolé et autorisé : analysez des scénarios pédagogiques, identifiez les failles et expliquez les corrections.',
                'event_format' => 'online',
                'event_location' => 'Laboratoire CTF isolé et autorisé, accessible en ligne.',
                'rules' => 'Toutes les manipulations doivent rester dans le laboratoire explicitement fourni pour le concours. Il est interdit de scanner, tester ou perturber un système externe, un compte réel ou l’infrastructure Gaudev. Ne publiez pas de données sensibles. Signalez les résultats avec une preuve minimale et une recommandation de correction.',
                'judging_criteria' => 'Le jury évalue l’identification exacte du risque, la preuve reproductible dans le laboratoire, la compréhension de l’impact et la qualité de la mitigation proposée. Toute action hors périmètre entraîne l’exclusion.',
                'prize' => 'Les trois premiers reçoivent jusqu’à quatre séances de mentorat en sécurité applicative. Les cinq finalistes obtiennent une attestation et une réduction de 10 % sur une formation éligible.',
                'assessment_title' => 'Qualification · CTF Sécurité Web Gaudev',
                'assessment_description' => 'Épreuve de qualification de 10 questions sur les vulnérabilités web et leur prévention. Une tentative, 45 minutes, score maximal de 100 points.',
                'days_until_event' => 21,
                'submission_window_days' => 2,
                'duration_minutes' => 45,
                'maximum_participants' => 100,
                'rubric' => [
                    ['label' => 'Identification et compréhension du risque', 'max_points' => 35],
                    ['label' => 'Preuve reproductible dans le périmètre', 'max_points' => 25],
                    ['label' => 'Correction et réduction du risque', 'max_points' => 25],
                    ['label' => 'Rapport responsable et clair', 'max_points' => 15],
                ],
                'questions' => [
                    ['question' => 'Quel mécanisme réduit le risque d’injection SQL dans une recherche ?', 'correct' => 'Les requêtes préparées avec paramètres liés.', 'distractors' => ['La concaténation de la saisie après un trim.', 'Le masquage du champ dans l’interface.', 'Le stockage de la requête dans un fichier public.']],
                    ['question' => 'Quelle mesure réduit le risque de XSS lors de l’affichage d’un texte utilisateur ?', 'correct' => 'Échapper le contenu selon le contexte de sortie et éviter le HTML brut non contrôlé.', 'distractors' => ['Supprimer uniquement les espaces.', 'Chiffrer le texte puis le rendre comme HTML.', 'Désactiver les journaux du navigateur.']],
                    ['question' => 'À quoi sert principalement un jeton CSRF ?', 'correct' => 'Vérifier qu’une requête modifiant l’état provient d’une session légitime.', 'distractors' => ['Chiffrer les mots de passe dans la base.', 'Remplacer l’autorisation sur la ressource.', 'Empêcher les erreurs de validation.']],
                    ['question' => 'Quelle pratique protège correctement les mots de passe stockés ?', 'correct' => 'Un hachage lent dédié aux mots de passe avec un sel géré par la bibliothèque.', 'distractors' => ['Un chiffrement réversible avec une clé dans le dépôt.', 'Un encodage Base64.', 'Un hachage rapide non salé.']],
                    ['question' => 'Quel contrôle est essentiel contre une élévation de privilèges ?', 'correct' => 'Vérifier côté serveur le droit de l’utilisateur sur chaque action et ressource.', 'distractors' => ['Cacher les liens d’administration en CSS.', 'Utiliser un identifiant difficile à deviner sans contrôle d’accès.', 'Demander le rôle dans un champ modifiable du formulaire.']],
                    ['question' => 'Quel est le risque typique d’une SSRF ?', 'correct' => 'L’application est amenée à effectuer une requête vers une destination interne ou non autorisée.', 'distractors' => ['Le navigateur trie les réponses par date.', 'La base de données perd son index primaire.', 'Un fichier CSS devient inaccessible.']],
                    ['question' => 'Quelle mesure protège les secrets d’API ?', 'correct' => 'Les conserver dans un gestionnaire de secrets ou l’environnement sécurisé et limiter leur portée.', 'distractors' => ['Les ajouter à un dépôt privé sans rotation.', 'Les placer dans le code JavaScript livré au navigateur.', 'Les partager dans les messages de logs.']],
                    ['question' => 'Comment réduire le risque lié à un fichier téléversé ?', 'correct' => 'Contrôler le type réel, la taille, le nom et le stocker hors de la racine publique si possible.', 'distractors' => ['Faire confiance à l’extension fournie par le navigateur.', 'Exécuter le fichier pour détecter son type.', 'Autoriser tout type avec un nom unique.']],
                    ['question' => 'Quel principe aide à limiter l’impact d’un compte de service compromis ?', 'correct' => 'Le principe du moindre privilège avec des droits limités au besoin.', 'distractors' => ['Un compte partagé avec accès administrateur global.', 'Une clé sans expiration utilisée partout.', 'La désactivation de toute journalisation.']],
                    ['question' => 'Que doit contenir un signalement responsable de vulnérabilité ?', 'correct' => 'Le périmètre, une reproduction minimale, l’impact et une proposition de mitigation sans données superflues.', 'distractors' => ['Des données personnelles de tous les utilisateurs affectés.', 'Une exploitation sur des systèmes tiers pour prouver l’impact.', 'La publication immédiate de tous les secrets trouvés.']],
                ],
            ],
            [
                'format' => 'hackathon',
                'title' => 'Challenge Gaudev · Hackathon Produit Numérique',
                'message' => 'En équipe, partez d’un besoin réel, réalisez un prototype testable en temps limité et présentez vos choix avec une démonstration claire.',
                'event_format' => 'hybrid',
                'event_location' => 'Équipe à distance ou sur site selon les modalités communiquées aux participants.',
                'rules' => 'Les équipes conservent la propriété de leurs créations et déclarent les outils, bibliothèques et contenus tiers utilisés. Le prototype doit être réalisable et démontrable dans le temps imparti. Respectez les licences, la confidentialité des données et les règles de conduite. Aucune donnée réelle sensible ne doit être utilisée.',
                'judging_criteria' => 'Le jury évalue la pertinence du problème, la valeur pour les utilisateurs, le fonctionnement du prototype, la qualité technique, l’accessibilité, la collaboration et la clarté de la démonstration.',
                'prize' => 'Les équipes lauréates bénéficient de séances de mentorat pour faire évoluer leur prototype. Les finalistes reçoivent une attestation et une réduction individuelle de 10 % sur une formation éligible.',
                'assessment_title' => 'Qualification · Hackathon Produit Gaudev',
                'assessment_description' => 'Épreuve de qualification de 10 questions sur le cadrage, le prototypage, la collaboration et la livraison d’un produit numérique. Une tentative, 45 minutes, score maximal de 100 points.',
                'days_until_event' => 28,
                'submission_window_days' => 2,
                'duration_minutes' => 45,
                'maximum_participants' => 80,
                'rubric' => [
                    ['label' => 'Compréhension du besoin utilisateur', 'max_points' => 25],
                    ['label' => 'Prototype fonctionnel et démontrable', 'max_points' => 30],
                    ['label' => 'Qualité technique et sécurité', 'max_points' => 20],
                    ['label' => 'Accessibilité et expérience', 'max_points' => 10],
                    ['label' => 'Collaboration et présentation', 'max_points' => 15],
                ],
                'questions' => [
                    ['question' => 'Quelle première étape réduit le risque de construire une solution au mauvais problème ?', 'correct' => 'Clarifier les utilisateurs, leur besoin et le résultat attendu.', 'distractors' => ['Choisir immédiatement la base de données.', 'Ajouter un maximum de fonctionnalités.', 'Commencer par optimiser une architecture non testée.']],
                    ['question' => 'Comment définir un MVP utile ?', 'correct' => 'Sélectionner le plus petit parcours qui permet de vérifier une hypothèse importante.', 'distractors' => ['Livrer une maquette sans interaction.', 'Inclure toutes les idées proposées par l’équipe.', 'Supprimer les critères d’acceptation.']],
                    ['question' => 'Quel élément rend une démonstration de prototype convaincante ?', 'correct' => 'Un scénario utilisateur préparé qui montre un résultat observable et ses limites.', 'distractors' => ['Une présentation sans parcours exécutable.', 'Une liste de technologies sans besoin associé.', 'Une promesse de fonctionnalités non implémentées.']],
                    ['question' => 'Pourquoi découper le travail en tâches courtes pendant un hackathon ?', 'correct' => 'Rendre la progression visible et détecter tôt les blocages ou dépendances.', 'distractors' => ['Éviter toute communication entre les membres.', 'Reporter la validation jusqu’à la fin.', 'Permettre à chacun de modifier la même partie sans coordination.']],
                    ['question' => 'Comment gérer une dépendance technique risquée avec peu de temps ?', 'correct' => 'Tester rapidement un parcours minimal et prévoir une solution de repli.', 'distractors' => ['Attendre la dernière heure avant de l’essayer.', 'La conserver même si elle bloque le prototype.', 'Ajouter d’autres dépendances avant de valider celle-ci.']],
                    ['question' => 'Quelle précaution faut-il prendre avec des données de démonstration ?', 'correct' => 'Utiliser des données fictives et éviter toute information personnelle réelle.', 'distractors' => ['Copier la base de production pour gagner du temps.', 'Partager des identifiants temporaires dans le dépôt.', 'Désactiver les contrôles d’accès sur l’environnement.']],
                    ['question' => 'Quel usage du contrôle de version aide le mieux une équipe ?', 'correct' => 'Des changements petits, décrits et intégrés fréquemment après vérification.', 'distractors' => ['Un seul commit géant à la clôture.', 'Le partage d’un compte Git commun.', 'L’absence de revue pour éviter les conflits.']],
                    ['question' => 'Quelle amélioration d’accessibilité est prioritaire dans un prototype web ?', 'correct' => 'Des libellés explicites, une navigation clavier et un contraste lisible.', 'distractors' => ['Des informations indiquées uniquement par la couleur.', 'Un texte plus petit pour afficher davantage de contenu.', 'Des actions accessibles uniquement au survol.']],
                    ['question' => 'Comment choisir une fonctionnalité lorsque le temps restant est court ?', 'correct' => 'Prioriser sa valeur pour le scénario central et son coût de réalisation.', 'distractors' => ['Choisir celle qui utilise la technologie la plus nouvelle.', 'Commencer toutes les fonctionnalités en parallèle.', 'Ignorer les critères de réussite définis avec le besoin.']],
                    ['question' => 'Que doit annoncer l’équipe pendant la présentation finale ?', 'correct' => 'Le problème, le parcours démontré, les choix, les limites et la prochaine étape.', 'distractors' => ['Uniquement le nom du produit.', 'Des capacités qui ne sont pas présentes dans le prototype.', 'La quantité de code écrite sans démonstration.']],
                ],
            ],
            [
                'format' => 'project',
                'title' => 'Challenge Gaudev · Projet Application Métier',
                'message' => 'Concevez une application métier de bout en bout : besoin documenté, modèle cohérent, fonctionnalités vérifiables, sécurité et démonstration reproductible.',
                'event_format' => 'online',
                'event_location' => 'Présentation et dépôt des projets en ligne sur Gaudev.',
                'rules' => 'Le projet doit être réalisé par son auteur ou son équipe déclarée. Indiquez les contributions et dépendances externes. Le dépôt doit inclure un lien fonctionnel ou un dépôt source accessible, des instructions de lancement et les données fictives nécessaires à la démonstration. N’incluez aucun secret ni donnée personnelle réelle.',
                'judging_criteria' => 'Le jury examine le cadrage métier, la cohérence du modèle, les fonctionnalités, la qualité et la sécurité du code, les tests, l’accessibilité, la documentation et la qualité de la démonstration.',
                'prize' => 'Les trois meilleurs projets reçoivent jusqu’à quatre séances de mentorat produit et technique. Les cinq finalistes obtiennent une attestation et une réduction de 10 % sur une formation éligible.',
                'assessment_title' => 'Qualification · Projet Application Métier Gaudev',
                'assessment_description' => 'Épreuve de qualification de 10 questions sur l’analyse, la modélisation, la réalisation et la livraison d’une application métier. Une tentative, 45 minutes, score maximal de 100 points.',
                'days_until_event' => 14,
                'submission_window_days' => 30,
                'duration_minutes' => 45,
                'maximum_participants' => 120,
                'rubric' => [
                    ['label' => 'Besoin métier et critères d’acceptation', 'max_points' => 25],
                    ['label' => 'Modèle et architecture', 'max_points' => 20],
                    ['label' => 'Fonctionnalités et qualité de réalisation', 'max_points' => 25],
                    ['label' => 'Sécurité et stratégie de tests', 'max_points' => 20],
                    ['label' => 'Documentation et démonstration', 'max_points' => 10],
                ],
                'questions' => [
                    ['question' => 'À quoi servent des critères d’acceptation vérifiables ?', 'correct' => 'À définir des résultats observables permettant de confirmer qu’un besoin est satisfait.', 'distractors' => ['À choisir la couleur de l’interface sans valider le besoin.', 'À remplacer les échanges avec les utilisateurs.', 'À garantir qu’aucune évolution ne sera nécessaire.']],
                    ['question' => 'Où placer une règle métier qui doit être respectée par plusieurs interfaces ?', 'correct' => 'Dans la logique métier côté serveur, avec les contraintes de données pertinentes.', 'distractors' => ['Uniquement dans le composant JavaScript d’un formulaire.', 'Dans le texte d’aide visible par l’utilisateur.', 'Dans une maquette non reliée au code.']],
                    ['question' => 'Quel est l’intérêt d’une contrainte de clé étrangère ?', 'correct' => 'Empêcher les références vers des enregistrements inexistants et préserver l’intégrité relationnelle.', 'distractors' => ['Remplacer les autorisations d’accès.', 'Chiffrer automatiquement les colonnes.', 'Accélérer toutes les requêtes sans index.']],
                    ['question' => 'Quand faut-il utiliser une transaction lors d’une opération métier ?', 'correct' => 'Lorsque plusieurs changements liés doivent être validés ou annulés ensemble.', 'distractors' => ['Pour chaque lecture sans écriture.', 'Pour masquer une exception sans traitement.', 'Pour empêcher le navigateur d’envoyer deux requêtes.']],
                    ['question' => 'Quel principe aide à éviter la duplication d’une règle de validation complexe ?', 'correct' => 'Centraliser la règle côté serveur dans une couche métier adaptée et la réutiliser.', 'distractors' => ['La répéter dans chaque vue sans test.', 'La conserver uniquement dans le navigateur.', 'La remplacer par une consigne écrite.']],
                    ['question' => 'Que vérifie une policy d’autorisation sur une ressource ?', 'correct' => 'Si l’utilisateur courant peut exécuter une action sur cette ressource précise.', 'distractors' => ['Si le formulaire a le bon style.', 'Si la migration existe sur le poste local.', 'Si l’URL contient un identifiant difficile à deviner.']],
                    ['question' => 'Quel test protège le mieux un parcours métier critique ?', 'correct' => 'Un test qui exécute le parcours avec ses règles, ses autorisations et ses résultats attendus.', 'distractors' => ['Un test qui vérifie uniquement le nom de la classe.', 'Une capture d’écran sans assertion.', 'Un test qui ignore les erreurs de validation.']],
                    ['question' => 'Quelle stratégie réduit le risque d’une migration en production ?', 'correct' => 'La tester sur une copie représentative et vérifier l’impact sur les données et le déploiement.', 'distractors' => ['La lancer d’abord en production sans sauvegarde.', 'Supprimer les anciennes colonnes avant d’examiner leurs usages.', 'Modifier manuellement le schéma sans historique.']],
                    ['question' => 'Qu’est-ce qui rend une remise de projet reproductible ?', 'correct' => 'Des instructions de configuration, des variables d’exemple et des étapes de lancement vérifiées.', 'distractors' => ['Un lien vers le dépôt sans instructions.', 'Des secrets réels copiés dans un fichier partagé.', 'Une vidéo sans accès au livrable.']],
                    ['question' => 'Quelle pratique améliore la sécurité des journaux applicatifs ?', 'correct' => 'Journaliser les événements utiles en excluant mots de passe, jetons et données sensibles.', 'distractors' => ['Enregistrer le contenu complet de chaque requête.', 'Désactiver les journaux pour éviter les alertes.', 'Afficher les traces techniques à tous les utilisateurs.']],
                ],
            ],
        ];
    }
}
