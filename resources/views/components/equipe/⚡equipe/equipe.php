<?php

use App\Models\TeamMember;
use App\Settings\AboutSettings;
use App\Support\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $search = '';

    public string $selectedRole = 'all';

    #[Computed]
    public function roles(): Collection
    {
        return TeamMember::query()
            ->active()
            ->whereNotNull('role')
            ->distinct()
            ->orderBy('role')
            ->pluck('role');
    }

    #[Computed]
    public function members()
    {
        $search = SearchTerm::normalize($this->search);

        return TeamMember::query()
            ->active()
            ->with('media')
            ->when($this->selectedRole !== 'all', fn (Builder $query): Builder => $query->where('role', $this->selectedRole))
            ->when($search !== '', fn (Builder $query): Builder => SearchTerm::whereLike($query, ['name', 'role', 'bio'], $search))
            ->orderBy('sort_order')
            ->get();
    }

    #[Computed]
    public function about(): AboutSettings
    {
        return app(AboutSettings::class);
    }
};
