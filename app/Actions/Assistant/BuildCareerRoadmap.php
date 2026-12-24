<?php

namespace App\Actions\Assistant;

use App\Actions\Recommendations\BuildLearningRecommendations;
use App\Models\Formation;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Models\UserProjectSubmission;
use App\ValueObjects\UserPreferences;

final class BuildCareerRoadmap
{
    public function __construct(
        private BuildLearningRecommendations $recommendations,
    ) {}

    /**
     * @return array{
     *     goal: string,
     *     goal_label: string,
     *     readiness_score: int,
     *     assessment_average: float,
     *     completed_modules: int,
     *     approved_projects: int,
     *     certificates_count: int,
     *     strengths: list<string>,
     *     focus_areas: list<string>,
     *     recommended_formations: list<array{title: string, url: string, reason: string}>,
     *     practical_project: array{title: string, objective: string, stack: string, milestones: list<string>},
     *     next_action: array{label: string, url: string}
     * }
     */
    public function execute(?User $user, ?string $goalOverride = null, string $context = ''): array
    {
        $rawGoal = $goalOverride
            ?? ($user instanceof User ? $user->getPreference(UserPreferences::KEY_LEARNING_CAREER_GOAL) : null);

        $goal = is_string($rawGoal) && in_array($rawGoal, UserPreferences::AVAILABLE_LEARNING_CAREER_GOALS, true)
            ? $rawGoal
            : UserPreferences::DEFAULT_LEARNING_CAREER_GOAL;

        $goalLabels = [
            'full_stack' => __('Développeur Full-Stack TALL / React'),
            'backend' => __('Architecte Backend Laravel & API'),
            'frontend' => __('Spécialiste Frontend UI & Accessibilité'),
            'freelance' => __('Développeur Freelance & Produit'),
            'devops' => __('Ingénieur Tests, CI/CD & Déploiement'),
        ];

        $completedModules = 0;
        $assessmentAverage = 0.0;
        $passedAssessments = 0;
        $approvedProjects = 0;
        $certificatesCount = 0;
        $recommendedFormations = [];
        $nextAction = [
            'label' => __('Explorer les formations'),
            'url' => route('formations.index'),
        ];

        if ($user instanceof User) {
            $completedModules = $user->moduleProgress()->where('status', 'completed')->count();
            $gradedAttempts = UserAssessmentAttempt::query()
                ->where('user_id', $user->getKey())
                ->where('status', 'graded')
                ->whereNotNull('score')
                ->get(['score', 'passed']);
            $assessmentAverage = $gradedAttempts->isNotEmpty() ? round((float) $gradedAttempts->avg('score'), 1) : 0.0;
            $passedAssessments = $gradedAttempts->where('passed', true)->count();
            $approvedProjects = $user->projectSubmissions()
                ->where('status', UserProjectSubmission::STATUS_GRADED)
                ->count();
            $certificatesCount = $user->formationCertificates()
                ->whereNotNull('published_at')
                ->whereNull('revoked_at')
                ->count();

            $recs = $this->recommendations->execute($user);
            $recommendedFormations = array_slice($recs['formations'] ?? [], 0, 3);

            $lastProgress = UserModuleProgress::query()
                ->where('user_id', $user->getKey())
                ->with('module.formation')
                ->whereNotNull('last_accessed_at')
                ->latest('last_accessed_at')
                ->first();

            if ($lastProgress?->module?->formation) {
                $nextAction = [
                    'label' => __('Reprendre :module', ['module' => $lastProgress->module->title]),
                    'url' => route('formations.learn', [
                        'formation' => $lastProgress->module->formation->slug,
                        'module' => $lastProgress->module->slug,
                    ]),
                ];
            } elseif ($recommendedFormations !== []) {
                $nextAction = [
                    'label' => __('Démarrer :title', ['title' => $recommendedFormations[0]['title']]),
                    'url' => $recommendedFormations[0]['url'],
                ];
            }
        } else {
            $recommendedFormations = Formation::published()
                ->latest('published_at')
                ->limit(3)
                ->get(['id', 'title', 'slug'])
                ->map(fn (Formation $formation): array => [
                    'title' => $formation->title,
                    'url' => route('formations.show', $formation->slug),
                    'reason' => __('Parcours recommandé pour l’objectif :goal.', ['goal' => $goalLabels[$goal]]),
                ])
                ->all();
        }

        $scoreFromModules = min(35, $completedModules * 7);
        $scoreFromAssessments = $assessmentAverage > 0 ? min(30, (int) round($assessmentAverage * 0.3)) : 0;
        $scoreFromProjects = min(20, $approvedProjects * 10);
        $scoreFromCerts = min(15, $certificatesCount * 15);
        $readinessScore = (int) min(100, $scoreFromModules + $scoreFromAssessments + $scoreFromProjects + $scoreFromCerts);

        $strengths = [];
        $focusAreas = [];

        if ($completedModules > 0) {
            $strengths[] = __(':count module(s) complété(s) avec progression régulière', ['count' => $completedModules]);
        }
        if ($assessmentAverage >= 75) {
            $strengths[] = __('Maîtrise solide aux évaluations (:score % de moyenne)', ['score' => number_format($assessmentAverage, 1, ',', ' ')]);
        }
        if ($approvedProjects > 0) {
            $strengths[] = __(':count projet(s) pratique(s) validé(s) par les formateurs', ['count' => $approvedProjects]);
        }
        if ($strengths === []) {
            $strengths[] = __('Prêt(e) à démarrer un parcours structuré orienté pratique');
        }

        if ($completedModules < 3) {
            $focusAreas[] = __('Compléter 3 modules clés pour valider vos bases techniques');
        }
        if ($assessmentAverage > 0 && $assessmentAverage < 75) {
            $focusAreas[] = __('Consolider les notions théoriques (moyenne actuelle :score % < 75 %)', ['score' => number_format($assessmentAverage, 1, ',', ' ')]);
        } elseif ($passedAssessments === 0) {
            $focusAreas[] = __('Passer au moins une évaluation auto-corrigée pour mesurer votre niveau');
        }
        if ($approvedProjects === 0) {
            $focusAreas[] = __('Livrer un premier projet pratique démontrant vos acquis');
        }

        return [
            'goal' => $goal,
            'goal_label' => $goalLabels[$goal],
            'readiness_score' => $readinessScore,
            'assessment_average' => $assessmentAverage,
            'completed_modules' => $completedModules,
            'approved_projects' => $approvedProjects,
            'certificates_count' => $certificatesCount,
            'strengths' => $strengths,
            'focus_areas' => $focusAreas,
            'recommended_formations' => $recommendedFormations,
            'practical_project' => $this->projectPlanFor($goal, $context),
            'next_action' => $nextAction,
        ];
    }

