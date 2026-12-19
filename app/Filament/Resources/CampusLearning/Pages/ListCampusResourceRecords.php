<?php

namespace App\Filament\Resources\CampusLearning\Pages;

use App\Filament\Widgets\CampusResourceStatsWidget;
use Filament\Resources\Pages\ListRecords;

abstract class ListCampusResourceRecords extends ListRecords
{
    protected function getHeaderWidgets(): array
    {
        return [
            CampusResourceStatsWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 2;
    }

    /**
     * @return array{totalRecords: int, monthlyRecords: list<int>}
     */
    public function getWidgetData(): array
    {
        $resource = static::getResource();
        $query = $resource::getEloquentQuery();
        $createdAtColumn = $query->getModel()->qualifyColumn('created_at');
        $firstMonth = now()->startOfMonth()->subMonths(5);
        $exclusiveEnd = $firstMonth->copy()->addMonths(6);
        $monthAliases = [];
        $selects = [];
        $bindings = [];

        for ($monthIndex = 0; $monthIndex < 6; $monthIndex++) {
            $monthStart = $firstMonth->copy()->addMonths($monthIndex);
            $monthEnd = $monthStart->copy()->addMonth();
            $monthAlias = "month_{$monthIndex}";

            $monthAliases[] = $monthAlias;
            $selects[] = "SUM(CASE WHEN {$createdAtColumn} >= ? AND {$createdAtColumn} < ? THEN 1 ELSE 0 END) AS {$monthAlias}";
            $bindings[] = $monthStart;
            $bindings[] = $monthEnd;
        }

        $monthlyAggregates = (clone $query)
            ->reorder()
            ->where($createdAtColumn, '>=', $firstMonth)
            ->where($createdAtColumn, '<', $exclusiveEnd)
            ->select([])
            ->selectRaw(implode(', ', $selects), $bindings)
            ->first();

        /** @var list<int> $monthlyRecords */
        $monthlyRecords = array_map(
            static fn (string $monthAlias): int => (int) ($monthlyAggregates?->{$monthAlias} ?? 0),
            $monthAliases,
        );

        return [
            'totalRecords' => (clone $query)->count(),
            'monthlyRecords' => $monthlyRecords,
        ];
    }
}
