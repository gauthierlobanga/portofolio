@php
    $hasSubmissionUrl = filled(trim($submissionUrl));
    $hasSourceCode = filled(trim($sourceCode));
    $evidenceCount = count($evidenceFiles);
    $deliverableCount = (int) $hasSubmissionUrl + (int) $hasSourceCode + (int) ($evidenceCount > 0);
    $submissionCodeLanguages = [
        ['value' => 'php', 'label' => 'PHP', 'short' => 'PHP'],
        ['value' => 'sql', 'label' => 'SQL', 'short' => 'SQL'],
        ['value' => 'javascript', 'label' => 'JavaScript', 'short' => 'JS'],
        ['value' => 'python', 'label' => 'Python', 'short' => 'PY'],
        ['value' => 'html', 'label' => 'HTML', 'short' => 'HT'],
        ['value' => 'css', 'label' => 'CSS', 'short' => 'CSS'],
        ['value' => 'json', 'label' => 'JSON', 'short' => 'JSON'],
        ['value' => 'text', 'label' => 'Texte brut', 'short' => 'TXT'],
    ];
@endphp

<section
    class="mt-6 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#08120e] sm:p-6"
    aria-labelledby="project-submission-heading-{{ $project->getKey() }}">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-emerald-950/[0.08] pb-4 dark:border-white/[0.08]">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">
                {{ __('Espace de remise') }}
            </p>
            <h3 id="project-submission-heading-{{ $project->getKey() }}"
                class="mt-1 text-base font-bold text-[#0b1f1a] dark:text-white">
                {{ __('Remettre mon projet') }}
            </h3>
            <p class="mt-1 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                {{ __('Transmettez un lien de dépôt, un extrait de code ou des captures/fichiers. Le formateur évaluera votre livrable ici et par notification.') }}
            </p>
        </div>
        <span
            class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-2.5 py-1 font-mono text-xs font-semibold text-emerald-800 dark:text-emerald-300">
            <flux:icon.trophy class="size-3.5" />
            {{ $project->points }} pts max
        </span>
    </div>

    <aside class="mt-4 rounded-sm border border-sky-600/15 bg-sky-500/[0.04] p-3.5 dark:border-sky-400/15 dark:bg-sky-400/[0.04]" aria-labelledby="module-project-guide-{{ $project->getKey() }}">
        <div class="flex items-start gap-2.5">
            <flux:icon.information-circle class="mt-0.5 size-4 shrink-0 text-sky-700 dark:text-sky-300" aria-hidden="true" />
            <div class="min-w-0">
                <h4 id="module-project-guide-{{ $project->getKey() }}" class="text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ __('Après l’évaluation du module : comment remettre votre projet') }}</h4>
                <ol class="mt-2 grid gap-x-5 gap-y-1.5 text-xs leading-5 text-[#4f6d63] sm:grid-cols-2 dark:text-[#a4b8b0]">
                    <li><span class="font-semibold text-sky-800 dark:text-sky-200">1.</span> {{ __('Terminez et envoyez l’évaluation du module.') }}</li>
                    <li><span class="font-semibold text-sky-800 dark:text-sky-200">2.</span> {{ __('Revenez au module, puis ouvrez ce projet obligatoire.') }}</li>
                    <li><span class="font-semibold text-sky-800 dark:text-sky-200">3.</span> {{ __('Ajoutez le lien du dépôt, votre code ou les fichiers demandés.') }}</li>
                    <li><span class="font-semibold text-sky-800 dark:text-sky-200">4.</span> {{ __('Envoyez la remise et consultez ici son statut et le retour du formateur.') }}</li>
                </ol>
            </div>
        </div>
    </aside>

    {{-- Submission Status Banner --}}
    @if ($submission?->status === \App\Models\UserProjectSubmission::STATUS_SUBMITTED)
        <div class="mt-4 rounded-sm border border-sky-600/25 bg-sky-500/10 p-4 text-xs leading-relaxed text-sky-950 dark:border-sky-400/25 dark:text-sky-100"
            role="status">
            <div class="flex items-start gap-2.5">
                <flux:icon.clock class="mt-0.5 size-4 shrink-0 text-sky-700 dark:text-sky-300" />
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">
                        {{ __('Votre projet a été envoyé le :date. Il est en attente de correction.', ['date' => $submission->submitted_at?->translatedFormat('j F Y à H:i') ?? '—']) }}
                    </p>
                    <div class="mt-2.5 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                        @if (filled($submission->submission_url))
                            <a href="{{ $submission->submission_url }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex max-w-full min-w-0 items-center gap-1.5 rounded-xs border border-sky-600/25 bg-white px-2.5 py-1.5 text-xs font-semibold text-sky-900 hover:border-sky-600 dark:bg-[#0c1815] dark:text-sky-200">
                                <flux:icon.arrow-top-right-on-square class="size-3.5 shrink-0" />
                                <span class="truncate">{{ __('Ouvrir votre lien') }}</span>
                            </a>
                        @endif
                        @foreach ($submission->getMedia('evidence')->filter(fn ($media) => (int) $media->getCustomProperty('submission_attempt', 1) === (int) $submission->attempt_number) as $evidence)
                            <a href="{{ route('formations.project-evidence', [$submission, $evidence]) }}"
                                class="inline-flex max-w-full min-w-0 items-center gap-1.5 rounded-xs border border-sky-600/25 bg-white px-2.5 py-1.5 text-xs font-semibold text-sky-900 hover:border-sky-600 dark:bg-[#0c1815] dark:text-sky-200">
                                <flux:icon.arrow-down-tray class="size-3.5 shrink-0" />
                                <span class="min-w-0 truncate">{{ __('Télécharger :file', ['file' => $evidence->file_name]) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @elseif ($submission?->status === \App\Models\UserProjectSubmission::STATUS_GRADED)
        <div class="mt-4 rounded-sm border border-emerald-600/25 bg-emerald-500/10 p-4 dark:border-emerald-400/25">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="inline-flex items-center gap-1.5 text-sm font-bold text-emerald-950 dark:text-emerald-100">
                    <flux:icon.check-circle class="size-4 text-emerald-600 dark:text-emerald-400" />
                    {{ __('Projet corrigé :') }} {{ $submission->grade }} / {{ $project->points }} points
                </p>
                <span class="rounded-xs border border-emerald-600/25 bg-white px-2 py-0.5 font-mono text-[11px] font-semibold text-emerald-800 dark:bg-[#0c1815] dark:text-emerald-300">
                    {{ __('Validé') }}
                </span>
            </div>
            @if (filled($submission->feedback))
                <p class="mt-2.5 whitespace-pre-line text-xs leading-relaxed text-emerald-950/90 dark:text-emerald-200">
                    {{ $submission->feedback }}
                </p>
            @endif
            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                @if (filled($submission->submission_url))
                    <a href="{{ $submission->submission_url }}" target="_blank" rel="noopener noreferrer"
                        class="inline-flex max-w-full min-w-0 items-center gap-1.5 rounded-xs border border-emerald-600/25 bg-white px-2.5 py-1.5 text-xs font-semibold text-emerald-800 hover:border-emerald-600 dark:bg-[#0c1815] dark:text-emerald-300">
                        <flux:icon.arrow-top-right-on-square class="size-3.5 shrink-0" />
                        <span class="truncate">{{ __('Revoir votre lien') }}</span>
                    </a>
                @endif
                @foreach ($submission->getMedia('evidence')->filter(fn ($media) => (int) $media->getCustomProperty('submission_attempt', 1) === (int) $submission->attempt_number) as $evidence)
                    <a href="{{ route('formations.project-evidence', [$submission, $evidence]) }}"
                        class="inline-flex max-w-full min-w-0 items-center gap-1.5 rounded-xs border border-emerald-600/25 bg-white px-2.5 py-1.5 text-xs font-semibold text-emerald-800 hover:border-emerald-600 dark:bg-[#0c1815] dark:text-emerald-300">
                        <flux:icon.arrow-down-tray class="size-3.5 shrink-0" />
                        <span class="min-w-0 truncate">{{ __('Télécharger :file', ['file' => $evidence->file_name]) }}</span>
                    </a>
                @endforeach
            </div>
            @if (filled($submission->source_code))
                <details class="mt-3 rounded-xs border border-emerald-600/25 bg-white p-3 dark:bg-[#0c1815]">
                    <summary class="cursor-pointer text-xs font-semibold text-[#0b1f1a] dark:text-white">
                        {{ __('Voir le code source remis') }}
                    </summary>
                    <pre class="mt-3 max-h-80 overflow-auto whitespace-pre-wrap rounded-xs bg-[#06140f] p-3.5 font-mono text-xs text-emerald-100"><code>{{ $submission->source_code }}</code></pre>
                </details>
            @endif
        </div>
    @elseif ($submission?->status === \App\Models\UserProjectSubmission::STATUS_REJECTED)
        <div class="mt-4 rounded-sm border border-amber-500/30 bg-amber-500/10 p-4 dark:border-amber-400/25">
            <p class="inline-flex items-center gap-1.5 text-sm font-bold text-amber-950 dark:text-amber-100">
                <flux:icon.exclamation-triangle class="size-4 text-amber-700 dark:text-amber-300" />
                {{ __('Quelques ajustements sont nécessaires avant validation.') }}
            </p>
            @if (filled($submission->feedback))
                <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-amber-950/90 dark:text-amber-200">
                    {{ $submission->feedback }}
                </p>
            @endif
        </div>
    @endif

    @if ($canSubmit)
        <form wire:submit="submit" novalidate class="mt-5 space-y-4"
            x-data="{ repositoryOpen: {{ $hasSubmissionUrl ? 'true' : 'false' }}, sourceEditorOpen: {{ $hasSourceCode ? 'true' : 'false' }} }">

            {{-- Readiness Indicator Strip --}}
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xs border border-emerald-950/[0.08] bg-white px-3.5 py-2.5 text-xs dark:border-white/[0.08] dark:bg-[#0c1815]">
                <span class="font-medium text-[#4f6d63] dark:text-[#9cb2a9]">
                    {{ __('Livrables prêts :') }}
                </span>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="inline-flex items-center gap-1 rounded-xs border px-2 py-0.5 text-[11px] font-semibold {{ $hasSubmissionUrl ? 'border-emerald-600/30 bg-emerald-500/10 text-emerald-800 dark:text-emerald-300' : 'border-emerald-950/[0.08] text-[#5c7d71] dark:border-white/[0.08] dark:text-[#8ea99e]' }}">
                        <flux:icon.link class="size-3" />
                        {{ __('Lien dépôt') }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-xs border px-2 py-0.5 text-[11px] font-semibold {{ $hasSourceCode ? 'border-emerald-600/30 bg-emerald-500/10 text-emerald-800 dark:text-emerald-300' : 'border-emerald-950/[0.08] text-[#5c7d71] dark:border-white/[0.08] dark:text-[#8ea99e]' }}">
                        <flux:icon.code-bracket class="size-3" />
                        {{ __('Code source') }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-xs border px-2 py-0.5 text-[11px] font-semibold {{ $evidenceCount > 0 ? 'border-emerald-600/30 bg-emerald-500/10 text-emerald-800 dark:text-emerald-300' : 'border-emerald-950/[0.08] text-[#5c7d71] dark:border-white/[0.08] dark:text-[#8ea99e]' }}">
                        <flux:icon.paper-clip class="size-3" />
                        {{ __('Fichiers (:count/5)', ['count' => $evidenceCount]) }}
                    </span>
                </div>
            </div>

            {{-- Repository URL Accordion --}}
            <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                <button id="project-repository-toggle-{{ $project->getKey() }}" type="button"
                    x-on:click="repositoryOpen = ! repositoryOpen"
                    x-bind:aria-expanded="repositoryOpen.toString()"
                    aria-controls="project-repository-panel-{{ $project->getKey() }}"
                    class="flex w-full items-center gap-3 text-left outline-none">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                        <flux:icon.code-bracket class="size-4" aria-hidden="true" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Lien du dépôt GitHub/GitLab') }}</span>
                        <span class="mt-0.5 block text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Facultatif · idéal si votre projet est hébergé ou déployé en ligne') }}</span>
                    </span>
                    <span class="hidden shrink-0 text-xs font-semibold text-emerald-700 dark:text-emerald-400 sm:inline">
                        <span x-show="!repositoryOpen">{{ __('Ajouter un lien') }}</span>
                        <span x-cloak x-show="repositoryOpen">{{ __('Fermer') }}</span>
                    </span>
                    <flux:icon.chevron-down class="size-4 shrink-0 text-[#5c7d71] transition-transform duration-150 dark:text-[#8ea99e]"
                        x-bind:class="repositoryOpen ? 'rotate-180' : ''" aria-hidden="true" />
                </button>

                <div id="project-repository-panel-{{ $project->getKey() }}" x-cloak x-show="repositoryOpen" x-collapse
                    class="mt-4 border-t border-emerald-950/[0.06] pt-4 dark:border-white/[0.06]">
                    <flux:input id="project-submission-url-{{ $project->getKey() }}" type="url" inputmode="url"
                        wire:model.live.debounce.300ms="submissionUrl" maxlength="2048" icon="link"
                        label="{{ __('URL complète du dépôt (facultatif)') }}"
                        description="{{ __('Collez le lien du dépôt GitHub/GitLab ou d’une démo accessible au formateur.') }}"
                        placeholder="{{ __('https://github.com/votre-compte/votre-depot') }}" />
                    <flux:error name="submissionUrl" />
                </div>
            </section>

            {{-- Source Code Editor Accordion --}}
            <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                <button id="project-code-editor-toggle-{{ $project->getKey() }}" type="button"
                    x-on:click="sourceEditorOpen = ! sourceEditorOpen"
                    x-bind:aria-expanded="sourceEditorOpen.toString()"
                    aria-controls="project-code-editor-panel-{{ $project->getKey() }}"
                    class="flex w-full items-center gap-3 text-left outline-none">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                        <flux:icon.code-bracket-square class="size-4" aria-hidden="true" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Éditeur de code source') }}</span>
                        <span class="mt-0.5 block text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Facultatif · collez ou écrivez un extrait SQL, PHP, JS ou Python') }}</span>
                    </span>
                    <span class="hidden shrink-0 text-xs font-semibold text-emerald-700 dark:text-emerald-400 sm:inline">
                        <span x-show="!sourceEditorOpen">{{ __('Ouvrir') }}</span>
                        <span x-cloak x-show="sourceEditorOpen">{{ __('Fermer') }}</span>
                    </span>
                    <flux:icon.chevron-down class="size-4 shrink-0 text-[#5c7d71] transition-transform duration-150 dark:text-[#8ea99e]"
                        x-bind:class="sourceEditorOpen ? 'rotate-180' : ''" aria-hidden="true" />
                </button>

                <div id="project-code-editor-panel-{{ $project->getKey() }}" x-cloak x-show="sourceEditorOpen" x-collapse
                    class="mt-4 border-t border-emerald-950/[0.06] pt-4 dark:border-white/[0.06]">
                    <template x-if="sourceEditorOpen">
                        <div class="module-project-code-field" x-data="moduleProjectCodeEditor($wire.entangle('sourceCode'))">
                            <div class="flex flex-wrap items-end justify-between gap-3">
                                <div>
                                    <label for="project-submission-code-{{ $project->getKey() }}"
                                        class="block text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ __('Code source') }}</label>
                                    <p class="mt-0.5 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                        {{ __('Coloration syntaxique, numéros de ligne et indentation automatique.') }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span id="project-submission-language-label-{{ $project->getKey() }}"
                                        class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Langage') }}</span>
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button type="button" variant="outline" size="sm" icon="code-bracket-square"
                                            icon:trailing="chevron-down"
                                            aria-labelledby="project-submission-language-label-{{ $project->getKey() }}"
                                            class="min-h-10 min-w-36 justify-between border-emerald-950/10 bg-white text-sm font-semibold text-[#0b1f1a] shadow-sm transition hover:border-emerald-600/40 hover:bg-emerald-50/70 focus-visible:ring-2 focus-visible:ring-emerald-500/30 dark:border-white/10 dark:bg-[#0c1815] dark:text-[#e8f2ef] dark:hover:bg-emerald-950/30">
                                            <span x-text="languageLabel"></span>
                                        </flux:button>

                                        <flux:menu class="mt-1 w-56 overflow-hidden border border-emerald-950/10 bg-white/95 p-1 shadow-xl shadow-emerald-950/10 backdrop-blur dark:border-white/10 dark:bg-[#0c1815]/95 dark:shadow-black/30">
                                            <div class="px-3 py-2">
                                                <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Langage source') }}</p>
                                                <p class="mt-0.5 text-xs text-[#71877f] dark:text-[#91a89f]">{{ __('Choisissez la coloration de votre extrait.') }}</p>
                                            </div>
                                            <flux:menu.separator />
                                            @foreach ($submissionCodeLanguages as $language)
                                                <flux:menu.item as="button" type="button"
                                                    x-on:click="selectLanguage('{{ $language['value'] }}')"
                                                    class="gap-2.5 px-2.5 py-2 text-sm">
                                                    <span class="grid size-7 shrink-0 place-items-center border border-emerald-600/15 bg-emerald-500/[0.07] font-mono text-[10px] font-semibold text-emerald-800 dark:text-emerald-300">{{ $language['short'] }}</span>
                                                    <span class="flex-1">{{ $language['label'] }}</span>
                                                    <flux:icon.check x-cloak x-show="mode === '{{ $language['value'] }}'" class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                                </flux:menu.item>
                                            @endforeach
                                        </flux:menu>
                                    </flux:dropdown>
                                </div>
                            </div>

                            <div class="mt-3 overflow-hidden rounded-xs border border-emerald-950/[0.14] bg-[#091511] dark:border-white/[0.12]">
                                <div class="flex items-center justify-between border-b border-white/[0.08] bg-[#06100d] px-3.5 py-2">
                                    <span class="font-mono text-[11px] font-semibold text-emerald-400" x-text="mode.toUpperCase()"></span>
                                    <span class="font-mono text-[11px] tabular-nums text-[#8ea99e]" x-text="`${lineCount} lignes`"></span>
                                </div>
                                <div class="relative min-h-[16rem]">
                                    <div x-cloak x-show="ready" x-ref="editor" wire:ignore
                                        class="submission-code-editor h-[16rem] w-full sm:h-[20rem]"
                                        role="textbox" aria-multiline="true" aria-label="{{ __('Code source à remettre') }}"></div>
                                    <textarea x-show="!ready" id="project-submission-code-{{ $project->getKey() }}"
                                        wire:model.live.debounce.300ms="sourceCode" rows="10" maxlength="100000" spellcheck="false"
                                        class="block min-h-[16rem] w-full resize-y rounded-none border-0 bg-[#091511] px-4 py-3 font-mono text-xs leading-6 text-emerald-50 outline-none placeholder:text-zinc-500 focus:ring-0"
                                        aria-label="{{ __('Code source à remettre') }}"
                                        placeholder="{{ __('Collez le code à examiner…') }}"></textarea>
                                </div>
                            </div>
                            <p x-cloak x-show="error" class="mt-2 text-xs text-amber-700 dark:text-amber-300" role="status">
                                {{ __('L’éditeur enrichi est indisponible. Vous pouvez toujours coller ou écrire votre code dans la zone de texte.') }}
                            </p>
                        </div>
                    </template>
                    <flux:error name="sourceCode" />
                </div>
            </section>

            {{-- Evidence File Upload Dropzone with Preview & Removal --}}
            <div class="rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="project-evidence-{{ $project->getKey() }}"
                        class="text-sm font-semibold text-[#0b1f1a] dark:text-white">
                        {{ __('Captures et fichiers de travail') }}
                    </label>
                    <span class="font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                        {{ $evidenceCount }} / 5 {{ __('fichiers') }}
                    </span>
                </div>

                <label for="project-evidence-{{ $project->getKey() }}"
                    class="mt-2.5 flex cursor-pointer flex-col items-center justify-center rounded-xs border border-dashed border-emerald-950/[0.2] bg-[#f8fbf9] px-4 py-5 text-center transition-colors hover:border-emerald-600/50 dark:border-white/[0.2] dark:bg-[#08120e]">
                    <flux:icon.arrow-up-tray class="size-5 text-emerald-600 dark:text-emerald-400" />
                    <span class="mt-2 text-xs font-semibold text-[#0b1f1a] dark:text-white">
                        {{ __('Cliquez pour sélectionner jusqu’à 5 fichiers') }}
                    </span>
                    <span class="mt-1 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                        {{ __('Images, PDF, Word, Excel, PowerPoint, code et ZIP · 10 Mo maximum par fichier') }}
                    </span>
                    <input id="project-evidence-{{ $project->getKey() }}" type="file" wire:model="evidenceFiles"
                        multiple accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.php,.py,.js,.zip"
                        class="sr-only" />
                </label>

                <div wire:loading wire:target="evidenceFiles" class="mt-2.5 flex items-center gap-2 text-xs font-medium text-emerald-700 dark:text-emerald-400">
                    <flux:icon.arrow-path class="size-3.5 animate-spin" />
                    {{ __('Téléversement des fichiers en cours…') }}
                </div>

                @if ($evidenceCount > 0)
                    <ul class="mt-3 divide-y divide-emerald-950/[0.06] rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] dark:divide-white/[0.06] dark:border-white/[0.08] dark:bg-[#08120e]">
                        @foreach ($evidenceFiles as $fileIndex => $pendingFile)
                            <li wire:key="pending-evidence-{{ $project->getKey() }}-{{ $fileIndex }}"
                                class="flex items-center justify-between gap-3 px-3 py-2 text-xs">
                                <span class="flex min-w-0 items-center gap-2">
                                    <flux:icon.document-check class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    <span class="truncate font-medium text-[#0b1f1a] dark:text-white">{{ $pendingFile->getClientOriginalName() }}</span>
                                    <span class="shrink-0 font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                        {{ number_format($pendingFile->getSize() / 1024, 0) }} Ko
                                    </span>
                                </span>
                                <button type="button" wire:click="removeEvidenceFile({{ $fileIndex }})"
                                    class="shrink-0 rounded-xs px-1.5 py-0.5 text-[11px] font-semibold text-rose-600 hover:bg-rose-500/10 dark:text-rose-400"
                                    aria-label="{{ __('Retirer le fichier') }}">
                                    <flux:icon.x-mark class="size-3.5" />
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <flux:error name="evidenceFiles" />
                <flux:error name="evidenceFiles.*" />
            </div>

            {{-- Notes --}}
            <div class="rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                <flux:textarea id="project-submission-notes-{{ $project->getKey() }}" wire:model="notes" rows="3" maxlength="5000"
                    label="{{ __('Message au formateur (facultatif)') }}"
                    placeholder="{{ __('Présentez vos choix techniques, vos tests effectués ou un point précis à examiner…') }}" />
                <flux:error name="notes" />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                @if ($submission?->status === \App\Models\UserProjectSubmission::STATUS_REJECTED)
                    <p class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                        {{ __('Votre nouvelle version sera archivée dans l’historique.') }}
                    </p>
                @else
                    <p class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                        {{ $deliverableCount > 0 ? __('Prêt à envoyer au formateur.') : __('Ajoutez au moins un lien, du code ou un fichier.') }}
                    </p>
                @endif
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="submit,evidenceFiles"
                    class="rounded-xs">
                    <span wire:loading.remove wire:target="submit">
                        {{ $submission?->status === \App\Models\UserProjectSubmission::STATUS_REJECTED ? __('Envoyer la nouvelle version') : __('Envoyer au formateur') }}
                    </span>
                    <span wire:loading wire:target="submit">{{ __('Envoi en cours…') }}</span>
                </flux:button>
            </div>
        </form>
    @elseif (!auth()->check())
        <p class="mt-4 rounded-xs border border-emerald-950/[0.08] bg-white px-4 py-3 text-xs text-[#4f6d63] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
            <a href="{{ route('login') }}" class="font-semibold text-emerald-700 underline dark:text-emerald-400">{{ __('Connectez-vous') }}</a>
            {{ __('avec un compte vérifié et une inscription validée pour remettre votre projet.') }}
        </p>
    @elseif (!auth()->user()->hasVerifiedEmail())
        <p class="mt-4 rounded-xs border border-emerald-950/[0.08] bg-white px-4 py-3 text-xs text-[#4f6d63] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
            {{ __('Vérifiez votre adresse e-mail pour pouvoir remettre votre projet.') }}
            @if (Route::has('verification.notice'))
                <a href="{{ route('verification.notice') }}" class="font-semibold text-emerald-700 underline dark:text-emerald-400">
                    {{ __('Ouvrir la page de vérification') }}
                </a>
            @endif
        </p>
    @elseif (!$registration)
        <p class="mt-4 rounded-xs border border-emerald-950/[0.08] bg-white px-4 py-3 text-xs text-[#4f6d63] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
            {{ __('Une inscription validée à cette formation est nécessaire pour remettre un projet.') }}
        </p>
    @elseif ($submission?->status === \App\Models\UserProjectSubmission::STATUS_GRADED)
        <p class="mt-4 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
            {{ __('Cette remise est finalisée. Consultez ci-dessus la note et le retour du formateur.') }}
        </p>
    @else
        <p class="mt-4 rounded-xs border border-emerald-950/[0.08] bg-white px-4 py-3 text-xs text-[#4f6d63] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
            {{ __('Terminez le module prérequis pour remettre ce projet.') }}
        </p>
    @endif
</section>
