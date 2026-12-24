<?php

namespace App\Filament\Widgets\Concerns;

use Carbon\CarbonImmutable;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait InteractsWithDashboardFilters
{
    use InteractsWithPageFilters;

    protected function startDate(): ?CarbonImmutable
    {
        return $this->parseFilterDate($this->pageFilters['startDate'] ?? null)?->startOfDay();
    }

    protected function endDate(): ?CarbonImmutable
    {
        return $this->parseFilterDate($this->pageFilters['endDate'] ?? null)?->endOfDay();
    }

    protected function paymentStatusFilter(): ?string
    {
        $status = $this->pageFilters['paymentStatus'] ?? null;

        if (! is_string($status) || $status === '' || $status === 'all') {
            return null;
        }

        return $status;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    protected function applyDateRange(Builder $query, string $column = 'created_at'): Builder
    {
        $start = $this->startDate();
        $end = $this->endDate();

        if ($start !== null) {
            $query->where($column, '>=', $start);
        }

        if ($end !== null) {
            $query->where($column, '<=', $end);
        }

        return $query;
    }

    /**
     * @return list<CarbonImmutable>
     */
    protected function monthsWindow(int $defaultMonths = 6): array
    {
        $start = ($this->startDate() ?? CarbonImmutable::now()->subMonths($defaultMonths - 1))->startOfMonth();
        $end = ($this->endDate() ?? CarbonImmutable::now())->startOfMonth();

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end, $start];
        }

        $months = [];
        $cursor = $start;

        while ($cursor->lessThanOrEqualTo($end) && count($months) < 24) {
            $months[] = $cursor;
            $cursor = $cursor->addMonth();
        }

        return $months;
    }

    protected function parseFilterDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value)) {
            return null;
        }

        $dateValue = trim($value);

        if ($dateValue === '') {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d', $dateValue);

        if ($date === false || $date->format('Y-m-d') !== $dateValue) {
            return null;
        }

        return $date;
    }
}
