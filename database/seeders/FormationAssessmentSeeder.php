<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\Formation;
use App\Models\FormationModule;
use Illuminate\Database\Seeder;

class FormationAssessmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $questionBank = $this->questionBank();
        $followUpQuestionBank = $this->followUpQuestionBank();
        $formations = Formation::query()
            ->with('modules')
            ->whereIn('slug', array_keys($questionBank))
            ->get()
            ->keyBy('slug');

        foreach ($questionBank as $formationSlug => $moduleQuestions) {
            $formation = $formations->get($formationSlug);

            if (! $formation) {
                $this->command?->warn("Formation introuvable, évaluations ignorées : {$formationSlug}.");

                continue;
            }

            $moduleQuestionPools = [];

            foreach ($moduleQuestions as $moduleSlug => $questionData) {
                $module = $formation->modules->first(
                    fn (FormationModule $candidate): bool => $candidate->slug === $formationSlug.'-'.$moduleSlug,
                );

                if (! $module) {
                    $this->command?->warn("Module introuvable, évaluation ignorée : {$formationSlug}-{$moduleSlug}.");

                    continue;
                }

                $followUpQuestions = $followUpQuestionBank[$formationSlug][$moduleSlug] ?? [];
                $assessmentQuestions = $this->completeModuleQuestionSet(
                    $module,
                    $questionData === [] ? [] : [$questionData],
                    $followUpQuestions,
                );

                $assessment = Assessment::query()->updateOrCreate(
                    [
                        'formation_id' => $formation->getKey(),
                        'formation_module_id' => $module->getKey(),
                        'title' => 'Évaluation : '.$module->title,
                    ],
                    [
                        'description' => 'Exercice évalué de 10 questions. Une remise de projet pratique complète les acquis de ce module.',
                        'type' => 'quiz',
                        'duration_minutes' => 20,
                        'passing_score' => 70,
                        'is_active' => true,
                    ],
                );

                $this->syncQuestions($assessment, $assessmentQuestions);
                $moduleQuestionPools[] = $assessmentQuestions;
            }

            if ($moduleQuestionPools === []) {
                continue;
            }

            $finalQuestions = $this->interleaveQuestions($moduleQuestionPools, 20);

            $finalAssessment = Assessment::query()->updateOrCreate(
                [
                    'formation_id' => $formation->getKey(),
                    'formation_module_id' => null,
                    'title' => 'Examen final : '.$formation->title,
                ],
                [
                    'description' => 'Examen final de 20 questions couvrant les compétences du parcours. La remise du projet final reste également requise pour le certificat.',
                    'type' => 'exam',
                    'duration_minutes' => 45,
                    'passing_score' => 70,
                    'is_active' => true,
                ],
            );

            $this->syncQuestions($finalAssessment, $finalQuestions);
        }

        $this->command?->info('Les évaluations de module (10 questions) et examens finaux (20 questions) sont prêts.');
    }

    /**
     * @param  list<array{question: string, correct: string, distractors: list<string>, allows_justification?: bool, requires_justification?: bool}>  $targetedQuestions
     * @param  list<array{question: string, correct: string, distractors: list<string>, allows_justification?: bool, requires_justification?: bool}>  $followUpQuestions
     * @return list<array{question: string, correct: string, distractors: list<string>, allows_justification?: bool, requires_justification?: bool}>
     */
    private function completeModuleQuestionSet(FormationModule $module, array $targetedQuestions, array $followUpQuestions): array
    {
        $questions = [...$targetedQuestions, ...$followUpQuestions];
        $objectives = array_values(array_filter($module->objectives ?? [], 'is_string'));
        $projectTitle = $module->projects->first()?->title ?? 'le livrable du module';
        $fallbackChoices = [
            'Se limiter à vérifier que le document ou l’écran existe, sans le comparer aux objectifs.',
            'Remplacer les critères attendus par une impression personnelle non vérifiable.',
            'Ignorer les cas limites et ne pas conserver de trace des vérifications.',
        ];
        $objectivePrompts = [
            'Quel résultat d’apprentissage est prioritaire dans le module « '.$module->title.' » ?',
            'Quelle compétence le deuxième objectif du module « '.$module->title.' » demande-t-il de démontrer ?',
            'Quel objectif décrit la dernière compétence travaillée dans le module « '.$module->title.' » ?',
        ];

        foreach (array_slice($objectives, 0, 3) as $index => $objective) {
            $otherObjectives = array_values(array_filter($objectives, fn (string $candidate): bool => $candidate !== $objective));
            $distractors = array_slice([...$otherObjectives, ...$fallbackChoices], 0, 3);

            $questions[] = [
                'question' => $objectivePrompts[$index],
                'correct' => $objective,
                'distractors' => $distractors,
            ];
        }

        $questions = [
            ...$questions,
            [
                'question' => 'Quel livrable pratique est demandé pour le module « '.$module->title.' » ?',
                'correct' => $projectTitle,
                'distractors' => ['Une capture d’écran sans le fichier ou le travail source.', 'Un résumé général sans réponse aux consignes.', 'Un document sans lien avec les objectifs du module.'],
            ],
            [
                'question' => 'Comment vérifier que « '.$projectTitle.' » répond réellement au besoin ?',
                'correct' => 'Le comparer aux objectifs et critères attendus, puis vérifier des cas représentatifs et des cas limites.',
                'distractors' => ['Vérifier uniquement que le fichier peut être ouvert.', 'Se fier au nombre de pages ou de lignes produit.', 'Remettre le travail sans le relire ni le tester.'],
            ],
            [
                'question' => 'Une consigne du module « '.$module->title.' » manque de précision. Quel est le meilleur réflexe ?',
                'correct' => 'Formuler une hypothèse, la faire valider si nécessaire et la signaler dans la remise.',
                'distractors' => ['Choisir une interprétation sans la noter.', 'Ignorer la consigne et ne rien remettre.', 'Masquer le doute en supprimant les éléments concernés.'],
            ],
            [
                'question' => 'Que doit contenir une remise de projet facile à corriger ?',
                'correct' => 'Le livrable demandé, une explication courte des choix et les vérifications réalisées.',
                'distractors' => ['Uniquement le résultat final sans contexte ni preuve.', 'Une liste d’outils sans livrable.', 'Des fichiers non nommés sans consigne de lecture.'],
            ],
            [
                'question' => 'Un cas de vérification échoue pendant l’exercice. Quelle démarche est la plus utile ?',
                'correct' => 'Reproduire le cas, identifier la règle concernée, corriger puis rejouer les vérifications.',
                'distractors' => ['Supprimer le cas qui échoue sans expliquer pourquoi.', 'Masquer l’erreur en déclarant l’exercice terminé.', 'Modifier le résultat attendu pour qu’il corresponde à la sortie.'],
            ],
            [
                'question' => 'Quel élément permet au formateur de relier le projet aux acquis du module ?',
                'correct' => 'Une remise qui relie explicitement ses choix aux objectifs et critères d’acceptation.',
                'distractors' => ['Un fichier final sans explication ni critère.', 'Une description de l’outil utilisé uniquement.', 'Une affirmation de réussite sans exemple vérifiable.'],
            ],
            [
                'question' => 'Avant de soumettre le projet « '.$projectTitle.' », que faut-il faire ?',
                'correct' => 'Relire les consignes, vérifier chaque critère et joindre les éléments nécessaires à la reproduction.',
                'distractors' => ['Envoyer le premier brouillon sans vérifier les fichiers.', 'Retirer les sources pour ne conserver que le titre.', 'Attendre une validation sans déposer de travail.'],
            ],
        ];

        $uniqueQuestions = [];

        foreach ($questions as $question) {
            $uniqueQuestions[$question['question']] = $question;
        }

        return array_slice(array_values($uniqueQuestions), 0, 10);
    }

    /**
     * @param  list<list<array{question: string, correct: string, distractors: list<string>, allows_justification?: bool, requires_justification?: bool}>>  $questionPools
     * @return list<array{question: string, correct: string, distractors: list<string>, allows_justification?: bool, requires_justification?: bool}>
     */
    private function interleaveQuestions(array $questionPools, int $limit): array
    {
        $questions = [];
        $depth = 0;

        while (count($questions) < $limit) {
            $addedAtDepth = false;

            foreach ($questionPools as $pool) {
                if (isset($pool[$depth])) {
                    $questions[] = $pool[$depth];
                    $addedAtDepth = true;

                    if (count($questions) === $limit) {
                        break;
                    }
                }
            }

            if (! $addedAtDepth) {
                break;
            }

            $depth++;
        }

        return $questions;
    }

    /**
     * @param  list<array{question: string, correct: string, distractors: list<string>, allows_justification?: bool, requires_justification?: bool}>  $questions
     */
    private function syncQuestions(Assessment $assessment, array $questions): void
    {
        foreach ($questions as $index => $questionData) {
            $question = AssessmentQuestion::query()->updateOrCreate(
                [
                    'assessment_id' => $assessment->getKey(),
                    'sort_order' => $index + 1,
                ],
                [
                    'question_text' => $questionData['question'],
                    'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
                    'allows_justification' => (bool) ($questionData['allows_justification'] ?? false),
                    'requires_justification' => (bool) ($questionData['requires_justification'] ?? false),
                    'points' => 1,
                ],
            );

            $optionTexts = [$questionData['correct'], ...$questionData['distractors']];
            $correctPosition = abs(crc32((string) $question->getKey())) % count($optionTexts);
            $orderedOptionTexts = [
                ...array_slice($optionTexts, $correctPosition),
                ...array_slice($optionTexts, 0, $correctPosition),
            ];

            foreach ($orderedOptionTexts as $optionIndex => $optionText) {
                $question->options()->updateOrCreate(
                    ['option_text' => $optionText],
                    [
                        'is_correct' => $optionText === $questionData['correct'],
                        'sort_order' => $optionIndex + 1,
                    ],
                );
            }
        }
    }

    /**
     * @return array<string, array<string, list<array{question: string, correct: string, distractors: list<string>, allows_justification?: bool, requires_justification?: bool}>>>
     */
    private function followUpQuestionBank(): array
    {
        return [
            'laravel-applications-metier' => [
                'cadrage-domaine' => [[
                    'question' => 'Quel support facilite la validation du périmètre métier avec les parties prenantes ?',
                    'correct' => 'Un scénario concret avec acteurs, règles et critères d’acceptation vérifiables.',
                    'distractors' => ['Une liste de tables choisies avant les ateliers.', 'Une maquette sans parcours ni règle métier.', 'Un planning qui ne décrit pas le résultat attendu.'],
                ]],
                'modele-domaine' => [[
                    'question' => 'Où placer une règle qui doit rester vraie quelle que soit l’interface utilisée ?',
                    'correct' => 'Dans la logique métier côté serveur, soutenue par les contraintes de données nécessaires.',
                    'distractors' => ['Uniquement dans les règles JavaScript du formulaire.', 'Dans le composant visuel qui affiche la donnée.', 'Dans un commentaire de migration sans contrôle exécuté.'],
                ]],
                'interfaces-livewire' => [[
                    'question' => 'Comment éviter qu’une action Livewire enregistre une valeur périmée ou invalide ?',
                    'correct' => 'Valider l’état côté serveur dans l’action avant toute écriture.',
                    'distractors' => ['Se fier à la valeur affichée dans le navigateur.', 'Désactiver le bouton sans contrôler la requête.', 'Valider seulement lors du premier affichage de la page.'],
                    'allows_justification' => true,
                    'requires_justification' => true,
                ]],
                'droits-tests' => [[
                    'question' => 'Quel scénario vérifie une autorisation par propriétaire ?',
                    'correct' => 'Un autre utilisateur tente de consulter et modifier la ressource et reçoit un refus.',
                    'distractors' => ['Le propriétaire ouvre uniquement la liste de ses ressources.', 'Un administrateur confirme que le bouton est visible.', 'La page renvoie un succès sans vérifier l’identité du propriétaire.'],
                ]],
                'livraison-application' => [[
                    'question' => 'Que faut-il vérifier avant de déployer une évolution de schéma en production ?',
                    'correct' => 'La compatibilité avec le code actif, la sauvegarde et la procédure de retour arrière.',
                    'distractors' => ['Que la migration fonctionne seulement sur une base vide.', 'Que les secrets sont copiés dans le dépôt avec le code.', 'Que les caches restent inchangés après le déploiement.'],
                ]],
            ],
            'filament-backoffice-metier' => [
                'ressources-metier' => [[
                    'question' => 'Qu’est-ce qui rend une ressource Filament fiable pour une équipe métier ?',
                    'correct' => 'Des champs validés, des relations cohérentes et des actions adaptées aux rôles.',
                    'distractors' => ['Un formulaire qui accepte toute valeur pour accélérer la saisie.', 'Un accès identique à toutes les opérations pour chaque utilisateur.', 'Une table sans filtres ni indication de statut.'],
                ]],
                'workflows-acces' => [[
                    'question' => 'Comment garantir qu’une transition de statut n’est pas déclenchée hors de son contexte ?',
                    'correct' => 'Vérifier les permissions et l’état courant dans l’action serveur qui exécute la transition.',
                    'distractors' => ['Masquer uniquement le bouton dans le navigateur.', 'Changer la couleur du badge après le clic.', 'Faire confiance à la valeur de statut envoyée par le client.'],
                    'allows_justification' => true,
                    'requires_justification' => true,
                ]],
                'medias-contenu' => [[
                    'question' => 'Quel ensemble de contrôles sécurise un fichier téléversé ?',
                    'correct' => 'Vérifier le type réel et la taille côté serveur, puis choisir un stockage et un accès adaptés.',
                    'distractors' => ['Accepter le fichier selon son extension seulement.', 'Le rendre exécutable depuis le répertoire public.', 'Conserver le nom et le chemin fournis par le navigateur.'],
                ]],
                'indicateurs-equipe' => [[
                    'question' => 'Comment rendre un indicateur de tableau de bord interprétable ?',
                    'correct' => 'Préciser sa période, sa population et la règle de calcul.',
                    'distractors' => ['Afficher une valeur sans expliquer son périmètre.', 'Additionner des données de périodes différentes.', 'Masquer les dossiers incomplets du calcul sans le signaler.'],
                ]],
                'backoffice-production' => [[
                    'question' => 'Quelle vérification réduit le risque lors de la mise en production du back-office ?',
                    'correct' => 'Contrôler les permissions, les tâches en file, les journaux et la configuration de l’environnement.',
                    'distractors' => ['Désactiver les contrôles d’accès pour simplifier le support.', 'Utiliser les mêmes secrets sur tous les environnements.', 'Publier sans vérifier les erreurs de file ou de stockage.'],
                ]],
            ],
            'api-rest-laravel-securisee' => [
                'contrats-versioning' => [[
                    'question' => 'Quel rôle joue une ressource API dans la stabilité d’un contrat HTTP ?',
                    'correct' => 'Elle contrôle explicitement les champs et la structure exposés au client.',
                    'distractors' => ['Elle renvoie automatiquement toutes les colonnes du modèle.', 'Elle remplace les vérifications d’accès aux données.', 'Elle rend les réponses identiques pour les succès et les erreurs.'],
                ]],
                'authentification-policies' => [[
                    'question' => 'Un client est authentifié mais ne peut pas modifier la ressource demandée. Quelle réponse convient ?',
                    'correct' => 'Refuser l’action avec une autorisation serveur sur cette ressource précise.',
                    'distractors' => ['Autoriser la modification parce que le token est valide.', 'Retourner un succès sans effectuer le contrôle.', 'Masquer l’erreur dans le client sans vérifier la requête.'],
                    'allows_justification' => true,
                    'requires_justification' => true,
                ]],
                'validation-pagination' => [[
                    'question' => 'Comment éviter qu’une pagination API demande un volume excessif ou un tri arbitraire ?',
                    'correct' => 'Valider et plafonner la taille de page et limiter les colonnes de tri autorisées.',
                    'distractors' => ['Accepter toute valeur entière fournie par le client.', 'Désactiver la pagination pour les grandes collections.', 'Construire directement le SQL depuis les paramètres reçus.'],
                ]],
                'limitation-evenements' => [[
                    'question' => 'Quel mécanisme rend le traitement d’un webhook rejouable sans créer de doublon ?',
                    'correct' => 'Vérifier sa signature et enregistrer une clé d’événement unique dans un traitement idempotent.',
                    'distractors' => ['Traiter chaque requête reçue comme un événement nouveau.', 'Se fier uniquement à l’adresse IP de l’expéditeur.', 'Relancer le traitement sans vérifier son état précédent.'],
                ]],
                'tests-api-documentation' => [[
                    'question' => 'Que doit couvrir un test de fonctionnalité pour une route API protégée ?',
                    'correct' => 'Les réponses autorisées, les validations et les refus selon l’identité et les permissions.',
                    'distractors' => ['Uniquement le statut HTTP pour un administrateur.', 'Seulement le rendu de la documentation.', 'Un appel réel au fournisseur externe à chaque exécution.'],
                ]],
            ],
            'mysql-modelisation-performance' => [
                'modele-relationnel' => [[
                    'question' => 'Quel choix évite de stocker plusieurs lignes de commande dans un champ non structuré ?',
                    'correct' => 'Créer une table de lignes reliée à la commande par une clé étrangère.',
                    'distractors' => ['Concaténer les lignes dans une colonne texte.', 'Dupliquer les colonnes de ligne dans la table commande.', 'Retirer les contraintes pour accepter toute référence.'],
                ]],
                'integrite-migrations' => [[
                    'question' => 'Comment faire évoluer un champ utilisé par une application encore active ?',
                    'correct' => 'Procéder par étapes compatibles : ajout, migration des données, bascule du code puis retrait.',
                    'distractors' => ['Renommer et supprimer le champ dans une migration unique.', 'Modifier seulement le modèle sans migration.', 'Remplacer les valeurs en production sans sauvegarde.'],
                ]],
                'index-plans-execution' => [[
                    'question' => 'Comment choisir l’ordre des colonnes d’un index composite ?',
                    'correct' => 'À partir des filtres et tris réels de la requête, puis vérifier avec son plan d’exécution.',
                    'distractors' => ['En triant les noms de colonnes par ordre alphabétique.', 'En indexant toutes les colonnes de la table.', 'En choisissant l’ordre selon la taille du formulaire.'],
                ]],
                'transactions-concurrence' => [[
                    'question' => 'Comment empêcher deux transactions de réserver simultanément la même dernière unité ?',
                    'correct' => 'Protéger la vérification et la mise à jour dans une transaction avec verrouillage ou opération atomique.',
                    'distractors' => ['Lire la quantité hors transaction puis enregistrer sans condition.', 'Mettre la valeur en cache sans expiration.', 'Faire confiance au nombre affiché dans le navigateur.'],
                ]],
                'audit-qualite-donnees' => [[
                    'question' => 'Quelle preuve montre qu’une sauvegarde de données peut réellement servir ?',
                    'correct' => 'Une restauration de contrôle suivie d’une vérification de l’intégrité des données.',
                    'distractors' => ['La seule présence d’un fichier de sauvegarde.', 'Un message de succès sans journal de restauration.', 'La copie de sauvegarde sur le serveur source uniquement.'],
                ]],
            ],
            'interfaces-accessibles-tailwind' => [
                'tokens-interface' => [[
                    'question' => 'Comment un token visuel aide-t-il à faire évoluer plusieurs interfaces ?',
                    'correct' => 'Il donne un nom sémantique à une valeur partagée et permet de la modifier de façon cohérente.',
                    'distractors' => ['Il remplace les labels et les noms accessibles.', 'Il impose les mêmes dimensions à tous les composants.', 'Il supprime le besoin de vérifier le contraste.'],
                ]],
                'grilles-responsive' => [[
                    'question' => 'Quelle démarche donne une grille lisible sur mobile et sur grand écran ?',
                    'correct' => 'Commencer par une disposition étroite puis ajouter les colonnes nécessaires aux points de rupture.',
                    'distractors' => ['Imposer une largeur fixe identique sur tous les écrans.', 'Réduire le texte jusqu’à faire tenir toutes les colonnes.', 'Masquer les actions principales sur mobile.'],
                ]],
                'composants-accessibles' => [[
                    'question' => 'Quel contrôle aide une personne naviguant au clavier à utiliser un composant ?',
                    'correct' => 'Un ordre de focus logique, un indicateur visible et des libellés compréhensibles.',
                    'distractors' => ['Supprimer le contour de focus pour alléger le design.', 'Rendre les actions accessibles uniquement au survol.', 'Remplacer les labels par des placeholders temporaires.'],
                ]],
                'etats-interactifs' => [[
                    'question' => 'Quels états une action asynchrone doit-elle rendre visibles ?',
                    'correct' => 'L’attente, le résultat, l’absence de résultat et l’erreur éventuelle.',
                    'distractors' => ['Un changement de couleur sans texte ni statut.', 'Une animation permanente pendant toute la visite.', 'Un succès affiché avant la réponse du serveur.'],
                ]],
                'revue-interface' => [[
                    'question' => 'Comment valider qu’une page est utilisable sans souris ?',
                    'correct' => 'Parcourir les actions au clavier et vérifier focus, ordre, noms et retours d’état.',
                    'distractors' => ['Vérifier uniquement le rendu sur grand écran.', 'Désactiver les interactions pour éviter les erreurs.', 'Contrôler seulement la palette de couleurs.'],
                ]],
            ],
            'tests-pest-ci-cd-laravel' => [
                'strategie-tests' => [[
                    'question' => 'Comment prioriser les tests d’un nouveau parcours métier ?',
                    'correct' => 'Commencer par les règles critiques, les permissions et les scénarios dont l’échec aurait le plus d’impact.',
                    'distractors' => ['Tester seulement les classes qui ont le plus de lignes.', 'Éviter les cas refusés pour réduire la durée.', 'Choisir les scénarios selon la facilité à écrire les assertions.'],
                ]],
                'tests-feature-livewire' => [[
                    'question' => 'Quelle vérification apporte un test Livewire de bout en bout côté composant ?',
                    'correct' => 'Appeler une action avec des données définies puis contrôler état, validation et effets attendus.',
                    'distractors' => ['Vérifier uniquement qu’une classe PHP existe.', 'Désactiver les règles de validation pendant le test.', 'Envoyer un mail réel pour chaque scénario.'],
                ]],
                'regressions-securite' => [[
                    'question' => 'Quel scénario détecte une faille d’accès horizontal ?',
                    'correct' => 'Un utilisateur tente d’ouvrir ou modifier l’objet appartenant à un autre compte et doit être refusé.',
                    'distractors' => ['Un administrateur consulte tous les objets.', 'Le propriétaire ouvre sa propre ressource.', 'Le bouton de modification est masqué en CSS.'],
                ]],
                'pipeline-qualite' => [[
                    'question' => 'Que doit faire la CI lorsqu’une vérification obligatoire échoue ?',
                    'correct' => 'Signaler l’échec et bloquer la livraison selon les règles définies.',
                    'distractors' => ['Ignorer le code de sortie et publier tout de même.', 'Relancer jusqu’à obtenir un succès sans signaler les erreurs.', 'Désactiver automatiquement le contrôle concerné.'],
                ]],
                'livraison-retour-arriere' => [[
                    'question' => 'Qu’est-ce qui rend un déploiement plus facile à annuler ?',
                    'correct' => 'Des changements compatibles, un artefact versionné et une procédure de retour testée.',
                    'distractors' => ['Une migration destructive exécutée sans sauvegarde.', 'Des secrets écrits directement dans le dépôt.', 'Une procédure connue uniquement après un incident.'],
                ]],
            ],
        ];
    }

    /**
     * @return array<string, array<string, array{question: string, correct: string, distractors: list<string>}>>
     */
    private function questionBank(): array
    {
        $questionBank = [
            'laravel-applications-metier' => [
                'cadrage-domaine' => [
                    'question' => 'Qu’est-ce qui rend un critère d’acceptation exploitable par l’équipe ?',
                    'correct' => 'Il décrit un résultat observable et vérifiable pour un scénario métier.',
                    'distractors' => ['Il impose un nom de table avant validation du besoin.', 'Il décrit uniquement les couleurs de l’interface.', 'Il remplace les rôles et les règles d’accès.'],
                ],
                'modele-domaine' => [
                    'question' => 'Comment préserver une règle métier lors de mises à jour concurrentes ?',
                    'correct' => 'Appliquer les invariants dans l’action métier et protéger l’intégrité avec une transaction ou une contrainte adaptée.',
                    'distractors' => ['Faire confiance aux champs désactivés dans le navigateur.', 'Vérifier la règle uniquement dans le texte d’aide du formulaire.', 'Relancer la requête sans vérifier l’état enregistré.'],
                ],
                'interfaces-livewire' => [
                    'question' => 'Où une donnée Livewire doit-elle être validée avant une écriture en base ?',
                    'correct' => 'Côté serveur, dans l’action ou une règle de validation adaptée.',
                    'distractors' => ['Uniquement dans l’attribut HTML maxlength.', 'Uniquement dans un contrôle JavaScript du navigateur.', 'Après l’écriture, dans le rendu Blade.'],
                ],
                'droits-tests' => [
                    'question' => 'Un utilisateur modifie l’identifiant d’une demande dans une requête. Quel contrôle empêche l’accès croisé ?',
                    'correct' => 'Une policy ou une vérification d’autorisation serveur sur le propriétaire et le rôle.',
                    'distractors' => ['Masquer le lien dans le menu.', 'Remplacer l’identifiant UUID par un entier.', 'Désactiver le bouton uniquement en CSS.'],
                ],
                'livraison-application' => [
                    'question' => 'Quel choix protège les secrets d’une application en production ?',
                    'correct' => 'Les garder hors du dépôt et les injecter via la configuration sécurisée de l’environnement.',
                    'distractors' => ['Les placer dans un fichier public pour simplifier le déploiement.', 'Les écrire dans le README de l’application.', 'Les coder en dur dans le job de déploiement.'],
                ],
            ],
            'filament-backoffice-metier' => [
                'ressources-metier' => [
                    'question' => 'Quelle structure rend une ressource métier facile à administrer ?',
                    'correct' => 'Un formulaire cohérent avec le modèle et une table qui expose recherche, tri et relations utiles.',
                    'distractors' => ['Un formulaire qui modifie directement les tables SQL depuis le navigateur.', 'Une seule colonne JSON sans validation.', 'Un tableau sans libellés ni filtres pour toutes les données.'],
                ],
                'workflows-acces' => [
                    'question' => 'Où faut-il appliquer l’autorisation d’une transition de statut ?',
                    'correct' => 'Dans la logique serveur qui exécute la transition, avec les contrôles adaptés dans l’interface.',
                    'distractors' => ['Uniquement en masquant le bouton Filament.', 'Dans le libellé affiché à côté du statut.', 'Dans une couleur de badge.'],
                ],
                'medias-contenu' => [
                    'question' => 'Quel contrôle réduit le risque d’un upload malveillant ?',
                    'correct' => 'Valider taille et type MIME côté serveur, puis stocker le fichier sur un disque adapté.',
                    'distractors' => ['Se fier uniquement à l’extension saisie par le navigateur.', 'Accepter tous les fichiers et renommer leur extension.', 'Rendre chaque upload exécutable depuis le dossier public.'],
                ],
                'indicateurs-equipe' => [
                    'question' => 'Que doit préciser un indicateur de délai moyen ?',
                    'correct' => 'La période analysée et les éléments inclus dans son dénominateur.',
                    'distractors' => ['Uniquement la couleur du graphique.', 'Le nombre total de lignes de la base sans filtre.', 'Une valeur fixe identique pour chaque période.'],
                ],
                'backoffice-production' => [
                    'question' => 'Quel contrôle est essentiel avant de livrer un back-office ?',
                    'correct' => 'Vérifier les permissions des actions sensibles et les opérations de déploiement.',
                    'distractors' => ['Désactiver les journaux pour gagner de la place.', 'Donner le rôle super administrateur à toute l’équipe.', 'Remplacer les validations serveur par des confirmations visuelles.'],
                ],
            ],
            'api-rest-laravel-securisee' => [
                'contrats-versioning' => [
                    'question' => 'Pourquoi documenter les contrats HTTP d’une API ?',
                    'correct' => 'Pour préciser ressources, formats, statuts et erreurs attendus par les clients.',
                    'distractors' => ['Pour éviter d’avoir à valider les requêtes.', 'Pour rendre les réponses identiques quelle que soit l’erreur.', 'Pour exposer les variables secrètes du serveur.'],
                ],
                'authentification-policies' => [
                    'question' => 'Un client authentifié demande une réservation qui appartient à un autre compte. Quel contrôle doit s’appliquer ?',
                    'correct' => 'Une policy qui vérifie les droits sur cette réservation précise.',
                    'distractors' => ['La seule vérification que le token existe.', 'Un contrôle du nom du compte dans l’interface.', 'Un code HTTP 200 avec une réponse vide.'],
                ],
                'validation-pagination' => [
                    'question' => 'Quel rôle joue une API Resource dans Laravel ?',
                    'correct' => 'Définir explicitement la représentation des données renvoyées par l’API.',
                    'distractors' => ['Contourner les policies et charger toutes les colonnes.', 'Remplacer la validation de la requête.', 'Créer automatiquement une migration à chaque réponse.'],
                ],
                'limitation-evenements' => [
                    'question' => 'Comment éviter de traiter deux fois le même webhook de paiement ?',
                    'correct' => 'Vérifier sa signature et rendre le traitement idempotent avec une référence unique.',
                    'distractors' => ['Accepter toutes les requêtes POST sans identifiant.', 'Se fier à l’adresse IP sans vérifier le contenu.', 'Relancer le traitement dès qu’une réponse est lente.'],
                ],
                'tests-api-documentation' => [
                    'question' => 'Que doit couvrir un test de fonctionnalité d’API protégée ?',
                    'correct' => 'Les réponses de succès, les validations et les accès autorisés ou refusés.',
                    'distractors' => ['Uniquement le code source du contrôleur.', 'Seulement les requêtes émises depuis une session administrateur.', 'La disponibilité d’un service externe réel à chaque exécution.'],
                ],
            ],
            'mysql-modelisation-performance' => [
                'modele-relationnel' => [
                    'question' => 'Pourquoi séparer les lignes d’une commande dans une table dédiée ?',
                    'correct' => 'Pour représenter la relation plusieurs-à-un et éviter de répéter des groupes de colonnes.',
                    'distractors' => ['Pour stocker toutes les lignes dans un champ texte non structuré.', 'Pour supprimer les clés étrangères.', 'Pour empêcher toute requête de jointure.'],
                ],
                'integrite-migrations' => [
                    'question' => 'Quel mécanisme protège l’intégrité d’une référence même si une écriture contourne l’interface ?',
                    'correct' => 'Une contrainte de clé étrangère dans la base de données.',
                    'distractors' => ['Un commentaire dans la migration.', 'Un tri appliqué dans Filament.', 'Une règle CSS sur le formulaire.'],
                ],
                'index-plans-execution' => [
                    'question' => 'Quel outil aide à vérifier si un index améliore une requête MySQL ?',
                    'correct' => 'Comparer le plan d’exécution avec EXPLAIN sur la requête ciblée.',
                    'distractors' => ['Ajouter plusieurs index sans mesurer.', 'Augmenter la taille de la page Blade.', 'Désactiver les contraintes de la table.'],
                ],
                'transactions-concurrence' => [
                    'question' => 'Comment éviter que deux commandes consomment simultanément la dernière unité en stock ?',
                    'correct' => 'Protéger la lecture et la mise à jour dans une transaction avec verrouillage ou mise à jour atomique.',
                    'distractors' => ['Lire le stock dans le navigateur puis faire deux écritures libres.', 'Mettre le stock en cache sans expiration.', 'Ignorer les réponses de mise à jour concurrentes.'],
                ],
                'audit-qualite-donnees' => [
                    'question' => 'Comment vérifier qu’une stratégie de sauvegarde est réellement exploitable ?',
                    'correct' => 'Effectuer une restauration de contrôle et vérifier les données récupérées.',
                    'distractors' => ['Vérifier uniquement que le fichier de sauvegarde existe.', 'Supprimer les journaux après chaque sauvegarde.', 'Stocker la seule copie sur le serveur de production.'],
                ],
            ],
            'interfaces-accessibles-tailwind' => [
                'tokens-interface' => [
                    'question' => 'À quoi sert un système de tokens visuels ?',
                    'correct' => 'À réutiliser de façon cohérente les couleurs, espacements et styles de l’interface.',
                    'distractors' => ['À remplacer les libellés accessibles.', 'À figer toutes les pages à une seule largeur.', 'À supprimer les états de focus.'],
                ],
                'grilles-responsive' => [
                    'question' => 'Quelle approche aide une grille à rester lisible sur mobile ?',
                    'correct' => 'Partir d’une colonne étroite puis ajouter des colonnes aux points de rupture nécessaires.',
                    'distractors' => ['Imposer une largeur minimale supérieure à l’écran.', 'Masquer tous les contenus longs.', 'Utiliser une seule grille fixe pour chaque appareil.'],
                ],
                'composants-accessibles' => [
                    'question' => 'Comment rendre une erreur de formulaire compréhensible aux technologies d’assistance ?',
                    'correct' => 'Associer le message au champ et garder un libellé explicite ainsi qu’un focus visible.',
                    'distractors' => ['Afficher l’erreur uniquement en rouge sans texte.', 'Supprimer le label après la saisie.', 'Déplacer le focus vers le haut de page sans annonce.'],
                ],
                'etats-interactifs' => [
                    'question' => 'Quels états doivent être prévus pour une recherche ?',
                    'correct' => 'Chargement, résultats, absence de résultat et erreur, avec un retour compréhensible.',
                    'distractors' => ['Uniquement un écran vide avant le premier clic.', 'Une animation permanente sans indication de statut.', 'Un message de succès pour toutes les réponses.'],
                ],
                'revue-interface' => [
                    'question' => 'Quel contrôle fait partie d’une revue d’accessibilité ?',
                    'correct' => 'Parcourir les actions au clavier et vérifier focus, libellés et contrastes.',
                    'distractors' => ['Vérifier uniquement l’affichage sur un grand écran.', 'Supprimer les alternatives textuelles des images.', 'Remplacer tous les boutons par des liens sans nom.'],
                ],
            ],
            'tests-pest-ci-cd-laravel' => [
                'strategie-tests' => [
                    'question' => 'Comment choisir les premiers scénarios de test d’un projet ?',
                    'correct' => 'Prioriser les règles métier et parcours dont l’échec aurait le plus d’impact.',
                    'distractors' => ['Écrire des tests uniquement pour les classes les plus longues.', 'Tester seulement les pages sans authentification.', 'Maximiser le nombre de tests sans critère de risque.'],
                ],
                'tests-feature-livewire' => [
                    'question' => 'Pourquoi utiliser des factories dans un test de fonctionnalité ?',
                    'correct' => 'Pour créer des données de test cohérentes et isoler le scénario vérifié.',
                    'distractors' => ['Pour envoyer des mails réels depuis chaque test.', 'Pour contourner les validations métier.', 'Pour réutiliser sans contrôle les données de production.'],
                ],
                'regressions-securite' => [
                    'question' => 'Quel test détecte une faille d’accès horizontal ?',
                    'correct' => 'Vérifier qu’un utilisateur ne peut ni lire ni modifier la ressource d’un autre.',
                    'distractors' => ['Vérifier que le bouton a une couleur différente.', 'Tester seulement l’accès du super administrateur.', 'Comparer la taille du HTML rendu.'],
                ],
                'pipeline-qualite' => [
                    'question' => 'Que doit faire une CI si les tests Pest échouent ?',
                    'correct' => 'Marquer la validation en échec et empêcher la livraison selon la règle du projet.',
                    'distractors' => ['Ignorer le code de sortie et publier quand même.', 'Désactiver les tests pour les changements urgents.', 'Modifier automatiquement les résultats attendus.'],
                ],
                'livraison-retour-arriere' => [
                    'question' => 'Comment réduire le risque d’une migration qui change un champ utilisé en production ?',
                    'correct' => 'Déployer progressivement une migration compatible, migrer les données, puis retirer l’ancien champ.',
                    'distractors' => ['Renommer et supprimer le champ dans une seule étape sans sauvegarde.', 'Effectuer la migration uniquement sur un poste local.', 'Ignorer les versions applicatives encore actives.'],
                ],
            ],
        ];

        return array_merge($questionBank, $this->additionalCourseQuestionMap());
    }

    /** @return array<string, array<string, array{question: string, correct: string, distractors: list<string>}>> */
    private function additionalCourseQuestionMap(): array
    {
        return [
            'livewire-applications-reactives' => [
                'composants-etat' => ['question' => 'Comment éviter qu’un composant Livewire conserve plusieurs copies incohérentes du même filtre ?', 'correct' => 'Garder un état source unique et dériver les résultats depuis cet état.', 'distractors' => ['Créer une propriété publique par résultat affiché.', 'Mettre la règle de filtrage uniquement dans le navigateur.', 'Recharger toute la page après chaque frappe.']],
                'actions-validation' => ['question' => 'Où valider et autoriser une action Livewire qui modifie un enregistrement ?', 'correct' => 'Dans l’action côté serveur, avant la mutation et dans le contexte de l’utilisateur courant.', 'distractors' => ['Uniquement dans le formulaire HTML.', 'Dans une règle CSS qui masque le bouton.', 'Après avoir enregistré la valeur reçue.']],
                'navigation-evenements' => ['question' => 'Que faut-il préserver lorsqu’un utilisateur passe à la page suivante d’une liste filtrée ?', 'correct' => 'Les critères de recherche et filtres qui définissent la liste courante.', 'distractors' => ['Les résultats en les copiant dans chaque composant.', 'Un état de filtre global partagé avec tous les comptes.', 'Une nouvelle requête sans limite ni ordre stable.']],
                'tests-securite-livewire' => ['question' => 'Quel test vérifie qu’une action Livewire refuse une mutation interdite ?', 'correct' => 'Agir avec un utilisateur non autorisé et vérifier le refus ainsi que l’absence de changement en base.', 'distractors' => ['Vérifier seulement que le bouton est masqué.', 'Tester uniquement le rendu pour un administrateur.', 'Désactiver l’autorisation pendant le scénario.']],
            ],
            'excel-analyse-automatisation' => [
                'tables-formules' => ['question' => 'Pourquoi convertir une plage de données en tableau structuré Excel ?', 'correct' => 'Les références nommées s’étendent avec les nouvelles lignes et rendent les formules plus lisibles.', 'distractors' => ['Pour empêcher le tri des données.', 'Pour fusionner automatiquement les cellules.', 'Pour convertir les formules en valeurs fixes.']],
                'fonctions-recherche' => ['question' => 'Que faut-il prévoir lorsqu’une fonction de recherche ne trouve pas la clé demandée ?', 'correct' => 'Afficher ou traiter explicitement le résultat absent sans masquer les autres erreurs.', 'distractors' => ['Remplacer toutes les erreurs par zéro sans contrôle.', 'Supprimer la ligne source automatiquement.', 'Retourner toujours la première ligne du tableau.']],
                'nettoyage-tableaux-croises' => ['question' => 'Que faire avant de créer un tableau croisé à partir d’un export ?', 'correct' => 'Uniformiser les types et catégories, contrôler les doublons et vérifier les valeurs manquantes.', 'distractors' => ['Fusionner les cellules de chaque catégorie.', 'Remplacer les dates par du texte libre.', 'Supprimer les en-têtes pour accélérer le calcul.']],
                'tableau-bord-excel' => ['question' => 'Quel graphique convient le mieux pour comparer les ventes de plusieurs mois ?', 'correct' => 'Une série temporelle avec périodes et unités clairement indiquées.', 'distractors' => ['Un graphique 3D sans axe ni unité.', 'Un graphique circulaire mélangeant plusieurs périodes.', 'Une image fixe sans lien avec les données.']],
            ],
            'word-documents-professionnels' => [
                'styles-structure-document' => ['question' => 'Quel est l’avantage principal des styles de titre dans Word ?', 'correct' => 'Ils donnent une hiérarchie cohérente et permettent de générer une table des matières.', 'distractors' => ['Ils remplacent toutes les marges du document.', 'Ils empêchent de modifier le contenu.', 'Ils convertissent automatiquement le texte en image.']],
                'sections-mise-en-page' => ['question' => 'Quel outil permet de modifier l’orientation d’une seule partie d’un document ?', 'correct' => 'Un saut de section avant et après la partie concernée.', 'distractors' => ['Un saut de ligne dans le paragraphe.', 'Une tabulation avant le titre.', 'Un changement de police sur la page.']],
                'references-formulaires' => ['question' => 'Comment rendre un formulaire Word plus fiable à remplir ?', 'correct' => 'Utiliser des contrôles identifiés, des libellés explicites et des choix contraints lorsque cela convient.', 'distractors' => ['Remplacer les champs par des espaces répétés.', 'Placer les consignes uniquement dans le nom du fichier.', 'Protéger le document sans laisser aucun champ modifiable.']],
                'publipostage-export' => ['question' => 'Quel contrôle est nécessaire avant de lancer un publipostage complet ?', 'correct' => 'Prévisualiser plusieurs destinataires et vérifier les champs et la qualité de la source.', 'distractors' => ['Envoyer immédiatement à toute la liste.', 'Supprimer les noms de colonnes de la source.', 'Exporter le modèle avant de relier les données.']],
            ],
            'analyse-donnees-pratique' => [
                'question-qualite-donnees' => ['question' => 'Pourquoi examiner les valeurs manquantes avant de calculer un indicateur ?', 'correct' => 'Elles peuvent modifier la population observée et doivent être décrites ou traitées selon une règle explicite.', 'distractors' => ['Elles peuvent toujours être remplacées par zéro.', 'Elles n’ont jamais d’effet sur un résultat.', 'Elles doivent être supprimées sans conserver de trace.']],
                'statistiques-indicateurs' => ['question' => 'Quand la médiane est-elle souvent plus représentative que la moyenne ?', 'correct' => 'Lorsque quelques valeurs extrêmes tirent fortement la distribution.', 'distractors' => ['Lorsque toutes les valeurs sont identiques.', 'Pour remplacer systématiquement un taux.', 'Lorsqu’il n’existe aucune observation.']],
                'visualisations-donnees' => ['question' => 'Quel choix aide à comparer une évolution au fil du temps ?', 'correct' => 'Un graphique dont l’axe temporel est ordonné et dont l’échelle est clairement indiquée.', 'distractors' => ['Un graphique 3D sans échelle.', 'Des couleurs sans légende ni unité.', 'Un axe tronqué qui grossit artificiellement les écarts.']],
                'rapport-recommandations' => ['question' => 'Comment distinguer un constat d’une recommandation dans un rapport ?', 'correct' => 'Présenter d’abord la mesure observée, puis l’interprétation et l’action proposée avec ses limites.', 'distractors' => ['Présenter une opinion comme une mesure calculée.', 'Supprimer la méthode pour raccourcir le rapport.', 'Déduire une cause certaine d’une simple corrélation.']],
            ],
            'developpement-web-fondations' => [
                'architecture-http' => ['question' => 'Que signifie généralement une réponse HTTP de la famille 4xx ?', 'correct' => 'La requête présente un problème côté client ou n’est pas autorisée.', 'distractors' => ['Le serveur confirme toujours une création réussie.', 'Le serveur a nécessairement subi une panne interne.', 'La connexion est chiffrée par HTTPS.']],
                'interfaces-html-css' => ['question' => 'Quel élément HTML doit contenir le contenu principal unique d’une page ?', 'correct' => 'L’élément sémantique main.', 'distractors' => ['Un élément div sans rôle utilisé comme titre.', 'Un élément footer autour de tous les liens.', 'Un élément style placé dans le corps.']],
                'interactions-donnees' => ['question' => 'Pourquoi une validation serveur reste-t-elle nécessaire avec une validation dans le navigateur ?', 'correct' => 'Les requêtes client peuvent être modifiées ou envoyées sans utiliser l’interface prévue.', 'distractors' => ['Le navigateur ne peut jamais afficher de message.', 'La validation serveur ne fonctionne que hors ligne.', 'Le HTML désactive les attaques par défaut.']],
                'qualite-publication-web' => ['question' => 'Quel ensemble de contrôles convient avant de publier un mini-site ?', 'correct' => 'Tester les liens, le rendu mobile, les formulaires, l’accessibilité et les métadonnées.', 'distractors' => ['Vérifier uniquement la page d’accueil sur un écran large.', 'Supprimer les textes alternatifs et les titres.', 'Publier sans contrôler les ressources chargées.']],
            ],
            'react-inertia-applications-modernes' => [
                'composants-props-etat' => ['question' => 'Pourquoi attribuer une clé stable à chaque élément d’une liste React ?', 'correct' => 'Pour permettre à React d’identifier correctement les éléments lors des mises à jour.', 'distractors' => ['Pour rendre les props invisibles.', 'Pour empêcher le composant de se mettre à jour.', 'Pour remplacer les validations côté serveur.']],
                'formulaires-react' => ['question' => 'Qu’est-ce qu’un champ contrôlé dans React ?', 'correct' => 'Un champ dont la valeur affichée est pilotée par l’état React et mise à jour par une action.', 'distractors' => ['Un champ sans label modifiable uniquement par le serveur.', 'Un champ dont la valeur est stockée en CSS.', 'Un champ qui ignore les changements utilisateur.']],
                'navigation-inertia' => ['question' => 'Quel est le rôle des props de page transmises par Inertia ?', 'correct' => 'Fournir à la page les données préparées côté serveur pour son rendu.', 'distractors' => ['Remplacer les contrôles d’autorisation Laravel.', 'Stocker les mots de passe dans le navigateur.', 'Créer automatiquement des tables de base de données.']],
                'autorisations-tests-react-inertia' => ['question' => 'Où doit se trouver la décision d’autoriser la modification d’un projet ?', 'correct' => 'Dans une policy ou une règle serveur appliquée à l’action, même si l’interface masque le bouton.', 'distractors' => ['Uniquement dans le composant React.', 'Dans une classe CSS attachée au bouton.', 'Dans la valeur d’un champ caché.']],
            ],
            'git-collaboration-versionnement' => [
                'historique-commits' => ['question' => 'Que faut-il vérifier avant de créer un commit ?', 'correct' => 'Le statut et le diff pour confirmer que seuls les changements voulus sont inclus.', 'distractors' => ['Que tous les fichiers du dossier sont ajoutés sans examen.', 'Que le message de commit contient uniquement la date.', 'Que le dépôt distant est supprimé.']],
                'branches-remotes' => ['question' => 'Quelle différence pratique existe entre fetch et pull ?', 'correct' => 'Fetch récupère les références distantes; pull récupère puis intègre les changements selon la configuration.', 'distractors' => ['Fetch supprime les commits locaux et pull les sauvegarde.', 'Les deux créent toujours une branche de publication.', 'Pull ne contacte jamais le dépôt distant.']],
                'conflits-fusion' => ['question' => 'Que faire après avoir résolu les marqueurs d’un conflit Git ?', 'correct' => 'Relire le contenu fusionné, exécuter les contrôles puis marquer le fichier comme résolu.', 'distractors' => ['Supprimer tout le fichier en conflit.', 'Valider sans vérifier le résultat.', 'Ignorer les marqueurs et changer de branche.']],
                'revue-version-release' => ['question' => 'À quoi sert un tag de version Git ?', 'correct' => 'À identifier un état précis du dépôt associé à une livraison ou une version.', 'distractors' => ['À remplacer l’historique des commits.', 'À attribuer des permissions d’administrateur.', 'À fusionner automatiquement toutes les branches.']],
            ],
            'deploiement-applications-web' => [
                'environnements-configuration' => ['question' => 'Où conserver les clés et mots de passe utilisés en production ?', 'correct' => 'Dans une configuration de secrets protégée et séparée du dépôt de code.', 'distractors' => ['Dans un fichier public versionné.', 'Dans un commentaire de migration.', 'Dans le code HTML rendu aux utilisateurs.']],
                'serveur-domaine-https' => ['question' => 'Quel enregistrement DNS associe généralement un nom de domaine à une adresse IPv4 ?', 'correct' => 'Un enregistrement A.', 'distractors' => ['Un enregistrement TXT uniquement.', 'Un enregistrement MX.', 'Un enregistrement CAA utilisé comme adresse de serveur.']],
                'pipeline-livraison' => ['question' => 'Comment réduire le risque d’une migration de base lors d’un déploiement progressif ?', 'correct' => 'Rendre le schéma compatible avec les versions actives, puis migrer et retirer l’ancien champ en étapes.', 'distractors' => ['Supprimer immédiatement les colonnes encore utilisées.', 'Lancer la migration uniquement sur le poste du développeur.', 'Ignorer l’état des données existantes.']],
                'surveillance-restauration' => ['question' => 'Comment vérifier qu’une sauvegarde peut réellement servir après un incident ?', 'correct' => 'Réaliser périodiquement une restauration de contrôle et vérifier les données obtenues.', 'distractors' => ['Vérifier uniquement que le fichier existe.', 'Conserver la sauvegarde sur le même volume sans copie.', 'Désactiver les journaux avant la sauvegarde.']],
            ],
            'html5-structure-accessibilite' => [
                'structure-semantique' => ['question' => 'Pourquoi utiliser des éléments HTML sémantiques pour les grandes zones d’une page ?', 'correct' => 'Ils rendent la structure et les repères de navigation compréhensibles aux navigateurs et technologies d’assistance.', 'distractors' => ['Ils appliquent automatiquement une charte graphique.', 'Ils remplacent les titres de page.', 'Ils rendent les liens impossibles à suivre.']],
                'formulaires-validation-html' => ['question' => 'Comment associer correctement un libellé à un champ HTML ?', 'correct' => 'Utiliser un label dont l’attribut for correspond à l’id unique du champ.', 'distractors' => ['Écrire le libellé uniquement dans le placeholder.', 'Placer le texte après le formulaire sans relation.', 'Donner au champ un nom de classe identique.']],
                'accessibilite-medias' => ['question' => 'Quelle alternative convient à une image purement décorative ?', 'correct' => 'Un texte alternatif vide pour qu’elle soit ignorée par les lecteurs d’écran.', 'distractors' => ['Répéter tout le paragraphe voisin.', 'Utiliser le nom de fichier généré par l’appareil.', 'Supprimer le texte alternatif de toutes les images informatives.']],
                'metadata-seo-validation' => ['question' => 'Quel contrôle aide à détecter des erreurs de structure HTML avant publication ?', 'correct' => 'Valider le balisage et corriger les erreurs de structure signalées.', 'distractors' => ['Renommer uniquement le fichier CSS.', 'Tester la page sans charger ses liens.', 'Supprimer le titre et les métadonnées.']],
            ],
            'css3-layout-design-responsive' => [
                'cascade-selecteurs-box-model' => ['question' => 'Pourquoi éviter des sélecteurs CSS inutilement spécifiques ?', 'correct' => 'Ils rendent les règles plus faciles à réutiliser et à remplacer sans multiplier les exceptions.', 'distractors' => ['Ils désactivent la cascade.', 'Ils empêchent l’application des media queries.', 'Ils rendent les propriétés héritées obligatoires.']],
                'flexbox-grid' => ['question' => 'Quand CSS Grid est-il particulièrement adapté ?', 'correct' => 'Pour organiser une mise en page en lignes et colonnes avec des relations en deux dimensions.', 'distractors' => ['Pour valider des données de formulaire.', 'Pour remplacer le balisage HTML.', 'Pour gérer les requêtes HTTP.']],
                'points-rupture-responsive' => ['question' => 'Comment choisir un point de rupture responsive ?', 'correct' => 'Le placer là où le contenu ou la mise en page cesse d’être lisible, plutôt que selon un appareil précis.', 'distractors' => ['Ajouter une règle pour chaque modèle de téléphone.', 'Fixer une largeur minimale supérieure à l’écran.', 'Masquer tout le contenu qui ne tient pas.']],
                'composants-etats-css' => ['question' => 'Quel état doit rester visible lors de la navigation clavier ?', 'correct' => 'Un indicateur de focus suffisamment contrasté sur l’élément actif.', 'distractors' => ['Un focus supprimé pour tous les contrôles.', 'Une animation continue non contrôlable.', 'Une couleur de texte identique au fond.']],
            ],
            'javascript-web-moderne' => [
                'syntaxe-fonctions-donnees' => ['question' => 'Pourquoi préférer une fonction de transformation sans mutation cachée ?', 'correct' => 'Son résultat est plus prévisible et ses entrées restent faciles à tester.', 'distractors' => ['Elle évite d’avoir à nommer les variables.', 'Elle stocke ses données dans le navigateur automatiquement.', 'Elle rend les erreurs de type impossibles.']],
                'dom-evenements-formulaires' => ['question' => 'Pourquoi utiliser textContent pour afficher une saisie utilisateur ?', 'correct' => 'Le texte est inséré comme contenu et n’est pas interprété comme du balisage HTML.', 'distractors' => ['Il exécute automatiquement les scripts contenus dans le texte.', 'Il valide les données sur le serveur.', 'Il remplace les attributs de formulaire.']],
                'asynchrone-api-erreurs' => ['question' => 'Que faut-il vérifier après un appel fetch avant de traiter son corps comme une réponse réussie ?', 'correct' => 'Le statut HTTP de la réponse, car fetch ne rejette pas automatiquement tous les statuts d’erreur.', 'distractors' => ['La couleur du bouton ayant lancé l’appel.', 'Le nombre de fichiers JavaScript chargés.', 'La présence d’une animation CSS.']],
                'modules-tests-javascript' => ['question' => 'Quel est l’intérêt principal de séparer le code en modules ?', 'correct' => 'Délimiter les responsabilités et importer explicitement les fonctions nécessaires.', 'distractors' => ['Partager toutes les variables globalement.', 'Éviter toute vérification du code.', 'Charger les dépendances depuis les champs de formulaire.']],
            ],
            'intelligence-artificielle-usage-fiable' => [
                'modeles-contexte-prompts' => ['question' => 'Pourquoi une réponse fluide d’un modèle génératif doit-elle être vérifiée ?', 'correct' => 'Le modèle peut produire une réponse plausible mais inexacte ou inventer des détails.', 'distractors' => ['La fluidité garantit toujours les faits.', 'Les modèles ne produisent que des citations exactes.', 'Une consigne détaillée supprime toute incertitude.']],
                'workflow-qualite-evaluation-ia' => ['question' => 'Comment comparer deux versions d’un assistant IA ?', 'correct' => 'Les évaluer sur les mêmes exemples de référence avec des critères explicites.', 'distractors' => ['Choisir la réponse qui paraît la plus longue.', 'Tester uniquement une question facile.', 'Modifier les critères après chaque résultat.']],
                'donnees-confidentialite-securite-ia' => ['question' => 'Quel contrôle appliquer avant d’envoyer un document à un service d’IA externe ?', 'correct' => 'Vérifier la classification des données, les conditions du service et retirer les informations sensibles non nécessaires.', 'distractors' => ['Envoyer le document entier par défaut.', 'Ajouter les secrets pour améliorer le contexte.', 'Désactiver la politique de conservation des données sans l’examiner.']],
                'validation-humaine-limites' => ['question' => 'Quelle responsabilité doit rester humaine dans un flux de travail assisté par IA ?', 'correct' => 'Valider les faits et les décisions importantes selon les critères du domaine.', 'distractors' => ['Accepter toute sortie si elle est bien rédigée.', 'Supprimer les traces de vérification.', 'Confier au modèle la définition de ses propres limites.']],
            ],
            'cybersecurite-applications-web' => [
                'actifs-menaces-modelisation' => ['question' => 'Quel élément aide à prioriser un scénario de menace ?', 'correct' => 'La combinaison de sa vraisemblance, de son impact et de l’actif exposé.', 'distractors' => ['Le nombre de couleurs dans le diagramme.', 'Le framework utilisé uniquement.', 'L’ordre alphabétique des menaces.']],
                'validation-sorties-web' => ['question' => 'Comment prévenir une injection SQL lors d’une recherche utilisateur ?', 'correct' => 'Utiliser des requêtes paramétrées ou l’abstraction de requête avec des paramètres liés.', 'distractors' => ['Concaténer directement la saisie dans la requête.', 'Masquer le champ de recherche avec CSS.', 'Encoder uniquement le résultat après exécution.']],
                'identites-secrets-donnees' => ['question' => 'Comment conserver les mots de passe des comptes utilisateurs ?', 'correct' => 'Les hacher avec un algorithme dédié et les paramètres de coût adaptés, sans pouvoir les relire.', 'distractors' => ['Les chiffrer avec une clé stockée dans le même tableau.', 'Les enregistrer en texte brut pour faciliter le support.', 'Les placer dans les journaux de connexion.']],
                'journalisation-incidents' => ['question' => 'Quelle première réponse convient à un incident confirmé ?', 'correct' => 'Suivre le plan établi pour contenir l’incident, préserver les preuves et limiter l’impact.', 'distractors' => ['Supprimer immédiatement tous les journaux.', 'Publier les données touchées sur un canal public.', 'Modifier les preuves avant d’avertir les responsables.']],
            ],
            'algorithmique-structures-donnees' => [
                'decomposition-complexite' => ['question' => 'Que décrit une complexité en O(n) ?', 'correct' => 'Une croissance proportionnelle à la taille de l’entrée dans le modèle étudié.', 'distractors' => ['Le temps exact en secondes sur tout ordinateur.', 'Le nombre de lignes écrites dans le programme.', 'Une garantie que l’algorithme ne consomme aucune mémoire.']],
                'structures-tableaux-dictionnaires' => ['question' => 'Pourquoi un dictionnaire est-il pratique pour compter des occurrences par clé ?', 'correct' => 'Il associe chaque clé à sa valeur et permet de retrouver rapidement le compteur correspondant.', 'distractors' => ['Il conserve uniquement les éléments triés.', 'Il interdit les mises à jour de valeur.', 'Il remplace les tests de validité.']],
                'recherche-tri-parcours' => ['question' => 'Quelle précondition est nécessaire pour appliquer une recherche dichotomique ?', 'correct' => 'Les éléments doivent être ordonnés selon le même critère de comparaison.', 'distractors' => ['Le tableau doit contenir uniquement des valeurs positives.', 'La liste doit être stockée dans un fichier texte.', 'Chaque élément doit apparaître exactement deux fois.']],
                'tests-optimisation-algorithmes' => ['question' => 'Quel cas est important dans une suite de tests d’algorithme ?', 'correct' => 'Les entrées vides, minimales, limites et représentatives du problème.', 'distractors' => ['Uniquement le plus grand exemple connu.', 'Une entrée sélectionnée après avoir vu le résultat.', 'Aucun cas attendu pour éviter les échecs.']],
            ],
            'uml-modelisation-systemes' => [
                'acteurs-cas-utilisation' => ['question' => 'Quel élément représente un acteur dans un diagramme de cas d’utilisation ?', 'correct' => 'Un rôle externe qui interagit avec le système pour atteindre un objectif.', 'distractors' => ['Une table interne de la base de données.', 'Une classe CSS de l’interface.', 'Une étape technique exécutée sans interaction externe.']],
                'classes-domaine-relations' => ['question' => 'Que précise une cardinalité dans un diagramme de classes ?', 'correct' => 'Le nombre d’instances pouvant participer à une relation de chaque côté.', 'distractors' => ['La couleur d’une classe.', 'L’ordre d’affichage des formulaires.', 'La durée d’exécution d’une méthode.']],
                'sequence-interactions' => ['question' => 'Comment un diagramme de séquence montre-t-il l’ordre des interactions ?', 'correct' => 'Le temps progresse verticalement et les messages relient les lignes de vie des participants.', 'distractors' => ['Les classes sont triées alphabétiquement sur un axe horizontal.', 'Les couleurs indiquent les cardinalités.', 'Les cas d’utilisation remplacent les messages.']],
                'activites-validation-architecture' => ['question' => 'Que représente une décision dans un diagramme d’activité ?', 'correct' => 'Un embranchement conditionnel dont les gardes déterminent le chemin suivi.', 'distractors' => ['Une clé étrangère entre deux tables.', 'Un acteur externe au système.', 'Un changement de couleur de l’interface.']],
            ],
        ];
    }
}
