<?php

use App\Models\RewardCatalogItem;
use App\Models\User;
use App\Services\RewardService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app.sidebar')] #[Title('Points & Récompenses — GauDev Rewards')] class extends Component {
    public string $typeFilter = 'all';

    public bool $onlyAffordable = false;

    public function setTypeFilter(string $type): void
    {
        $allowedTypes = [
            'all',
            RewardCatalogItem::TYPE_FORMATION_ACCESS,
            RewardCatalogItem::TYPE_MODULE_ACCESS,
            RewardCatalogItem::TYPE_PDF_RESOURCE,
            RewardCatalogItem::TYPE_DISCOUNT_COUPON,
            RewardCatalogItem::TYPE_SUBSCRIPTION_DAYS,
        ];

        if (in_array($type, $allowedTypes, true)) {
            $this->typeFilter = $type;
        }
    }

    public function resetCatalogFilters(): void
    {
        $this->typeFilter = 'all';
        $this->onlyAffordable = false;
    }

    #[Computed]
    public function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /**
     * @return array{
     * current_tier: string,
     * current_label: string,
     * next_tier: ?string, next_label: ?string,
     * next_threshold: ?int,
     * points_remaining: int,
     * progress_percent: int}
     */
    #[Computed]
    public function tierSummary(): array
    {
        return app(RewardService::class)->tierProgress($this->user);
    }

    #[Computed]
    public function catalogItems(): Collection
    {
        $query = RewardCatalogItem::query()
            ->available()
            ->with(['formation', 'module.formation']);
        $activeRewardIds = app(RewardService::class)->activeCatalogItemIds($this->user);

        if ($activeRewardIds !== []) {
            $query->whereNotIn('id', $activeRewardIds);
        }

        if ($this->typeFilter !== 'all') {
            $query->where('reward_type', $this->typeFilter);
        }

        if ($this->onlyAffordable) {
            $balance = (int) ($this->user->getAttributes()['reward_points_balance'] ?? 0);
            $query->where('points_cost', '<=', $balance);
        }

        return $query->get();
    }

    #[Computed]
    public function redemptions(): Collection
    {
        return $this->user
            ->rewardRedemptions()
            ->with(['catalogItem.formation', 'grantedCoupon', 'grantedSubscription', 'grantedRegistration.formation', 'grantedModulePurchase.module'])
            ->latest()
            ->take(20)
            ->get();
    }

    #[Computed]
    public function transactions(): Collection
    {
        return $this->user->rewardTransactions()->latest()->take(25)->get();
    }

    public function redeem(string $catalogItemId, RewardService $rewardService): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);

        $item = RewardCatalogItem::query()->findOrFail($catalogItemId);

        try {
            $redemption = $rewardService->redeem($user, $item);
        } catch (ValidationException $exception) {
            Flux::toast(heading: __('Échange impossible'), text: collect($exception->errors())->flatten()->first() ?? __('Solde insuffisant.'), variant: 'warning');

            return;
        }

        unset($this->user, $this->tierSummary, $this->catalogItems, $this->redemptions, $this->transactions);

        Flux::toast(
            heading: __('Récompense débloquée !'),
            text: __('« :title » a été activée sur votre compte (code : :code).', [
                'title' => $item->localized('title'),
                'code' => $redemption->code ?? '—',
            ]),
            variant: 'success',
        );
    }
}; ?>

