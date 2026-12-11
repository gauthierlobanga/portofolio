@php
    $authTestimonial = null;
    try {
        $authTestimonial = \App\Models\Testimonial::query()->where('is_active', true)->latest()->first();
    } catch (\Throwable) {
        $authTestimonial = null;
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-[#050d0a] dark:text-zinc-100">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Colonne gauche : Vitrine GauDev Obsidian (Maquettes c66617aa / 00b34fd4) --}}
        <aside class="relative hidden flex-col justify-between overflow-hidden bg-[#06120d] p-10 text-zinc-100 lg:flex xl:p-14">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0">
                <div class="absolute -bottom-32 -right-24 size-[34rem] rounded-full border border-emerald-500/20"></div>
                <div class="absolute -bottom-12 -right-4 size-[22rem] rounded-full border border-emerald-500/15"></div>
                <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_25%_20%,rgba(16,185,129,0.14),transparent_50%)]"></div>
                <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(16,185,129,0.04)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.04)_1px,transparent_1px)] bg-[size:40px_40px]"></div>
            </div>

            <div class="relative z-10">
                <a href="{{ route('home') }}" wire:navigate class="inline-flex items-center gap-3 rounded-xl border border-emerald-500/25 bg-[#0a1c15] px-3 py-2 text-white shadow-sm transition hover:border-emerald-400">
                    <span class="grid size-7 place-items-center rounded-lg bg-zinc-950 font-black text-white">G<span class="text-emerald-400">.</span></span>
                    <span class="text-sm font-bold tracking-tight">{{ config('app.name', 'GauDev') }}</span>
                </a>
            </div>

            <div class="relative z-10 my-auto max-w-md space-y-6 py-10">
                <h2 class="text-balance text-3xl font-extrabold leading-tight tracking-tight text-white xl:text-4xl">
                    {{ $heroHeadline ?? __('Apprenez et maîtrisez le développement moderne.') }}
                </h2>
                <p class="text-sm leading-6 text-zinc-400">
                    {{ $heroDescription ?? __('Accédez à nos formations pratiques Laravel, Livewire & React, suivez votre progression et validez vos certificats officiels.') }}
                </p>

                @if (isset($heroPoints))
                    <ul class="space-y-3 pt-1 text-sm text-zinc-200">
                        {{ $heroPoints }}
                    </ul>
                @else
                    <ul class="space-y-3 pt-1 text-sm text-zinc-200">
                        <li class="flex items-center gap-3">
                            <flux:icon.check class="size-4 shrink-0 text-emerald-400" />
                            <span>{{ __('Progression enregistrée automatiquement') }}</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <flux:icon.check class="size-4 shrink-0 text-emerald-400" />
                            <span>{{ __('Espace Q&R avec formateurs & Assistant GauDev') }}</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <flux:icon.check class="size-4 shrink-0 text-emerald-400" />
                            <span>{{ __('Attestations téléchargeables et vérifiables') }}</span>
                        </li>
                    </ul>
                @endif
            </div>

            <div class="relative z-10 max-w-md rounded-2xl border border-white/10 bg-[#081711]/90 p-5 backdrop-blur">
                @if ($authTestimonial)
                    <p class="text-xs leading-5 text-zinc-300">« {{ \Illuminate\Support\Str::limit(strip_tags((string) $authTestimonial->content), 160) }} »</p>
                    <p class="mt-2.5 text-xs font-medium text-emerald-400/90">
                        {{ $authTestimonial->name }}@if (filled($authTestimonial->company)) · {{ $authTestimonial->company }}@endif
                    </p>
                @else
                    <p class="text-xs leading-5 text-zinc-300">« {{ __('Une plateforme conçue par Gauthier Lobanga pour transformer vos compétences techniques en projets concrets et certifiés.') }} »</p>
                    <p class="mt-2.5 text-xs font-medium text-emerald-400/90">{{ __('Gauthier Lobanga · Fondateur GauDev') }}</p>
                @endif
            </div>
        </aside>

        {{-- Colonne droite : Panneau de formulaire --}}
        <div class="flex min-h-screen min-w-0 flex-col justify-between bg-white px-4 py-5 dark:bg-[#050c09] sm:px-10 sm:py-6 lg:px-14">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <a href="{{ route('home') }}" wire:navigate class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-700 transition hover:text-emerald-600 dark:text-emerald-400 dark:hover:text-emerald-300">
                        <flux:icon.arrow-left class="size-3.5" />
                        <span>{{ __('Retour au site') }}</span>
                    </a>
                    <span class="lg:hidden inline-flex items-center gap-1.5 rounded-lg border border-emerald-500/20 bg-emerald-500/10 px-2 py-0.5 text-[11px] font-bold text-emerald-800 dark:text-emerald-300">
                        G<span class="text-emerald-500">.</span> {{ config('app.name', 'GauDev') }}
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <x-language-switcher />
                    <button type="button" x-data x-on:click="$flux.dark = !$flux.dark"
                        aria-label="{{ __('Changer le thème') }}"
                        class="grid size-9 place-items-center rounded-xl border border-zinc-200 bg-white text-zinc-700 transition hover:border-emerald-500 dark:border-zinc-800 dark:bg-[#0a1611] dark:text-zinc-300">
                        <flux:icon.sun x-show="$flux.dark" class="size-4" />
                        <flux:icon.moon x-show="!$flux.dark" class="size-4" />
                    </button>
                </div>
            </header>

            <main class="mx-auto my-auto w-full max-w-md py-8">
                {{ $slot }}
            </main>

            <footer class="mx-auto w-full max-w-md pt-4 text-center text-xs text-zinc-500 dark:text-zinc-500">
                @include('pages.auth._company-footer')
            </footer>
        </div>
    </div>

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @fluxScripts
</body>

</html>
