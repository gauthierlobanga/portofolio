@props(['title' => null])

@php
    $authTestimonial = null;

    try {
        $authTestimonial = \App\Models\Testimonial::query()->where('is_active', true)->latest()->first();
    } catch (\Throwable) {
        $authTestimonial = null;
    }
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body
    class="site-theme auth-shell min-h-dvh bg-[#f4faf8] text-[#14231c] antialiased dark:bg-[#06100d] dark:text-zinc-100">
    <div aria-hidden="true"
        class="pointer-events-none fixed inset-0 -z-10 bg-[radial-gradient(ellipse_70%_55%_at_50%_-10%,rgba(16,185,129,0.10),transparent_70%)] dark:bg-[radial-gradient(ellipse_70%_55%_at_50%_-10%,rgba(16,185,129,0.08),transparent_70%)]">
    </div>

    <header class="mx-auto flex w-full max-w-[90rem] items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-10">
        <a href="{{ route('home') }}" wire:navigate aria-label="{{ config('app.name') }} · {{ __('Accueil') }}"
            class="inline-flex min-w-0 items-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
            <x-app-logo variant="navbar" intro="none" class="max-w-40 sm:max-w-48" />
        </a>

        <div class="flex shrink-0 items-center gap-2">
            <span
                class="hidden items-center gap-1.5 rounded-sm border border-[#d7e5dc] bg-white/80 px-3 py-2 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#587068] sm:inline-flex dark:border-white/[0.09] dark:bg-[#0c1913] dark:text-zinc-400">
                <flux:icon.shield-check class="size-3.5 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                {{ __('Espace sécurisé') }}
            </span>
            <x-language-switcher />
            <flux:tooltip content="{{ __('Changer le thème') }}">
                <button type="button" x-data x-on:click="$flux.dark = !$flux.dark"
                    x-bind:aria-label="$flux.dark ? '{{ __('Passer en mode clair') }}' : '{{ __('Passer en mode sombre') }}'"
                    x-bind:aria-pressed="$flux.dark"
                    class="grid size-10 place-items-center rounded-sm border border-[#d7e5dc] bg-white text-[#40594d] transition hover:border-emerald-600/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.09] dark:bg-[#0c1913] dark:text-zinc-200 dark:hover:border-emerald-400/40">
                    <flux:icon.sun x-show="$flux.dark" class="size-4" aria-hidden="true" />
                    <flux:icon.moon x-show="!$flux.dark" class="size-4" aria-hidden="true" />
                </button>
            </flux:tooltip>
        </div>
    </header>

    <main
        class="mx-auto grid w-full max-w-[90rem] gap-4 px-4 pb-8 sm:px-6 lg:min-h-[calc(100dvh-5rem)] lg:grid-cols-[minmax(0,0.92fr)_minmax(30rem,1.08fr)] lg:gap-6 lg:px-10 lg:pb-10">
        <aside
            class="relative hidden min-h-[42rem] flex-col justify-between overflow-hidden rounded-sm border border-[#d7e5dc] bg-[#eaf5ef] p-8 sm:p-10 lg:flex xl:p-14 dark:border-white/[0.08] dark:bg-[#0c1913]">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                <div
                    class="absolute -right-36 -top-36 size-[34rem] rounded-full border border-emerald-700/[0.09] dark:border-emerald-300/[0.08]">
                </div>
                <div
                    class="absolute -right-12 -top-12 size-[22rem] rounded-full border border-emerald-700/[0.08] dark:border-emerald-300/[0.07]">
                </div>
                <div
                    class="absolute inset-x-0 bottom-0 h-64 bg-[linear-gradient(to_top,rgba(16,185,129,0.08),transparent)] dark:bg-[linear-gradient(to_top,rgba(16,185,129,0.07),transparent)]">
                </div>
            </div>

            <div
                class="relative inline-flex w-fit items-center gap-2 rounded-sm border border-emerald-700/15 bg-white/70 px-3 py-2 text-xs font-semibold text-emerald-900 dark:border-emerald-300/15 dark:bg-white/[0.04] dark:text-emerald-200">
                <flux:icon.sparkles class="size-4" aria-hidden="true" />
                {{ __('Communauté d’apprentissage GauDev') }}
            </div>

            <div class="relative z-10 my-auto max-w-xl space-y-7 py-12">
                <div class="space-y-4">
                    <p
                        class="font-mono text-xs font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">
                        {{ __('Apprendre · pratiquer · progresser') }}</p>
                    <h1
                        class="text-balance font-heading text-4xl font-semibold leading-[1.08] tracking-tight text-[#14231c] xl:text-5xl dark:text-white">
                        {{ $heroHeadline ?? __('Apprenez et maîtrisez le développement moderne.') }}
                    </h1>
                    <p class="max-w-lg text-base leading-7 text-[#52675d] dark:text-zinc-300">
                        {{ $heroDescription ?? __('Accédez à nos formations pratiques Laravel, Livewire & React, suivez votre progression et validez vos certificats officiels.') }}
                    </p>
                </div>

                @if (isset($heroPoints))
                    <ul
                        class="space-y-4 border-t border-[#cbded2] pt-6 text-sm text-[#2f493c] dark:border-white/[0.09] dark:text-zinc-200">
                        {{ $heroPoints }}
                    </ul>
                @else
                    <ul
                        class="space-y-4 border-t border-[#cbded2] pt-6 text-sm text-[#2f493c] dark:border-white/[0.09] dark:text-zinc-200">
                        <li class="flex items-center gap-3"><flux:icon.check-circle
                                class="size-5 shrink-0 text-emerald-700 dark:text-emerald-300"
                                aria-hidden="true" /><span>{{ __('Progression enregistrée automatiquement') }}</span>
                        </li>
                        <li class="flex items-center gap-3"><flux:icon.check-circle
                                class="size-5 shrink-0 text-emerald-700 dark:text-emerald-300"
                                aria-hidden="true" /><span>{{ __('Espace Q&R avec formateurs et Assistant GauDev') }}</span>
                        </li>
                        <li class="flex items-center gap-3"><flux:icon.check-circle
                                class="size-5 shrink-0 text-emerald-700 dark:text-emerald-300"
                                aria-hidden="true" /><span>{{ __('Attestations téléchargeables et vérifiables') }}</span>
                        </li>
                    </ul>
                @endif
            </div>

            <figure class="relative max-w-xl border-l-2 border-emerald-600/50 pl-5 dark:border-emerald-400/50">
                @if ($authTestimonial)
                    <blockquote class="text-sm leading-6 text-[#52675d] dark:text-zinc-300">«
                        {{ \Illuminate\Support\Str::limit(strip_tags((string) $authTestimonial->content), 160) }} »
                    </blockquote>
                    <figcaption class="mt-2 text-xs font-semibold text-emerald-800 dark:text-emerald-300">
                        {{ $authTestimonial->name }}@if (filled($authTestimonial->company))
                            · {{ $authTestimonial->company }}
                        @endif
                    </figcaption>
                @else
                    <blockquote class="text-sm leading-6 text-[#52675d] dark:text-zinc-300">«
                        {{ __('Une plateforme conçue pour transformer vos compétences techniques en projets concrets et certifiés.') }}
                        »</blockquote>
                    <figcaption class="mt-2 text-xs font-semibold text-emerald-800 dark:text-emerald-300">
                        {{ __('Gauthier Lobanga · Fondateur GauDev') }}</figcaption>
                @endif
            </figure>
        </aside>

        <section
            class="flex min-w-0 flex-col justify-center rounded-sm border border-[#d7e5dc] bg-white px-5 py-8 shadow-sm shadow-emerald-950/[0.03] sm:px-8 lg:px-10 xl:px-14 dark:border-white/[0.08] dark:bg-[#0c1913]">
            <div class="mx-auto my-auto w-full max-w-md py-2 sm:py-6">
                {{ $slot }}
            </div>

            <footer
                class="mx-auto w-full max-w-md border-t border-[#e4ece7] pt-4 text-center text-xs text-[#718178] dark:border-white/[0.08] dark:text-zinc-500">
                @include('pages.auth._company-footer')
            </footer>
        </section>
    </main>

    @persist('toast')
        <flux:toast.group position="top center">
            <flux:toast class="w-[min(84vw,40rem)]! max-w-[min(84vw,40rem)]! rounded-none!" />
        </flux:toast.group>
    @endpersist

    @fluxScripts
    @livewireScriptConfig
</body>

</html>
