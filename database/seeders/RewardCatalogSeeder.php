<?php

namespace Database\Seeders;

use App\Models\RewardCatalogItem;
use Illuminate\Database\Seeder;

class RewardCatalogSeeder extends Seeder
{
    public function run(): void
    {
        RewardCatalogItem::query()->updateOrCreate(
            ['slug' => 'coupon-reduction-20'],
            [
                'title' => 'Bon de réduction -20 %',
                'description' => 'Générez un code promo personnel utilisable sur n’importe quelle formation, module ou abonnement Premium.',
                'reward_type' => RewardCatalogItem::TYPE_DISCOUNT_COUPON,
                'points_cost' => 250,
                'discount_percent' => 20,
                'badge_label' => 'Populaire',
                'is_active' => true,
                'sort_order' => 1,
            ],
        );

        RewardCatalogItem::query()->updateOrCreate(
            ['slug' => 'pass-premium-14-jours'],
            [
                'title' => 'Pass Premium offert — 14 jours',
                'description' => 'Activez 14 jours d’accès illimité à toutes les formations et modules grâce à vos points de progression.',
                'reward_type' => RewardCatalogItem::TYPE_SUBSCRIPTION_DAYS,
                'points_cost' => 600,
                'subscription_days' => 14,
                'badge_label' => 'Accès total',
                'is_active' => true,
                'sort_order' => 2,
            ],
        );
    }
}
