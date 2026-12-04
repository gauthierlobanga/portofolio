<x-filament-panels::page>
    <div class="space-y-6">
        <header class="flex flex-col gap-5 2xl:flex-row 2xl:items-end 2xl:justify-between">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-[0.2em] text-primary-600 dark:text-primary-400">{{ __('Modèles d’e-mails') }}</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ __('Aperçus des messages envoyés') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-gray-600 dark:text-gray-400">{{ __('Consultez les e-mails déjà définis dans l’application. Les aperçus utilisent uniquement des données d’exemple et n’envoient aucun message.') }}</p>
            </div>

            <div class="inline-flex w-fit max-w-full gap-1 overflow-x-auto rounded-2xl border border-gray-200 bg-white p-1 dark:border-gray-800 dark:bg-gray-900" role="tablist" aria-label="{{ __('Destinataires des e-mails') }}">
                @foreach ($audiences as $key => $label)
                    <button type="button" role="tab" aria-selected="{{ $audience === $key ? 'true' : 'false' }}" wire:click="selectAudience('{{ $key }}')" class="shrink-0 rounded-xl px-4 py-3 text-sm font-semibold transition {{ $audience === $key ? 'bg-primary-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800' }}">{{ $label }}</button>
                @endforeach
            </div>
        </header>

        <div class="grid items-start gap-6 xl:grid-cols-[19rem_minmax(0,1fr)]">
            <aside class="space-y-4">
                <div class="flex items-end justify-between px-1">
                    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">E-mails pour {{ mb_strtolower($audiences[$audience]) }}</h2>
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ count($templates) }} {{ count($templates) === 1 ? 'modèle' : 'modèles' }}</span>
                </div>

                <div class="space-y-3">
                    @foreach ($templates as $key => $template)
                        <button type="button" wire:key="email-template-{{ $key }}" wire:click="selectTemplate('{{ $key }}')" @if ($selectedTemplate === $key) aria-current="true" @endif class="w-full rounded-2xl border p-4 text-left transition {{ $selectedTemplate === $key ? 'border-primary-500 bg-primary-50/70 ring-1 ring-primary-500/20 dark:border-primary-500/70 dark:bg-primary-950/25' : 'border-gray-200 bg-white hover:border-primary-300 dark:border-gray-800 dark:bg-gray-900 dark:hover:border-primary-700' }}">
                            <span class="flex items-start justify-between gap-3">
                                <span class="min-w-0">
                                    <span class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ config('app.name', 'GauDev') }}</span>
                                    <span class="mt-2 block font-semibold text-gray-950 dark:text-white">{{ $template['title'] }}</span>
                                </span>
                                <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400">{{ $loop->iteration }}</span>
                            </span>
                            <span class="mt-2 block text-sm leading-5 text-gray-600 dark:text-gray-400">{{ $template['subject'] }}</span>
                            <span class="mt-3 block text-xs leading-5 text-gray-500 dark:text-gray-400">{{ $template['trigger'] }}</span>
                        </button>
                    @endforeach
                </div>
            </aside>

            <section class="min-w-0 space-y-5" aria-label="{{ __('Aperçu de l’e-mail sélectionné') }}">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900 sm:p-6">
                    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_19rem]">
                        <div class="min-w-0">
                            <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-primary-600 dark:text-primary-400">{{ __('Objet de l’e-mail') }}</p>
                            <h2 class="mt-2 text-xl font-semibold tracking-tight text-gray-950 dark:text-white sm:text-2xl">{{ $selected['subject'] }}</h2>
                            <p class="mt-4 text-sm leading-6 text-gray-600 dark:text-gray-400"><span class="font-semibold text-gray-900 dark:text-gray-200">{{ __('Destinataire :') }}</span> {{ $selected['recipient'] }}</p>
                        </div>
                        <div class="rounded-xl border border-primary-700/15 bg-primary-50/70 p-4 dark:border-primary-400/20 dark:bg-primary-950/20">
                            <p class="font-mono text-xs font-semibold uppercase tracking-[0.16em] text-primary-700 dark:text-primary-400">{{ __('Déclencheur') }}</p>
                            <p class="mt-2 text-sm leading-6 text-gray-800 dark:text-gray-200">{{ $selected['trigger'] }}</p>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-gray-200 pt-4 dark:border-gray-800">
                        <div class="inline-flex gap-1 rounded-xl bg-gray-100 p-1 dark:bg-gray-950" aria-label="{{ __('Format d’aperçu') }}">
                            @foreach (['desktop' => 'Ordinateur', 'mobile' => 'Mobile'] as $key => $label)
                                <button type="button" wire:click="setDevice('{{ $key }}')" aria-pressed="{{ $device === $key ? 'true' : 'false' }}" class="rounded-lg px-3 py-2 text-sm font-medium transition {{ $device === $key ? 'bg-white text-primary-700 shadow-sm dark:bg-gray-800 dark:text-primary-300' : 'text-gray-600 hover:text-gray-950 dark:text-gray-400 dark:hover:text-white' }}">{{ $label }}</button>
                            @endforeach
                        </div>

                        <div class="inline-flex gap-1 rounded-xl bg-gray-100 p-1 dark:bg-gray-950" aria-label="{{ __('Arrière-plan de l’aperçu') }}">
                            @foreach (['light' => 'E-mail clair', 'dark' => 'E-mail sombre'] as $key => $label)
                                <button type="button" wire:click="setAppearance('{{ $key }}')" aria-pressed="{{ $appearance === $key ? 'true' : 'false' }}" class="rounded-lg px-3 py-2 text-sm font-medium transition {{ $appearance === $key ? 'bg-white text-primary-700 shadow-sm dark:bg-gray-800 dark:text-primary-300' : 'text-gray-600 hover:text-gray-950 dark:text-gray-400 dark:hover:text-white' }}">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-gray-200 p-4 transition-colors dark:border-gray-800 sm:p-6 {{ $appearance === 'dark' ? 'bg-[#06100c]' : 'bg-[#edf3f0]' }}">
                    <div class="flex min-h-[50rem] justify-center overflow-auto rounded-xl {{ $appearance === 'dark' ? 'bg-[#0b1712]' : 'bg-[#dfe8e3]' }} p-3 sm:p-6">
                        <iframe title="Aperçu du modèle : {{ $selected['title'] }}" srcdoc="{{ $previewHtml }}" sandbox="" loading="lazy" class="h-[70rem] shrink-0 rounded-xl border border-gray-200 bg-white shadow-xl transition-[width] duration-300 {{ $device === 'mobile' ? 'w-[390px] max-w-full' : 'w-full' }}"></iframe>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-filament-panels::page>