<flux:main data-no-global-animations
    x-data="{
        copiedCode: null,
        copyRewardCode(code) {
            if (!navigator.clipboard || !code) {
                return;
            }
            navigator.clipboard.writeText(code);
            this.copiedCode = code;
            setTimeout(() => { if (this.copiedCode === code) { this.copiedCode = null; } }, 2000);
        }
    }"
    class="min-h-dvh w-full min-w-0 overflow-x-clip bg-[#f4faf8] px-3 py-5 text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1] sm:px-6 sm:py-8 lg:px-8">
    @php
        $balance = (int) ($this->user->getAttributes()['reward_points_balance'] ?? 0);
        $lifetimePoints = (int) ($this->user->getAttributes()['reward_points_lifetime'] ?? 0);
        $streakDays = (int) ($this->user->getAttributes()['learning_streak_days'] ?? 0);
        $longestStreak = (int) ($this->user->getAttributes()['longest_streak_days'] ?? 0);
        $rewardFilterTabs = [
            'all' => ['label' => __('Tout'), 'icon' => 'squares-2x2'],
            \App\Models\RewardCatalogItem::TYPE_FORMATION_ACCESS => ['label' => __('Formations'), 'icon' => 'academic-cap'],
            \App\Models\RewardCatalogItem::TYPE_MODULE_ACCESS => ['label' => __('Modules'), 'icon' => 'puzzle-piece'],
            \App\Models\RewardCatalogItem::TYPE_PDF_RESOURCE => ['label' => __('PDF'), 'icon' => 'document-text'],
            \App\Models\RewardCatalogItem::TYPE_DISCOUNT_COUPON => ['label' => __('Coupons'), 'icon' => 'ticket'],
            \App\Models\RewardCatalogItem::TYPE_SUBSCRIPTION_DAYS => ['label' => __('Premium'), 'icon' => 'sparkles'],
        ];
    @endphp

    <div class="mx-auto flex w-full min-w-0 max-w-7xl flex-col gap-6 sm:gap-7">
        <header
            class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
            <div class="flex min-w-0 flex-col gap-6">
                <div class="min-w-0 space-y-2.5">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-xs border border-amber-500/25 bg-amber-500/10 px-2.5 py-1 text-[0.7rem] font-semibold uppercase tracking-[0.14em] text-amber-800 dark:border-amber-400/25 dark:text-amber-300">
                        <flux:icon.trophy class="size-3.5" aria-hidden="true" />
                        {{ __('GauDev Rewards') }}
                    </span>
                    <h1
                        class="max-w-5xl break-words text-balance text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">
                        {{ __('Apprenez régulièrement, cumulez des points, débloquez des récompenses') }}
                    </h1>
                    <p class="max-w-2xl text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                        {{ __('Chaque module complété (+100 pts), évaluation réussie (+150 pts), examen final (+250 pts), projet validé (+120 pts) et certificat (+300 pts) alimente votre cagnotte.') }}
                    </p>
                </div>

                <div class="grid w-full min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <x-stat-card :label="__('Solde actuel')" :value="number_format($balance, 0, ',', ' ')" badge="pts" icon="trophy" tone="emerald"
                        :series="[100, 220, 180, 320, max(100, $balance)]" />
                    <x-stat-card :label="__('Série')" :value="$streakDays . 'j'" :badge="__('Record :daysj', ['days' => $longestStreak])" icon="fire" tone="amber"
                        :series="[1, 2, 1, 3, max(1, $streakDays)]" />
                    <x-stat-card :label="__('Niveau')" :value="$this->tierSummary['current_label']" :badge="number_format($lifetimePoints, 0, ',', ' ') . ' total'" icon="sparkles" tone="purple"
                        :series="[1, 2, 4, 3, 5]" />
                </div>
            </div>

            @if ($this->tierSummary['next_label'])
                <div
                    class="mt-6 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-medium text-[#4f6d63] dark:text-[#9cb2a9]">
                        <span class="font-semibold text-[#0b1f1a] dark:text-white">
                            {{ __('Progression vers le palier :tier', ['tier' => $this->tierSummary['next_label']]) }}
                        </span>
                        <span class="tabular-nums">
                            {{ __('Encore :pts pts', ['pts' => number_format($this->tierSummary['points_remaining'], 0, ',', ' ')]) }}
                            ({{ $this->tierSummary['progress_percent'] }}%)
                        </span>
                    </div>
                    <x-progress-bar :value="$this->tierSummary['progress_percent']" :label="__('Progression vers le prochain palier')" height="h-2" radius="rounded-xs" animated class="mt-2" />
                </div>
            @endif
        </header>

        <section class="min-w-0 space-y-5" aria-labelledby="rewards-catalog-title">
            <div class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-4 sm:p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            {{ __('Boutique d’avantages') }}
                        </p>
                        <h2 id="rewards-catalog-title" class="mt-0.5 text-lg font-semibold text-[#0b1f1a] dark:text-white">
                            {{ __('Catalogue de cadeaux & déblocages') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
                            {{ __('Échangez vos points contre des formations payantes, modules, PDF ou bons de réduction.') }}
                        </p>
                    </div>

                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3 py-1.5 text-xs font-medium text-[#173d31] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#d5e7df]">
                        <flux:checkbox wire:model.live="onlyAffordable" />
                        <span>{{ __('Déblocables uniquement') }}</span>
                    </label>
                </div>

                <div class="mt-4 flex flex-nowrap items-center gap-1.5 overflow-x-auto border-t border-emerald-950/[0.06] pb-1 pt-3.5 sm:flex-wrap sm:overflow-visible sm:pb-0 dark:border-white/[0.06]"
                    role="tablist" aria-label="{{ __('Catégories de récompenses') }}">
                    @foreach ($rewardFilterTabs as $key => $tab)
                        <button type="button" role="tab" aria-selected="{{ $typeFilter === $key ? 'true' : 'false' }}"
                            wire:click="setTypeFilter('{{ $key }}')"
                            class="inline-flex h-8 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xs border px-3 text-xs font-semibold transition-colors {{ $typeFilter === $key ? 'border-emerald-600/35 bg-emerald-600 text-white dark:border-emerald-400/35 dark:bg-emerald-500 dark:text-[#05120d]' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#3d5c50] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}">
                            <flux:icon :name="$tab['icon']" class="size-3.5" aria-hidden="true" />
                            <span>{{ $tab['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid min-w-0 gap-4 md:grid-cols-2 2xl:grid-cols-3">
                @forelse ($this->catalogItems as $item)
                    @php
                        $canAfford = $balance >= $item->points_cost;
                        $pct = $item->points_cost > 0 ? min(100, (int) round(($balance / $item->points_cost) * 100)) : 100;
                        $missingPoints = max(0, (int) $item->points_cost - $balance);
                        $rewardIcon = match ($item->reward_type) {
                            \App\Models\RewardCatalogItem::TYPE_FORMATION_ACCESS => 'academic-cap',
                            \App\Models\RewardCatalogItem::TYPE_MODULE_ACCESS => 'puzzle-piece',
                            \App\Models\RewardCatalogItem::TYPE_PDF_RESOURCE => 'document-text',
                            \App\Models\RewardCatalogItem::TYPE_DISCOUNT_COUPON => 'ticket',
                            \App\Models\RewardCatalogItem::TYPE_SUBSCRIPTION_DAYS => 'sparkles',
                            default => 'gift',
                        };
                    @endphp
                    <article wire:key="reward-item-{{ $item->getKey() }}"
                        class="flex min-w-0 flex-col justify-between rounded-sm border bg-white p-4 transition-colors sm:p-5 dark:bg-[#0c1815] {{ $canAfford ? 'border-emerald-600/25 hover:border-emerald-600/45 dark:border-emerald-400/25 dark:hover:border-emerald-400/45' : 'border-emerald-950/[0.08] dark:border-white/[0.08]' }}">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-xs border border-amber-500/25 bg-amber-500/10 text-amber-700 dark:border-amber-400/25 dark:text-amber-300">
                                        <flux:icon :name="$rewardIcon" class="size-4" aria-hidden="true" />
                                    </span>
                                    <flux:badge size="sm" color="amber" class="rounded-xs!">
                                        {{ \App\Models\RewardCatalogItem::typeOptions()[$item->reward_type] ?? $item->reward_type }}
                                    </flux:badge>
                                </div>
                                @if (filled($item->localized('badge_label')))
                                    <flux:badge size="sm" color="emerald" class="rounded-xs!">{{ $item->localized('badge_label') }}</flux:badge>
                                @endif
                            </div>

                            <h3 class="mt-3.5 text-base font-semibold text-[#0b1f1a] dark:text-white">
                                {{ $item->localized('title') }}
                            </h3>

                            @if (filled($item->localized('description')))
                                <p class="mt-1.5 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                                    {{ $item->localized('description') }}
                                </p>
                            @endif

                            @if ($item->formation)
                                <p class="mt-2.5 inline-flex items-center gap-1 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:border-white/[0.06] dark:bg-[#08120e] dark:text-emerald-400">
                                    <flux:icon.academic-cap class="size-3.5 shrink-0" aria-hidden="true" />
                                    {{ $item->formation->localized('title') }}
                                </p>
                            @endif
                        </div>

                        <div class="mt-5 space-y-3 border-t border-emerald-950/[0.06] pt-4 dark:border-white/[0.06]">
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="font-medium {{ $canAfford ? 'text-emerald-700 dark:text-emerald-400' : 'text-[#5c7d71] dark:text-[#8ea99e]' }}">
                                        {{ $canAfford ? __('Prêt à débloquer') : __('Encore :pts pts', ['pts' => number_format($missingPoints, 0, ',', ' ')]) }}
                                    </span>
                                    <span class="font-semibold tabular-nums text-[#0b1f1a] dark:text-white">{{ $pct }}%</span>
                                </div>
                                <x-progress-bar :value="$pct" :label="__('Progression vers le déblocage de :reward', ['reward' => $item->localized('title')])" height="h-1.5" radius="rounded-xs" animated />
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2.5">
                                <span class="shrink-0 whitespace-nowrap text-sm font-bold tabular-nums text-[#0b1f1a] dark:text-white">
                                    {{ number_format($item->points_cost, 0, ',', ' ') }} pts
                                </span>

                                @if ($canAfford)
                                    <flux:button type="button" variant="primary" size="sm" icon="gift" class="rounded-xs!"
                                        x-data
                                        @click="$dispatch('gaudev-confirm', {
                                            componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                            method: 'redeem',
                                            params: [@js((string) $item->getKey())],
                                            kicker: @js(__('GauDev Rewards')),
                                            title: @js(__('Débloquer « :title » ?', ['title' => $item->localized('title')])),
                                            message: @js(__('Vous allez échanger :pts points de votre solde contre cet avantage.', ['pts' => number_format($item->points_cost, 0, ',', ' ')])),
                                            confirmLabel: @js(__('Débloquer maintenant')),
                                            cancelLabel: @js(__('Annuler')),
                                            variant: 'primary'
                                        })">
                                        {{ __('Débloquer') }}
                                    </flux:button>
                                @else
                                    <flux:button type="button" variant="outline" size="sm" :disabled="true" class="rounded-xs!">
                                        {{ __('Points insuffisants') }}
                                    </flux:button>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div
                        class="col-span-full rounded-sm border border-dashed border-emerald-950/[0.14] bg-white p-10 text-center dark:border-white/[0.14] dark:bg-[#0c1815]">
                        <flux:icon.gift class="mx-auto size-8 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <p class="mt-3 text-sm font-medium text-[#0b1f1a] dark:text-white">
                            {{ __('Aucune récompense disponible pour ces critères.') }}
                        </p>
                        @if ($typeFilter !== 'all' || $onlyAffordable)
                            <flux:button type="button" size="sm" variant="outline"
                                wire:click="resetCatalogFilters" class="mt-4 rounded-xs!">
                                {{ __('Tout afficher') }}
                            </flux:button>
                        @endif
                    </div>
                @endforelse
            </div>
        </section>

        <div class="grid min-w-0 gap-6 lg:grid-cols-2">
            <section
                class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-[#0b1f1a] dark:text-white">{{ __('Mes récompenses débloquées') }}</h2>
                    <span class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-0.5 text-xs font-semibold tabular-nums text-[#345448] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                        {{ $this->redemptions->count() }}
                    </span>
                </div>
                <ul class="mt-4 space-y-2.5">
                    @forelse ($this->redemptions as $redemption)
                        @php
                            $rewardExpiresAt = $redemption->grantedCoupon?->expires_at
                                ?? $redemption->grantedSubscription?->ends_at;
                            $rewardIsStillActive = $redemption->status === \App\Models\RewardRedemption::STATUS_FULFILLED
                                && ($rewardExpiresAt === null || $rewardExpiresAt->isFuture());
                        @endphp
                        <li wire:key="redemption-{{ $redemption->getKey() }}"
                            class="flex min-w-0 flex-col gap-3 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 dark:border-white/[0.08] dark:bg-[#08120e] sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="wrap-break-word text-sm font-semibold text-[#0b1f1a] dark:text-white">
                                    {{ $redemption->catalogItem?->localized('title') ?? __('Récompense') }}
                                </p>
                                <p class="mt-0.5 wrap-break-word text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                                    <span class="font-mono">{{ $redemption->code }}</span> ·
                                    {{ number_format($redemption->points_spent, 0, ',', ' ') }} pts ·
                                    {{ $redemption->fulfilled_at?->translatedFormat('d M Y') }}
                                </p>
                                <p class="mt-1 text-xs font-medium {{ $rewardIsStillActive ? 'text-emerald-700 dark:text-emerald-300' : 'text-[#71877f] dark:text-[#8ea99e]' }}">
                                    @if ($rewardIsStillActive && $rewardExpiresAt !== null)
                                        {{ __('Actif jusqu’au :date', ['date' => $rewardExpiresAt->translatedFormat('d M Y')]) }}
                                    @elseif ($rewardIsStillActive)
                                        {{ __('Avantage permanent déjà activé') }}
                                    @else
                                        {{ __('Avantage expiré · vous pouvez choisir une nouvelle récompense') }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                                @if ($redemption->catalogItem?->reward_type === \App\Models\RewardCatalogItem::TYPE_PDF_RESOURCE && $redemption->catalogItem?->formation)
                                    @php
                                        $pdfMedia = $redemption->catalogItem->formation->getFirstMedia('documents');
                                    @endphp
                                    @if ($pdfMedia)
                                        <a href="{{ route('formations.media', [$redemption->catalogItem->formation->slug, $pdfMedia->getKey()]) }}"
                                            target="_blank"
                                            class="inline-flex h-8 items-center gap-1.5 rounded-xs bg-emerald-600 px-3 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                            <flux:icon.document-arrow-down class="size-3.5" />
                                            {{ __('Télécharger PDF') }}
                                        </a>
                                    @endif
                                @elseif ($redemption->grantedCoupon)
                                    <button type="button" @click="copyRewardCode('{{ $redemption->grantedCoupon->code }}')"
                                        class="inline-flex h-8 items-center gap-1.5 rounded-xs border border-emerald-600/30 bg-emerald-500/10 px-2.5 font-mono text-xs font-semibold text-emerald-800 hover:bg-emerald-500/20 dark:border-emerald-400/30 dark:text-emerald-300">
                                        <span>{{ $redemption->grantedCoupon->code }}</span>
                                        <flux:icon.clipboard x-show="copiedCode !== '{{ $redemption->grantedCoupon->code }}'" class="size-3.5" />
                                        <flux:icon.check x-show="copiedCode === '{{ $redemption->grantedCoupon->code }}'" x-cloak class="size-3.5" />
                                    </button>
                                @elseif ($redemption->grantedRegistration?->formation)
                                    <a href="{{ route('formations.learn', $redemption->grantedRegistration->formation->slug) }}"
                                        wire:navigate
                                        class="inline-flex h-8 items-center gap-1 rounded-xs border border-emerald-600/30 bg-white px-2.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-500/10 dark:border-emerald-400/30 dark:bg-[#0c1815] dark:text-emerald-300">
                                        {{ __('Accéder') }} <flux:icon.arrow-up-right class="size-3.5" />
                                    </a>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li
                            class="rounded-sm border border-dashed border-emerald-950/[0.14] p-6 text-center text-xs text-[#5c7d71] dark:border-white/[0.14] dark:text-[#8ea99e]">
                            {{ __('Vous n’avez pas encore échangé de points.') }}
                        </li>
                    @endforelse
                </ul>
            </section>

            <section class="min-w-0 overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white p-4 sm:p-6 dark:border-white/[0.08] dark:bg-[#0c1815]">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="min-w-0 truncate text-base font-semibold text-[#0b1f1a] dark:text-white">{{ __('Historique des points') }}</h2>
                    <span class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-0.5 text-xs font-semibold tabular-nums text-[#345448] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                        {{ $this->transactions->count() }}
                    </span>
                </div>
                <ul class="mt-4 divide-y divide-emerald-950/[0.06] dark:divide-white/[0.06]">
                    @forelse ($this->transactions as $transaction)
                        <li wire:key="reward-tx-{{ $transaction->getKey() }}"
                            class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-[#0b1f1a] dark:text-white">
                                    {{ $transaction->description }}
                                </p>
                                <p class="mt-0.5 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                    {{ $transaction->created_at?->diffForHumans() }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 rounded-xs px-2 py-0.5 text-xs font-bold tabular-nums {{ $transaction->points >= 0 ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'bg-rose-500/10 text-rose-700 dark:text-rose-300' }}">
                                {{ $transaction->points >= 0 ? '+' . $transaction->points : $transaction->points }} pts
                            </span>
                        </li>
                    @empty
                        <li
                            class="rounded-sm border border-dashed border-emerald-950/[0.14] p-6 text-center text-xs text-[#5c7d71] dark:border-white/[0.14] dark:text-[#8ea99e]">
                            {{ __('Complétez un module ou une évaluation pour gagner vos premiers points.') }}
                        </li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</flux:main>
