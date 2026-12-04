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

            $finalQuestions = [];

            foreach ($moduleQuestions as $moduleSlug => $questionData) {
                $module = $formation->modules->first(
                    fn (FormationModule $candidate): bool => $candidate->slug === $formationSlug.'-'.$moduleSlug,
                );

                if (! $module) {
                    $this->command?->warn("Module introuvable, évaluation ignorée : {$formationSlug}-{$moduleSlug}.");

                    continue;
                }

                $assessment = Assessment::query()->updateOrCreate(
                    [
                        'formation_id' => $formation->getKey(),
                        'formation_module_id' => $module->getKey(),
                        'title' => 'Évaluation : '.$module->title,
                    ],
                    [
                        'description' => 'Vérifiez les acquis de cette étape avant de poursuivre le parcours.',
                        'type' => 'quiz',
                        'duration_minutes' => 5,
                        'passing_score' => 100,
                        'is_active' => true,
                    ],
                );

                $assessmentQuestions = [
                    $questionData,
                    ...($followUpQuestionBank[$formationSlug][$moduleSlug] ?? []),
                ];

                $this->syncQuestions($assessment, $assessmentQuestions);
                $finalQuestions[] = $questionData;
            }

            if ($finalQuestions === []) {
                continue;
            }

            $finalAssessment = Assessment::query()->updateOrCreate(
                [
                    'formation_id' => $formation->getKey(),
                    'formation_module_id' => null,
                    'title' => 'Examen final : '.$formation->title,
                ],
                [
                    'description' => 'Évaluation de synthèse couvrant les objectifs des modules du parcours. La validation du projet final reste également requise pour le certificat.',
                    'type' => 'exam',
                    'duration_minutes' => 30,
                    'passing_score' => 80,
                    'is_active' => true,
                ],
            );

            $this->syncQuestions($finalAssessment, $finalQuestions);
        }

        $this->command?->info('Les quiz de module et examens finaux des parcours sont prêts.');
    }

    /**
     * @param  list<array{question: string, correct: string, distractors: list<string>}>  $questions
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
                    'points' => 1,
                ],
            );

            foreach ([$questionData['correct'], ...$questionData['distractors']] as $optionIndex => $optionText) {
                $question->options()->updateOrCreate(
                    ['option_text' => $optionText],
                    ['is_correct' => $optionIndex === 0],
                );
            }
        }
    }

    /**
     * @return array<string, array<string, list<array{question: string, correct: string, distractors: list<string>}>>>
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
        return [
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
    }
}
