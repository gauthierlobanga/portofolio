<section
    class="mt-8 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-6"
    aria-labelledby="project-submission-heading-{{ $project->getKey() }}">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h3 id="project-submission-heading-{{ $project->getKey() }}"
                class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Remettre mon projet') }}</h3>
            <p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Remettez un lien, du code source ou des
                fichiers. Le formateur examinera votre travail et vous transmettra sa correction ici et par
                notification.') }}</p>
        </div>
        <span
            class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">{{ $project->points }}
            points maximum</span>
    </div>

    @if ($submission?->status === \App\Models\UserProjectSubmission::STATUS_SUBMITTED)
        <div class="mt-5 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900/60 dark:bg-blue-950/30 dark:text-blue-100"
            role="status">
            Votre projet a été envoyé le {{ $submission->submitted_at?->translatedFormat('j F Y à H:i') }}. Il est en
            attente de correction.
            @if (filled($submission->submission_url))
                <a href="{{ $submission->submission_url }}" target="_blank" rel="noopener noreferrer"
                    class="mt-2 inline-flex font-semibold underline underline-offset-2">{{ __('Ouvrir votre lien') }}</a>
            @endif
            @foreach ($submission->getMedia('evidence')->filter(fn ($media) => (int) $media->getCustomProperty('submission_attempt', 1) === (int) $submission->attempt_number) as $evidence)
                <a href="{{ route('formations.project-evidence', [$submission, $evidence]) }}"
                    class="mt-2 block font-semibold underline underline-offset-2">Télécharger
                    {{ $evidence->file_name }}</a>
            @endforeach
        </div>
    @elseif ($submission?->status === \App\Models\UserProjectSubmission::STATUS_GRADED)
        <div
            class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-900/60 dark:bg-emerald-950/30">
            <p class="text-sm font-semibold text-emerald-950 dark:text-emerald-100">Projet corrigé :
                {{ $submission->grade }} / {{ $project->points }} points</p>
            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-emerald-900 dark:text-emerald-200">
                {{ $submission->feedback }}</p>
            @if (filled($submission->submission_url))
                <a href="{{ $submission->submission_url }}" target="_blank" rel="noopener noreferrer"
                    class="mt-3 inline-flex text-sm font-semibold underline underline-offset-2">{{ __('Revoir votre lien') }}</a>
            @endif
            @foreach ($submission->getMedia('evidence')->filter(fn ($media) => (int) $media->getCustomProperty('submission_attempt', 1) === (int) $submission->attempt_number) as $evidence)
                <a href="{{ route('formations.project-evidence', [$submission, $evidence]) }}"
                    class="mt-3 block text-sm font-semibold underline underline-offset-2">Télécharger
                    {{ $evidence->file_name }}</a>
            @endforeach
            @if (filled($submission->source_code))
                <details class="mt-4 rounded-xl border border-emerald-200 p-3 dark:border-emerald-900">
                    <summary class="cursor-pointer text-sm font-semibold">{{ __('Voir le code source remis') }}</summary>
                    <pre class="mt-3 max-h-96 overflow-auto whitespace-pre-wrap rounded-lg bg-zinc-950 p-4 text-xs text-zinc-100"><code>{{ $submission->source_code }}</code></pre>
                </details>
            @endif
        </div>
    @elseif ($submission?->status === \App\Models\UserProjectSubmission::STATUS_REJECTED)
        <div
            class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/60 dark:bg-amber-950/30">
            <p class="text-sm font-semibold text-amber-950 dark:text-amber-100">{{ __('Quelques ajustements sont nécessaires
                avant validation.') }}</p>
            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-amber-900 dark:text-amber-200">
                {{ $submission->feedback }}</p>
        </div>
    @endif

    @if ($canSubmit)
        <form wire:submit="submit" class="mt-5 grid gap-4">
            <div>
                <label for="project-submission-url-{{ $project->getKey() }}"
                    class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Lien du dépôt, site ou livrable') }}
                    <span class="font-normal text-zinc-500">(facultatif)</span></label>
                <input id="project-submission-url-{{ $project->getKey() }}" type="url" inputmode="url"
                    wire:model="submissionUrl" maxlength="2048"
                    placeholder="{{ __('https://github.com/votre-compte/votre-projet') }}"
                    aria-describedby="project-submission-url-help-{{ $project->getKey() }}"
                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 shadow-sm outline-none transition placeholder:text-zinc-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white dark:placeholder:text-zinc-500" />
                <p id="project-submission-url-help-{{ $project->getKey() }}"
                    class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Un dépôt GitHub/GitLab ou un lien
                    partageable est accepté.') }}</p>
                @error('submissionUrl')
                    <p class="mt-1.5 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="module-project-code-field" x-data="moduleProjectCodeEditor($wire.entangle('sourceCode'))">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <label class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">
                            {{ __('Code source') }}
                            <span class="font-normal text-zinc-500">(facultatif)</span>
                        </label>
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                            {{ __('Coloration syntaxique, numéros de ligne et indentation automatique.') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <label for="project-submission-language-{{ $project->getKey() }}"
                            class="text-xs font-medium text-zinc-600 dark:text-zinc-400">
                            {{ __('Langage') }}
                        </label>
                        <select id="project-submission-language-{{ $project->getKey() }}" x-model="mode"
                            @change="changeMode()"
                            class="min-h-9 rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-xs font-medium text-zinc-800 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                            <option value="php">PHP</option>
                            <option value="javascript">JavaScript</option>
                            <option value="python">Python</option>
                            <option value="html">HTML</option>
                            <option value="css">CSS</option>
                            <option value="json">JSON</option>
                            <option value="sql">SQL</option>
                            <option value="text">Texte brut</option>
                        </select>
                    </div>
                </div>

                <div class="mt-3 overflow-hidden rounded-xl border border-zinc-300 bg-[#262a33] dark:border-zinc-700">
                    <div class="flex items-center justify-between border-b border-[#363b46] bg-[#222630] px-3.5 py-2">
                        <span class="text-[11px] font-medium text-zinc-400" x-text="mode.toUpperCase()"></span>
                        <span class="text-[11px] tabular-nums text-zinc-500" x-text="`${lineCount} lignes`"></span>
                    </div>
                    <div class="relative min-h-[18rem]">
                        <div x-cloak x-show="ready" x-ref="editor" wire:ignore
                            class="submission-code-editor h-[18rem] w-full sm:h-[22rem]"
                            role="textbox" aria-multiline="true" aria-label="{{ __('Code source à remettre') }}"></div>
                        <textarea x-show="!ready" id="project-submission-code-{{ $project->getKey() }}"
                            wire:model="sourceCode" rows="10" maxlength="100000" spellcheck="false"
                            class="block min-h-[18rem] w-full resize-y rounded-none border-0 bg-[#262a33] px-4 py-3 font-mono text-xs leading-6 text-zinc-100 outline-none placeholder:text-zinc-500 focus:ring-0"
                            aria-label="{{ __('Code source à remettre') }}"
                            placeholder="{{ __('Collez le code à examiner…') }}"></textarea>
                    </div>
                </div>
                <p x-cloak x-show="error" class="mt-2 text-xs text-amber-700 dark:text-amber-300" role="status">
                    {{ __('L’éditeur enrichi est indisponible. Vous pouvez toujours coller ou écrire votre code dans la zone de texte.') }}
                </p>
                @error('sourceCode')
                    <p class="mt-1.5 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="project-evidence-{{ $project->getKey() }}"
                    class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Captures et fichiers de travail') }}
                    <span class="font-normal text-zinc-500">(5 maximum)</span></label>
                <input id="project-evidence-{{ $project->getKey() }}" type="file" wire:model="evidenceFiles"
                    multiple accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.php,.py,.js,.zip"
                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white text-sm text-zinc-700 file:mr-4 file:border-0 file:bg-emerald-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-emerald-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300 dark:file:bg-emerald-950/60 dark:file:text-emerald-200" />
                <p class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Images, PDF, Word, Excel, PowerPoint, code et
                    ZIP · 10 Mo par fichier. Les fichiers restent privés.') }}</p>
                @error('evidenceFiles')
                    <p class="mt-1.5 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                @enderror
                @error('evidenceFiles.*')
                    <p class="mt-1.5 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="project-submission-notes-{{ $project->getKey() }}"
                    class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Message au formateur') }} <span
                        class="font-normal text-zinc-500">(facultatif)</span></label>
                <textarea id="project-submission-notes-{{ $project->getKey() }}" wire:model="notes" rows="4" maxlength="5000"
                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 shadow-sm outline-none transition placeholder:text-zinc-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white dark:placeholder:text-zinc-500"
                    placeholder="{{ __('Présentez vos choix ou signalez un point à examiner…') }}"></textarea>
                @error('notes')
                    <p class="mt-1.5 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                @if ($submission?->status === \App\Models\UserProjectSubmission::STATUS_REJECTED)
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Votre nouveau lien remplacera la version
                        précédente.') }}</p>
                @else
                    <span></span>
                @endif
                <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-60 dark:bg-emerald-500 dark:hover:bg-emerald-400">
                    <span wire:loading.remove
                        wire:target="submit">{{ $submission?->status === \App\Models\UserProjectSubmission::STATUS_REJECTED ? 'Envoyer la nouvelle version' : 'Envoyer au formateur' }}</span>
                    <span wire:loading wire:target="submit">{{ __('Envoi en cours…') }}</span>
                </button>
            </div>
        </form>
    @elseif (!auth()->check())
        <p class="mt-5 rounded-xl bg-zinc-50 px-4 py-3 text-sm text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
            <a href="{{ route('login') }}"
                class="font-semibold text-emerald-700 underline underline-offset-2 dark:text-emerald-300">{{ __('Connectez-vous') }}</a>
            {{ __('avec un compte vérifié et une inscription validée pour remettre votre projet.') }}
        </p>
    @elseif (!auth()->user()->hasVerifiedEmail())
        <p class="mt-5 rounded-xl bg-zinc-50 px-4 py-3 text-sm text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
            Vérifiez votre adresse e-mail pour pouvoir remettre votre projet.
            @if (Route::has('verification.notice'))
                <a href="{{ route('verification.notice') }}"
                    class="font-semibold text-emerald-700 underline underline-offset-2 dark:text-emerald-300">{{ __('Ouvrir la
                    page de vérification') }}</a>
            @endif
        </p>
    @elseif (!$registration)
        <p class="mt-5 rounded-xl bg-zinc-50 px-4 py-3 text-sm text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ __('Une
            inscription validée à cette formation est nécessaire pour remettre un projet. Consultez les options
            d’inscription sur cette page.') }}</p>
    @elseif ($submission?->status === \App\Models\UserProjectSubmission::STATUS_GRADED)
        <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Cette remise est finalisée. Consultez ci-dessus la note
            et le retour du formateur.') }}</p>
    @else
        <p class="mt-5 rounded-xl bg-zinc-50 px-4 py-3 text-sm text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
            {{ __('Terminez le module prérequis pour remettre ce projet.') }}</p>
    @endif
</section>
