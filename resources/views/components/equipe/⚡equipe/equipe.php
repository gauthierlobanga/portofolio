<?php

use App\Models\TeamMember;
use App\Settings\AboutSettings;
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
        $search = trim($this->search);

        return TeamMember::query()
            ->active()
            ->with('media')
            ->when($this->selectedRole !== 'all', fn (Builder $query): Builder => $query->where('role', $this->selectedRole))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(fn (Builder $q): Builder => $q
                    ->where('name', 'like', $like)
                    ->orWhere('role', 'like', $like)
                    ->orWhere('bio', 'like', $like));
            })
            ->orderBy('sort_order')
            ->get();
    }

    #[Computed]
    public function about(): AboutSettings
    {
        return app(AboutSettings::class);
    }
};
