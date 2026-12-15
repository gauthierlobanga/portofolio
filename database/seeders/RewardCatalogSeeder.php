<?php

namespace Database\Seeders;

use App\Models\Formation;
use App\Models\RewardCatalogItem;
use Illuminate\Database\Seeder;

class RewardCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ...$this->discountRewards(),
            ...$this->premiumRewards(),
        ];

        foreach ($this->formationRewards() as $reward) {
            $formation = Formation::query()->where('slug', $reward['formation_slug'])->first();

            if (! $formation) {
                $this->command?->warn("Récompense de formation ignorée, cohorte introuvable : {$reward['formation_slug']}.");

                continue;
            }

            unset($reward['formation_slug']);
            $reward['formation_id'] = $formation->getKey();
            $items[] = $reward;
        }

        foreach ($items as $item) {
            $slug = $item['slug'];
            unset($item['slug']);

            RewardCatalogItem::query()->updateOrCreate(
                ['slug' => $slug],
                $item,
            );
        }

        $this->command?->info(sprintf('%d récompenses GauDev Rewards sont disponibles dans le catalogue.', count($items)));
    }

    /**
     * @return list<array{slug: string, title: string, description: string, reward_type: string, points_cost: int, discount_percent: int, badge_label: string|null, is_active: bool, sort_order: int}>
     */
    private function discountRewards(): array
    {
        $tiers = [
            ['slug' => 'coupon-reduction-5', 'percent' => 5, 'points' => 750],
            ['slug' => 'coupon-reduction-8', 'percent' => 8, 'points' => 1200],
            ['slug' => 'coupon-reduction-10', 'percent' => 10, 'points' => 1800],
            ['slug' => 'coupon-reduction-12', 'percent' => 12, 'points' => 2500],
            ['slug' => 'coupon-reduction-15', 'percent' => 15, 'points' => 3500],
            ['slug' => 'coupon-reduction-18', 'percent' => 18, 'points' => 4500],
            ['slug' => 'coupon-reduction-20', 'percent' => 20, 'points' => 6000],
            ['slug' => 'coupon-reduction-22', 'percent' => 22, 'points' => 7500],
            ['slug' => 'coupon-reduction-25', 'percent' => 25, 'points' => 9500],
            ['slug' => 'coupon-reduction-30', 'percent' => 30, 'points' => 12000],
        ];

        return array_map(fn (array $tier, int $index): array => [
            'slug' => $tier['slug'],
            'title' => __('Bon de réduction :percent %', ['percent' => $tier['percent']]),
            'description' => __('Générez un code personnel utilisable une fois sur une inscription éligible. Le code expire 90 jours après son activation.'),
            'reward_type' => RewardCatalogItem::TYPE_DISCOUNT_COUPON,
            'points_cost' => $tier['points'],
            'discount_percent' => $tier['percent'],
            'badge_label' => $tier['percent'] >= 20 ? __('Avantage majeur') : null,
            'is_active' => true,
            'sort_order' => $index + 1,
        ], $tiers, array_keys($tiers));
    }

    /**
     * @return list<array{slug: string, title: string, description: string, reward_type: string, points_cost: int, subscription_days: int, badge_label: string|null, is_active: bool, sort_order: int}>
     */
    private function premiumRewards(): array
    {
        $tiers = [
            ['slug' => 'pass-premium-3-jours', 'days' => 3, 'points' => 2000],
            ['slug' => 'pass-premium-7-jours', 'days' => 7, 'points' => 4000],
            ['slug' => 'pass-premium-14-jours', 'days' => 14, 'points' => 6500],
            ['slug' => 'pass-premium-30-jours', 'days' => 30, 'points' => 12000],
            ['slug' => 'pass-premium-60-jours', 'days' => 60, 'points' => 22000],
        ];

        return array_map(fn (array $tier, int $index): array => [
            'slug' => $tier['slug'],
            'title' => __('Pass Premium :days jours', ['days' => $tier['days']]),
            'description' => __('Prolongez votre accès Premium. Un même pass ne peut pas être réactivé avant la fin de sa période en cours.'),
            'reward_type' => RewardCatalogItem::TYPE_SUBSCRIPTION_DAYS,
            'points_cost' => $tier['points'],
            'subscription_days' => $tier['days'],
            'badge_label' => $tier['days'] >= 30 ? __('Meilleure durée') : null,
            'is_active' => true,
            'sort_order' => 20 + $index,
        ], $tiers, array_keys($tiers));
    }

    /**
     * @return list<array{slug: string, title: string, description: string, reward_type: string, points_cost: int, formation_slug: string, badge_label: string, is_active: bool, sort_order: int}>
     */
    private function formationRewards(): array
    {
        return [
            [
                'slug' => 'acces-presentiel-excel',
                'title' => __('Place offerte · Excel en présentiel'),
                'description' => __('Débloquez l’accès à une cohorte Excel en présentiel à Kinshasa, dans la limite des places disponibles.'),
                'reward_type' => RewardCatalogItem::TYPE_FORMATION_ACCESS,
                'points_cost' => 14000,
                'formation_slug' => 'excel-analyse-automatisation-presentiel-kinshasa',
                'badge_label' => __('Présentiel'),
                'is_active' => true,
                'sort_order' => 30,
            ],
            [
                'slug' => 'acces-presentiel-word',
                'title' => __('Place offerte · Word en présentiel'),
                'description' => __('Débloquez l’accès à une cohorte Word en présentiel à Kinshasa, dans la limite des places disponibles.'),
                'reward_type' => RewardCatalogItem::TYPE_FORMATION_ACCESS,
                'points_cost' => 12000,
                'formation_slug' => 'word-documents-professionnels-presentiel-kinshasa',
                'badge_label' => __('Présentiel'),
                'is_active' => true,
                'sort_order' => 31,
            ],
            [
                'slug' => 'acces-presentiel-laravel',
                'title' => __('Place offerte · Laravel en présentiel'),
                'description' => __('Débloquez l’accès à une cohorte Laravel en présentiel à Kinshasa, dans la limite des places disponibles.'),
                'reward_type' => RewardCatalogItem::TYPE_FORMATION_ACCESS,
                'points_cost' => 30000,
                'formation_slug' => 'laravel-applications-metier-presentiel-kinshasa',
                'badge_label' => __('Parcours intensif'),
                'is_active' => true,
                'sort_order' => 32,
            ],
            [
                'slug' => 'acces-presentiel-filament',
                'title' => __('Place offerte · Filament en présentiel'),
                'description' => __('Débloquez l’accès à une cohorte Filament en présentiel à Kinshasa, dans la limite des places disponibles.'),
                'reward_type' => RewardCatalogItem::TYPE_FORMATION_ACCESS,
                'points_cost' => 26000,
                'formation_slug' => 'filament-backoffice-metier-presentiel-kinshasa',
                'badge_label' => __('Parcours avancé'),
                'is_active' => true,
                'sort_order' => 33,
            ],
            [
                'slug' => 'acces-presentiel-cybersecurite',
                'title' => __('Place offerte · Cybersécurité en présentiel'),
                'description' => __('Débloquez l’accès à une cohorte cybersécurité en présentiel à Kinshasa, dans la limite des places disponibles.'),
                'reward_type' => RewardCatalogItem::TYPE_FORMATION_ACCESS,
                'points_cost' => 28000,
                'formation_slug' => 'cybersecurite-applications-web-presentiel-kinshasa',
                'badge_label' => __('Parcours avancé'),
                'is_active' => true,
                'sort_order' => 34,
            ],
        ];
    }
}
