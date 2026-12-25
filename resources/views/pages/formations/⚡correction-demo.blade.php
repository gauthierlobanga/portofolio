<?php

use App\Models\Formation;
use App\Models\ModuleProject;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

new #[Title('Correction pédagogique de démonstration')] #[Layout('layouts::main')] class extends Component
{
    public string $formationId;

    public string $projectId;

    public function mount(Formation $formation, ModuleProject $project): void
    {
        $this->formationId = (string) $formation->getKey();
        $this->projectId = (string) $project->getKey();
        $this->publicCorrection();
    }

    /** @return array{formation: Formation, project: ModuleProject, correctionHtml: string} */
    public function with(): array
    {
        $project = $this->publicCorrection();
        $formation = $project->module->formation;
        $config = (new HtmlSanitizerConfig)->allowSafeElements()->allowRelativeLinks();

        return [
            'formation' => $formation,
            'project' => $project,
            'correctionHtml' => (new HtmlSanitizer($config))->sanitize((string) $project->correction_content),
        ];
    }

    private function publicCorrection(): ModuleProject
    {
        $project = ModuleProject::query()
            ->with('module.formation')
            ->whereKey($this->projectId)
            ->where('correction_is_public', true)
            ->firstOrFail();
        $formation = $project->module?->formation;

        abort_unless($formation !== null
            && (string) $formation->getKey() === $this->formationId
            && $formation->is_active
            && $formation->published_at?->isPast() === true
            && $project->module->is_active
            && $project->hasPublicCorrection(), 404);

        return $project;
    }
};
?>

<flux:main data-no-global-animations class="min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    <article class="mx-auto w-full max-w-4xl space-y-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-[#587068] dark:text-[#8aa39c]" aria-label="{{ __('Fil d’Ariane') }}">
            <a href="{{ route('formations.show', $formation) }}" class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ $formation->localized('title') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <span aria-current="page">{{ __('Correction de démonstration') }}</span>
        </nav>

        <header class="rounded-2xl border border-[#cfe3dc] bg-white p-5 shadow-sm shadow-emerald-950/[0.04] dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex min-h-8 items-center gap-1.5 rounded-full border border-emerald-600/20 bg-[#eaf5f1] px-3 text-xs font-semibold text-emerald-800 dark:border-emerald-500/25 dark:bg-[#12251f] dark:text-emerald-300"><flux:icon.academic-cap class="size-4" /> {{ __('Démonstration publique') }}</span>
                <span class="rounded-full border border-[#d7e7df] px-3 py-1 text-xs font-medium text-[#456459] dark:border-[#29483d] dark:text-[#b8cdc4]">{{ \App\Models\ModuleProject::activityTypes()[$project->activity_type] ?? __('Travail pratique') }}</span>
            </div>
            <h1 class="mt-4 break-words text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Correction : :title', ['title' => $project->title]) }}</h1>
            <p class="mt-3 max-w-3xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Une correction pédagogique détaillée pour étudier la méthode et comparer les étapes de résolution. Elle ne contient aucune note ni aucun retour individuel.') }}</p>
            <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-[#e2eee8] pt-4 text-sm text-[#456459] dark:border-[#1a332c] dark:text-[#b8cdc4]">
                <span class="inline-flex items-center gap-2"><flux:icon.academic-cap class="size-4 text-emerald-700 dark:text-emerald-300" /> {{ $formation->localized('title') }}</span>
                <span class="inline-flex items-center gap-2"><flux:icon.book-open class="size-4 text-emerald-700 dark:text-emerald-300" /> {{ $project->module->title }}</span>
            </div>
        </header>

        @if (filled($project->description))
            <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-7" aria-labelledby="demo-statement-title">
                <h2 id="demo-statement-title" class="text-lg font-semibold">{{ __('Rappel du travail') }}</h2>
                <div class="mt-3 whitespace-pre-line break-words text-sm leading-7 text-[#345448] dark:text-[#b8cdc4]">{{ strip_tags((string) $project->description) }}</div>
            </section>
        @endif

        <section class="rounded-2xl border border-emerald-700/20 bg-white p-5 dark:border-emerald-500/20 dark:bg-[#0c1815] sm:p-7" aria-labelledby="demo-correction-title">
            <div class="flex items-start gap-3 border-b border-[#e2eee8] pb-4 dark:border-[#1a332c]">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-600/10 text-emerald-800 dark:text-emerald-300"><flux:icon.check-badge class="size-5" /></span>
                <div><h2 id="demo-correction-title" class="text-xl font-semibold">{{ __('Résolution guidée') }}</h2><p class="mt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ __('Suivez les étapes et vérifiez votre raisonnement.') }}</p></div>
            </div>
            <div class="mt-5 space-y-4 break-words text-sm leading-7 text-[#203c31] dark:text-[#d4e4dd] [&_a]:font-semibold [&_a]:text-emerald-800 [&_a]:underline [&_a]:underline-offset-2 dark:[&_a]:text-emerald-300 [&_h2]:mt-6 [&_h2]:text-xl [&_h2]:font-semibold [&_h3]:mt-5 [&_h3]:text-lg [&_h3]:font-semibold [&_img]:h-auto [&_img]:max-w-full [&_li]:ms-5 [&_ol]:list-decimal [&_p]:my-3 [&_pre]:overflow-x-auto [&_pre]:rounded-xl [&_pre]:bg-[#edf5f1] [&_pre]:p-4 dark:[&_pre]:bg-[#102019] [&_ul]:list-disc">
                {!! $correctionHtml !!}
            </div>
        </section>

        <footer class="flex flex-col gap-3 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div><p class="text-sm font-semibold">{{ __('Envie de pratiquer ?') }}</p><p class="mt-1 text-xs leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ __('Consultez la formation pour accéder aux consignes et aux modalités de remise.') }}</p></div>
            <a href="{{ route('formations.show', $formation) }}" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#0c1815]">{{ __('Voir la formation') }} <flux:icon.arrow-right class="size-4" /></a>
        </footer>
    </article>
</flux:main>
