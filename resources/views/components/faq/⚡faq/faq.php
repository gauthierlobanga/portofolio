<?php

use App\Models\Faq;
use App\Support\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Transition;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    public string $badge = 'Centre d’aide';

    public string $heading = 'Questions fréquentes';

    public string $description = 'Une réponse est peut-être déjà disponible. Recherchez un mot-clé ou ouvrez une question pour en savoir plus.';

    #[Url(as: 'q')]
    public string $search = '';

    #[Transition(skip: true)]
    public function clearSearch(): void
    {
        $this->reset('search');
    }

    public function updatedSearch(string $value): void
    {
        $this->search = SearchTerm::normalize($value);
    }

    #[Computed]
    public function faqs(): Collection
    {
        $search = SearchTerm::normalize($this->search);
        $query = Faq::query()
            ->with('localizedContentTranslations')
            ->active()
            ->ordered();

        if ($search === '') {
            $query->limit(6);
        } else {
            SearchTerm::whereLike($query, ['question', 'answer'], $search);
        }

        return $query->get();
    }
};