    /**
     * @return array{title: string, objective: string, stack: string, milestones: list<string>}
     */
    private function projectPlanFor(string $goal, string $context): array
    {
        $contextSuffix = filled(trim($context)) ? ' ('.trim($context).')' : '';

        return match ($goal) {
            'backend' => [
                'title' => __('API SaaS Multi-tenant & File d’attente résiliente').$contextSuffix,
                'objective' => __('Concevoir une API REST sécurisée avec tokens, rate-limiting, jobs asynchrones et couverture Pest complète.'),
                'stack' => 'Laravel · Sanctum · PostgreSQL/SQLite · Queues · Pest',
                'milestones' => [
                    __('Jalon 1 : Modélisation UUID, migrations strictes et politiques d’accès (Policies).'),
                    __('Jalon 2 : Endpoints REST + traitement asynchrone (Jobs/Notifications) idempotent.'),
                    __('Jalon 3 : Tests Feature d’autorisation, cas limites et documentation OpenAPI.'),
                ],
            ],
            'frontend' => [
                'title' => __('Interface Dashboard Accessible & Réactive').$contextSuffix,
                'objective' => __('Construire une application multipage fluide conforme WCAG AA avec navigation clavier, mode sombre et états temps réel.'),
                'stack' => 'Livewire 4 · Tailwind CSS v4 · Alpine.js · Flux UI',
                'milestones' => [
                    __('Jalon 1 : Architecture responsive mobile-first et tokens sémantiques light/dark.'),
                    __('Jalon 2 : Formulaires réactifs validés côté serveur et transitions fluides.'),
                    __('Jalon 3 : Audit accessibilité (lecteur d’écran, focus-visible, contraste) et build Vite optimisé.'),
                ],
            ],
            'freelance' => [
                'title' => __('Portail Client & Facturation Automatisée').$contextSuffix,
                'objective' => __('Livrer un outil complet de prise de brief client, devis, paiements et suivi de livrables prêt pour la production.'),
                'stack' => 'Laravel · Livewire · Filament v5 · Paiements · PDF',
                'milestones' => [
                    __('Jalon 1 : Configurateur de besoin public avec estimation transparente et validation.'),
                    __('Jalon 2 : Espace client privé avec suivi d’avancement et génération de factures.'),
                    __('Jalon 3 : Back-office Filament de gestion commerciale et tests bout-en-bout.'),
                ],
            ],
            'devops' => [
                'title' => __('Pipeline CI/CD, Monitoring & Zéro-Downtime').$contextSuffix,
                'objective' => __('Industrialiser les tests, l’analyse statique, le cache, la gestion des queues et l’observabilité d’une app Laravel.'),
                'stack' => 'GitHub Actions · Pest · Pint · PHPStan · Redis / Queues',
                'milestones' => [
                    __('Jalon 1 : Pipeline CI automatisé (Pint + Larastan + Pest + Vite build).'),
                    __('Jalon 2 : Stratégie de cache ciblée, workers Supervisor/Horizon et santé applicative.'),
                    __('Jalon 3 : Sauvegardes automatisées et plan de reprise documenté.'),
                ],
            ],
            default => [
                'title' => __('Plateforme Full-Stack Collaborative Temps Réel').$contextSuffix,
                'objective' => __('Développer une application TALL complète de bout en bout avec espace public SEO, authentification 2FA et dashboard interactif.'),
                'stack' => 'Laravel 13 · Livewire 4 · Tailwind CSS v4 · Pest · Scout',
                'milestones' => [
                    __('Jalon 1 : Schéma relationnel strict, authentification sécurisée et recherche structurée.'),
                    __('Jalon 2 : Parcours utilisateur Livewire complet avec notifications et permissions.'),
                    __('Jalon 3 : Suite de tests Pest sur les cas nominaux/sécurité et mise en production propre.'),
                ],
            ],
        };
    }
}
