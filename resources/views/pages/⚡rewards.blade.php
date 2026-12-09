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

        if ($this->typeFilter !== 'all') {
            $query->where('reward_type', $this->typeFilter);
        }

        return $query->get();
    }

    #[Computed]
    public function redemptions(): Collection
    {
        return $this->user
            ->rewardRedemptions()
            ->with(['catalogItem.formation', 'grantedCoupon', 'grantedRegistration.formation', 'grantedModulePurchase.module'])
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
    class="min-h-dvh w-full min-w-0 overflow-x-clip bg-[#f4faf8] px-3 py-5 dark:bg-[#050d0b] sm:px-6 sm:py-8 lg:px-8">
    <div class="mx-auto flex w-full min-w-0 max-w-7xl flex-col gap-6 sm:gap-8">
        <header
            class="relative min-w-0 overflow-hidden rounded-3xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-16 size-64 rounded-full bg-amber-400/10 blur-3xl"
                aria-hidden="true"></div>

            <div class="flex min-w-0 flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0 space-y-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold uppercase tracking-[0.14em] text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                        <flux:icon.trophy class="size-4" /> {{ __('GauDev Rewards') }}
                    </span>
                    <h1
                        class="wrap-break-word text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">
                        {{ __('Apprenez régulièrement, cumulez des points, débloquez des récompenses') }}
                    </h1>
                    <p class="max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                        {{ __('Chaque module complété (+100 pts), évaluation réussie (+150 pts), examen final (+250 pts), projet validé (+120 pts) et certificat (+300 pts) alimente votre cagnotte.') }}
                    </p>
                </div>

                <div class="grid w-full min-w-0 grid-cols-1 gap-3 sm:grid-cols-3 lg:w-auto lg:min-w-136 lg:shrink-0">
                    <x-stat-card :label="__('Solde actuel')" :value="number_format(
                        (int) ($this->user->getAttributes()['reward_points_balance'] ?? 0),
                        0,
                        ',',
                        ' ',
                    )" badge="pts" icon="trophy" tone="emerald"
                        :series="[
                            100,
                            220,
                            180,
                            320,
                            max(100, (int) ($this->user->getAttributes()['reward_points_balance'] ?? 0)),
                        ]" />
                    <x-stat-card :label="__('Série')" :value="((int) ($this->user->getAttributes()['learning_streak_days'] ?? 0)) . 'j'" :badge="__('Record :daysj', [
                        'days' => (int) ($this->user->getAttributes()['longest_streak_days'] ?? 0),
                    ])" icon="fire" tone="amber"
                        :series="[
                            1,
                            2,
                            1,
                            3,
                            max(1, (int) ($this->user->getAttributes()['learning_streak_days'] ?? 0)),
                        ]" />
                    <x-stat-card :label="__('Niveau')" :value="$this->tierSummary['current_label']" :badge="number_format(
                        (int) ($this->user->getAttributes()['reward_points_lifetime'] ?? 0),
                        0,
                        ',',
                        ' ',
                    ) . ' total'" icon="sparkles" tone="purple"
                        :series="[1, 2, 4, 3, 5]" />
                </div>
            </div>

            @if ($this->tierSummary['next_label'])
                <div
                    class="mt-6 rounded-2xl border border-[#dce9e4] bg-[#f7fbf9] p-4 dark:border-[#203a32] dark:bg-[#091410]">
                    <div class="flex items-center justify-between text-xs font-medium text-zinc-600 dark:text-zinc-400">
                        <span>{{ __('Progression vers le palier :tier', ['tier' => $this->tierSummary['next_label']]) }}</span>
                        <span>{{ __('Encore :pts pts', ['pts' => number_format($this->tierSummary['points_remaining'], 0, ',', ' ')]) }}
                            ({{ $this->tierSummary['progress_percent'] }}%)</span>
                    </div>
                    <div x-data="progressReveal({{ $this->tierSummary['progress_percent'] }})" x-intersect.once="reveal()"
                        class="mt-2 h-2.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                        <div class="h-full rounded-full bg-emerald-600 transition-[width] duration-1000 ease-out motion-reduce:transition-none"
                            x-bind:style="{ width: animatedWidth }"></div>
                    </div>
                </div>
            @endif
        </header>

        <section class="space-y-5" aria-labelledby="rewards-catalog-title">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 id="rewards-catalog-title" class="text-xl font-semibold text-zinc-950 dark:text-white">
                        {{ __('Catalogue de cadeaux & déblocages') }}</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                        {{ __('Échangez vos points contre des formations payantes, modules, PDF ou bons de réduction.') }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    @foreach (['all' => __('Tout'), \App\Models\RewardCatalogItem::TYPE_FORMATION_ACCESS => __('Formations'), \App\Models\RewardCatalogItem::TYPE_MODULE_ACCESS => __('Modules'), \App\Models\RewardCatalogItem::TYPE_PDF_RESOURCE => __('PDF'), \App\Models\RewardCatalogItem::TYPE_DISCOUNT_COUPON => __('Coupons'), \App\Models\RewardCatalogItem::TYPE_SUBSCRIPTION_DAYS => __('Premium')] as $key => $label)
                        <button type="button" wire:click="$set('typeFilter', '{{ $key }}')"
                            class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $typeFilter === $key ? 'bg-emerald-600 text-white' : 'border border-zinc-200 bg-white text-zinc-600 hover:border-emerald-400 dark:border-zinc-800 dark:bg-[#0c1815] dark:text-zinc-300' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($this->catalogItems as $item)
                    @php
                        $balance = (int) ($this->user->getAttributes()['reward_points_balance'] ?? 0);
                        $canAfford = $balance >= $item->points_cost;
                    @endphp
                    <article wire:key="reward-item-{{ $item->getKey() }}"
                        class="flex flex-col justify-between rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <flux:badge size="sm" color="amber">
                                    {{ \App\Models\RewardCatalogItem::typeOptions()[$item->reward_type] ?? $item->reward_type }}
                                </flux:badge>
                @if (filled($item->localized('badge_label')))
                                    <flux:badge size="sm" color="emerald">{{ $item->localized('badge_label') }}</flux:badge>
                                @endif
                            </div>

                            <h3 class="mt-3 text-lg font-semibold text-zinc-950 dark:text-white">{{ $item->localized('title') }}
                            </h3>
                            @if (filled($item->localized('description')))
                                <p class="mt-1.5 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                                    {{ $item->localized('description') }}</p>
                            @endif

                            @if ($item->formation)
                                <p class="mt-2 text-xs font-medium text-emerald-700 dark:text-emerald-400">
                                    {{ __('Formation : :title', ['title' => $item->formation->localized('title')]) }}
                                </p>
                            @endif
                        </div>

                        <div
                            class="mt-5 flex items-center justify-between gap-3 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                            <span class="text-sm font-bold text-zinc-950 dark:text-white">
                                {{ number_format($item->points_cost, 0, ',', ' ') }} pts
                            </span>

                            <flux:button wire:click="redeem('{{ $item->getKey() }}')"
                                variant="{{ $canAfford ? 'primary' : 'outline' }}" size="sm"
                                :disabled="!$canAfford">
                                {{ $canAfford ? __('Débloquer') : __('Points insuffisants') }}
                            </flux:button>
                        </div>
                    </article>
                @empty
                    <div
                        class="col-span-full rounded-2xl border border-dashed border-zinc-300 bg-white p-10 text-center dark:border-zinc-700 dark:bg-[#0c1815]">
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">
                            {{ __('Aucune récompense disponible dans cette catégorie pour le moment.') }}</p>
                    </div>
                @endforelse
            </div>
        </section>

        <div class="grid min-w-0 gap-6 lg:grid-cols-2">
            <section
                class="min-w-0 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6">
                <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Mes récompenses débloquées') }}
                </h2>
                <ul class="mt-4 space-y-3">
                    @forelse ($this->redemptions as $redemption)
                        <li wire:key="redemption-{{ $redemption->getKey() }}"
                            class="flex min-w-0 flex-col gap-3 rounded-xl border border-zinc-200 p-3.5 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="wrap-break-word font-medium text-zinc-950 dark:text-white">
                                    {{ $redemption->catalogItem?->localized('title') ?? __('Récompense') }}</p>
                                <p class="mt-0.5 wrap-break-word text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $redemption->code }} ·
                                    {{ number_format($redemption->points_spent, 0, ',', ' ') }} pts ·
                                    {{ $redemption->fulfilled_at?->translatedFormat('d M Y') }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                                @if (
                                    $redemption->catalogItem?->reward_type === \App\Models\RewardCatalogItem::TYPE_PDF_RESOURCE &&
                                        $redemption->catalogItem?->formation)
                                    @php
                                        $pdfMedia = $redemption->catalogItem->formation->getFirstMedia('documents');
                                    @endphp
                                    @if ($pdfMedia)
                                        <a href="{{ route('formations.media', [$redemption->catalogItem->formation->slug, $pdfMedia->getKey()]) }}"
                                            target="_blank"
                                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                            <flux:icon.document-arrow-down class="size-3.5" />
                                            {{ __('Télécharger PDF') }}
                                        </a>
                                    @endif
                                @elseif ($redemption->grantedCoupon)
                                    <flux:badge color="emerald" size="sm">{{ $redemption->grantedCoupon->code }}
                                    </flux:badge>
                                @elseif ($redemption->grantedRegistration?->formation)
                                    <a href="{{ route('formations.learn', $redemption->grantedRegistration->formation->slug) }}"
                                        wire:navigate
                                        class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                        {{ __('Accéder') }}
                                    </a>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li
                            class="rounded-xl border border-dashed border-zinc-300 p-6 text-center text-sm text-zinc-500 dark:border-zinc-700">
                            {{ __('Vous n’avez pas encore échangé de points.') }}
                        </li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded-2xl border border-[#cfe3dc] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815]">
                <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Historique des points') }}</h2>
                <ul class="mt-4 space-y-2.5">
                    @forelse ($this->transactions as $transaction)
                        <li wire:key="reward-tx-{{ $transaction->getKey() }}"
                            class="flex items-center justify-between gap-3 border-b border-zinc-100 pb-2.5 last:border-0 last:pb-0 dark:border-zinc-800">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">
                                    {{ $transaction->description }}</p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $transaction->created_at?->diffForHumans() }}</p>
                            </div>
                            <span
                                class="shrink-0 text-sm font-bold tabular-nums {{ $transaction->points >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ $transaction->points >= 0 ? '+' . $transaction->points : $transaction->points }} pts
                            </span>
                        </li>
                    @empty
                        <li
                            class="rounded-xl border border-dashed border-zinc-300 p-6 text-center text-sm text-zinc-500 dark:border-zinc-700">
                            {{ __('Complétez un module ou une évaluation pour gagner vos premiers points.') }}
                        </li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</flux:main>
