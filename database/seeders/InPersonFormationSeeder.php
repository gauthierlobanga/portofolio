<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\AssessmentOption;
use App\Models\AssessmentQuestion;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\ModuleProject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class InPersonFormationSeeder extends Seeder
{
    /**
     * Seed complete, classroom-ready cohorts using the platform's existing curricula.
     *
     * The cloned courses keep their modules, projects, 10-question module assessments,
     * and 20-question final exams while receiving their own schedule and access rules.
     */
    public function run(): void
    {
        $cohorts = $this->cohorts();
        $sourceFormations = Formation::query()
            ->whereIn('slug', array_column($cohorts, 'source_slug'))
            ->with(['modules.projects', 'assessments.questions.options'])
            ->get()
            ->keyBy('slug');

        foreach ($cohorts as $cohort) {
            $source = $sourceFormations->get($cohort['source_slug']);

            if (! $source instanceof Formation) {
                $this->command?->warn("Formation source introuvable, cohorte présentielle ignorée : {$cohort['source_slug']}.");

                continue;
            }

            if ($source->modules->isEmpty() || $source->assessments->isEmpty()) {
                $this->command?->warn("La formation source ne possède pas encore son programme complet : {$cohort['source_slug']}.");

                continue;
            }

            $this->cloneCohort($source, $cohort);
        }

        $this->command?->info('Les cohortes en présentiel, leurs projets et leurs évaluations sont prêtes.');
    }

    /**
     * @param  array{source_slug: string, slug: string, title: string, price: float, capacity: int, starts_in_weeks: int, duration_weeks: int}  $cohort
     */
    private function cloneCohort(Formation $source, array $cohort): void
    {
        $startsAt = Carbon::parse(now())->addWeeks($cohort['starts_in_weeks'])->startOfWeek()->setTime(9, 0);
        $endsAt = $startsAt->copy()->addWeeks($cohort['duration_weeks'])->setTime(17, 0);
        $formation = Formation::withTrashed()->firstOrNew(['slug' => $cohort['slug']]);

        if ($formation->exists && $formation->trashed()) {
            $formation->restore();
        }

        $this->copyFillableAttributes($source, $formation);
        $formation->fill([
            'title' => $cohort['title'],
            'slug' => $cohort['slug'],
            'delivery_mode' => 'in_person',
            'location' => 'Kinshasa, RDC · adresse communiquée après confirmation de l’inscription',
            'status' => 'planned',
            'is_active' => true,
            'start_date' => $startsAt->toDateString(),
            'end_date' => $endsAt->toDateString(),
            'published_at' => $source->published_at ?? now(),
            'capacity' => $cohort['capacity'],
            'price' => $cohort['price'],
            'currency' => 'USD',
            'registration_deadline' => $startsAt->copy()->subDays(3)->toDateString(),
            'requires_registration_approval' => false,
            'requires_admission_test' => false,
            'admission_assessment_id' => null,
            'online_url' => null,
            'payment_instructions' => __('Les modalités de paiement et l’adresse exacte sont transmises après votre préinscription.'),
        ])->save();

        $moduleIds = $this->cloneModules($source, $formation);
        $moduleSortOrders = $source->modules
            ->mapWithKeys(fn (FormationModule $module): array => [(string) $module->getKey() => $module->sort_order])
            ->all();

        $this->cloneAssessments($source, $formation, $moduleIds, $moduleSortOrders, $startsAt, $endsAt);
    }

    /**
     * @return array<string, string>
     */
    private function cloneModules(Formation $source, Formation $formation): array
    {
        $moduleIds = [];

        foreach ($source->modules->sortBy('sort_order') as $sourceModule) {
            $moduleSlug = $this->replaceSlugPrefix($sourceModule->slug, $source->slug, $formation->slug);
            $module = FormationModule::query()->firstOrNew(['slug' => $moduleSlug]);

            $this->copyFillableAttributes($sourceModule, $module, ['formation_id', 'prerequisite_module_id']);
            $module->fill([
                'formation_id' => $formation->getKey(),
                'slug' => $moduleSlug,
                'prerequisite_module_id' => null,
            ])->save();

            $moduleIds[(string) $sourceModule->getKey()] = (string) $module->getKey();

            foreach ($sourceModule->projects as $sourceProject) {
                $projectSlug = $this->replaceSlugPrefix($sourceProject->slug, $source->slug, $formation->slug);
                $project = ModuleProject::query()->firstOrNew(['slug' => $projectSlug]);

                $this->copyFillableAttributes($sourceProject, $project, ['formation_module_id']);
                $project->fill([
                    'formation_module_id' => $module->getKey(),
                    'slug' => $projectSlug,
                ])->save();
            }
        }

        foreach ($source->modules as $sourceModule) {
            $sourcePrerequisiteId = (string) ($sourceModule->prerequisite_module_id ?? '');

            if ($sourcePrerequisiteId === '' || ! isset($moduleIds[$sourcePrerequisiteId])) {
                continue;
            }

            FormationModule::query()
                ->whereKey($moduleIds[(string) $sourceModule->getKey()])
                ->update(['prerequisite_module_id' => $moduleIds[$sourcePrerequisiteId]]);
        }

        return $moduleIds;
    }

    /**
     * @param  array<string, string>  $moduleIds
     * @param  array<string, int>  $moduleSortOrders
     */
    private function cloneAssessments(Formation $source, Formation $formation, array $moduleIds, array $moduleSortOrders, \DateTimeInterface $startsAt, \DateTimeInterface $endsAt): void
    {
        $startsAt = Carbon::parse($startsAt);
        $endsAt = Carbon::parse($endsAt);

        foreach ($source->assessments as $sourceAssessment) {
            $sourceModuleId = (string) ($sourceAssessment->formation_module_id ?? '');
            $moduleId = $sourceModuleId !== '' ? ($moduleIds[$sourceModuleId] ?? null) : null;

            if ($sourceModuleId !== '' && $moduleId === null) {
                continue;
            }

            $title = $sourceAssessment->type === 'exam'
                ? 'Examen final : '.$formation->title
                : $sourceAssessment->title;
            $assessment = Assessment::query()->firstOrNew([
                'formation_id' => $formation->getKey(),
                'formation_module_id' => $moduleId,
                'title' => $title,
            ]);

            $this->copyFillableAttributes($sourceAssessment, $assessment, ['formation_id', 'formation_module_id', 'title', 'opens_at', 'closes_at']);

            $opensAt = $moduleId === null
                ? $endsAt->copy()->subWeek()->setTime(9, 0)
                : $startsAt->copy()->addWeeks(max(0, ($moduleSortOrders[$sourceModuleId] ?? 1) - 1))->setTime(9, 0);

            $assessment->fill([
                'formation_id' => $formation->getKey(),
                'formation_module_id' => $moduleId,
                'title' => $title,
                'opens_at' => $opensAt,
                'closes_at' => $opensAt->copy()->addWeeks(2)->setTime(17, 0),
            ])->save();

            $this->cloneQuestions($sourceAssessment->questions, $assessment);
        }
    }

    /**
     * @param  iterable<AssessmentQuestion>  $sourceQuestions
     */
    private function cloneQuestions(iterable $sourceQuestions, Assessment $assessment): void
    {
        foreach ($sourceQuestions as $sourceQuestion) {
            $question = AssessmentQuestion::query()->firstOrNew([
                'assessment_id' => $assessment->getKey(),
                'sort_order' => $sourceQuestion->sort_order,
            ]);

            $this->copyFillableAttributes($sourceQuestion, $question, ['assessment_id']);
            $question->fill(['assessment_id' => $assessment->getKey()])->save();

            foreach ($sourceQuestion->options as $sourceOption) {
                $option = AssessmentOption::query()->firstOrNew([
                    'assessment_question_id' => $question->getKey(),
                    'sort_order' => $sourceOption->sort_order,
                ]);

                $this->copyFillableAttributes($sourceOption, $option, ['assessment_question_id']);
                $option->fill(['assessment_question_id' => $question->getKey()])->save();
            }
        }
    }

    /**
     * @param  list<string>  $except
     */
    private function copyFillableAttributes(Model $source, Model $target, array $except = []): void
    {
        foreach ($source->getFillable() as $attribute) {
            if (in_array($attribute, $except, true)) {
                continue;
            }

            $target->setAttribute($attribute, $source->getAttribute($attribute));
        }
    }

    private function replaceSlugPrefix(?string $slug, string $sourcePrefix, string $targetPrefix): string
    {
        $suffix = is_string($slug) && Str::startsWith($slug, $sourcePrefix)
            ? Str::after($slug, $sourcePrefix)
            : '-'.Str::slug($slug ?? 'module');

        return $targetPrefix.$suffix;
    }

    /**
     * @return list<array{source_slug: string, slug: string, title: string, price: float, capacity: int, starts_in_weeks: int, duration_weeks: int}>
     */
    private function cohorts(): array
    {
        return [
            ['source_slug' => 'laravel-applications-metier', 'slug' => 'laravel-applications-metier-presentiel-kinshasa', 'title' => 'Laravel : application métier complète · Présentiel Kinshasa', 'price' => 149, 'capacity' => 18, 'starts_in_weeks' => 2, 'duration_weeks' => 7],
            ['source_slug' => 'filament-backoffice-metier', 'slug' => 'filament-backoffice-metier-presentiel-kinshasa', 'title' => 'Filament : back-office métier · Présentiel Kinshasa', 'price' => 119, 'capacity' => 16, 'starts_in_weeks' => 4, 'duration_weeks' => 6],
            ['source_slug' => 'excel-analyse-automatisation', 'slug' => 'excel-analyse-automatisation-presentiel-kinshasa', 'title' => 'Excel : analyse et automatisation · Présentiel Kinshasa', 'price' => 59, 'capacity' => 20, 'starts_in_weeks' => 6, 'duration_weeks' => 4],
            ['source_slug' => 'word-documents-professionnels', 'slug' => 'word-documents-professionnels-presentiel-kinshasa', 'title' => 'Word : documents professionnels · Présentiel Kinshasa', 'price' => 49, 'capacity' => 20, 'starts_in_weeks' => 8, 'duration_weeks' => 4],
            ['source_slug' => 'cybersecurite-applications-web', 'slug' => 'cybersecurite-applications-web-presentiel-kinshasa', 'title' => 'Cybersécurité web · Présentiel Kinshasa', 'price' => 129, 'capacity' => 16, 'starts_in_weeks' => 10, 'duration_weeks' => 6],
        ];
    }
}
