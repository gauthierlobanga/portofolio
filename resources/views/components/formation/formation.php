<?php

use App\Models\Formation;
use App\Models\FormationCategory;
use App\Settings\AboutSettings;
use App\Support\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'cat', history: true)]
    public ?string $categorySlug = null;

    #[Url(as: 'sort', history: true)]
    public string $sort = 'newest';

    #[Computed]
    public function formations()
    {
        return Formation::query()
            ->with(['category', 'media', 'user.media'])
            ->withCount(['modules as active_modules_count' => fn (Builder $query): Builder => $query->where('is_active', true)])
            ->published()
            ->when(SearchTerm::normalize($this->search) !== '', fn (Builder $query): Builder => SearchTerm::whereLike($query, ['title', 'excerpt', 'subtitle'], $this->search))
            ->when($this->categorySlug, fn (Builder $q): Builder => $q->whereHas('category', fn (Builder $query): Builder => $query->where('slug', $this->categorySlug)))
            ->when($this->sort === 'oldest', fn (Builder $q): Builder => $q->oldest('start_date'))
            ->when($this->sort === 'name-asc', fn (Builder $q): Builder => $q->orderBy('title', 'asc'))
            ->when($this->sort === 'name-desc', fn (Builder $q): Builder => $q->orderBy('title', 'desc'))
            ->when(! in_array($this->sort, ['oldest', 'name-asc', 'name-desc']), fn (Builder $q): Builder => $q->latest('start_date'))
            ->paginate(9);
    }

    #[Computed]
    public function categories()
    {
        return FormationCategory::orderBy('sort_order')->get();
    }

    #[Computed]
    public function about(): AboutSettings
    {
        return app(AboutSettings::class);
    }

    public function clearFilters()
    {
        $this->reset(['search', 'categorySlug', 'sort']);
        $this->resetPage();
    }
};
