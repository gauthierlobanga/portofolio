@props([
    'align' => 'left',
])

@php
    $emojiCategories = [
        [
            'id' => 'faces',
            'label' => __('Expressions'),
            'icon' => '😀',
            'items' => [
                ['😀', 'sourire heureux content'],
                ['😃', 'sourire joie'],
                ['😄', 'rire joie'],
                ['😁', 'grand sourire'],
                ['😅', 'sourire sueur ouf'],
                ['😂', 'larmes rire lol'],
                ['🤣', 'mdr rire'],
                ['😊', 'timide sourire doux'],
                ['😇', 'ange innocent'],
                ['🙂', 'leger sourire'],
                ['😉', 'clin oeil'],
                ['😌', 'soulage calme'],
                ['😍', 'coeurs yeux amour'],
                ['🥰', 'coeurs amour tendre'],
                ['😘', 'bisou'],
                ['😋', 'miam'],
                ['😛', 'langue'],
                ['😜', 'fou clin oeil'],
                ['🤪', 'fou'],
                ['🤨', 'doute'],
                ['🧐', 'monocle analyse inspecter'],
                ['🤓', 'geek dev lunettes'],
                ['😎', 'cool lunettes soleil'],
                ['🤩', 'etoiles yeux wow'],
                ['🥳', 'fete celebration bravo'],
                ['😏', 'malin'],
                ['😒', 'decu'],
                ['😔', 'triste'],
                ['😟', 'inquiet'],
                ['😕', 'confus'],
                ['🥺', 'suppliant'],
                ['😢', 'larme triste'],
                ['😭', 'pleurer'],
                ['😤', 'determine'],
                ['😠', 'fache'],
                ['🤬', 'colere'],
                ['🤯', 'tete explose mind blown wow'],
                ['😳', 'surpris gene'],
                ['😱', 'peur choc'],
                ['🤔', 'reflexion penser question'],
                ['🤭', 'chut rire'],
                ['🤫', 'secret chut'],
                ['😶', 'sans voix'],
                ['🙄', 'yeux au ciel'],
                ['😴', 'dodo fatigue'],
                ['🤗', 'calin accueil'],
                ['🤠', 'cowboy'],
                ['🫡', 'salut respect'],
            ],
        ],
        [
            'id' => 'gestures',
            'label' => __('Gestes'),
            'icon' => '👍',
            'items' => [
                ['👍', 'pouce ok super valide like'],
                ['👎', 'pouce bas'],
                ['👏', 'bravo applaudir'],
                ['🙌', 'victoire mains'],
                ['🤝', 'accord partenariat merci'],
                ['🙏', 'merci stp prier'],
                ['💪', 'force courage top'],
                ['🦾', 'bionique puissant'],
                ['👌', 'ok parfait'],
                ['🤌', 'precis chef'],
                ['✌️', 'paix victoire'],
                ['🤞', 'croiser doigts chance'],
                ['🤟', 'rock amour'],
                ['🤘', 'metal rock'],
                ['🤙', 'appel cool'],
                ['👈', 'gauche'],
                ['👉', 'droite'],
                ['👆', 'haut'],
                ['👇', 'bas'],
                ['☝️', 'un idee attention'],
                ['👋', 'salut bonjour coucou'],
                ['🫶', 'coeur mains merci'],
                ['✍️', 'ecrire note'],
                ['🧠', 'cerveau idee intelligence'],
            ],
        ],
        [
            'id' => 'tech',
            'label' => __('Tech'),
            'icon' => '🚀',
            'items' => [
                ['💻', 'ordinateur code laptop dev'],
                ['🖥️', 'ecran bureau'],
                ['⌨️', 'clavier'],
                ['🖱️', 'souris'],
                ['📱', 'mobile smartphone'],
                ['⚙️', 'parametres config moteur'],
                ['🛠️', 'outils debug fix'],
                ['🔧', 'cle reparation fix'],
                ['🧰', 'boite outils'],
                ['💡', 'idee astuce solution'],
                ['🔋', 'batterie energie'],
                ['🔌', 'plugin api connexion'],
                ['💾', 'sauvegarde disque'],
                ['📡', 'reseau signal broadcast'],
                ['🔍', 'recherche loupe inspecter'],
                ['🔎', 'loupe'],
                ['📊', 'graphique stats donnees'],
                ['📈', 'croissance hausse'],
                ['📉', 'baisse'],
                ['📅', 'calendrier date'],
                ['📝', 'note doc rediger'],
                ['📁', 'dossier'],
                ['📌', 'epingle pin'],
                ['📍', 'lieu position'],
                ['📎', 'piece jointe lien'],
                ['🔒', 'verrouille securite'],
                ['🔓', 'ouvert'],
                ['🔑', 'cle acces token'],
                ['🚀', 'fusee lancement deploiement'],
                ['⚡', 'eclair rapide livewire vite'],
                ['🔥', 'feu tendance top hot'],
                ['✨', 'magie propre nouveau'],
                ['🏆', 'trophee champion concours'],
                ['🥇', 'premier or'],
                ['🥈', 'deuxieme argent'],
                ['🥉', 'troisieme bronze'],
                ['🎯', 'cible objectif precis'],
                ['🧩', 'puzzle module composant'],
                ['📚', 'livres cours formation'],
                ['🎓', 'diplome certificat'],
                ['🐛', 'bug erreur insecte'],
                ['🧪', 'test pest labo'],
                ['🧱', 'architecture brique'],
                ['🌐', 'web globe internet'],
            ],
        ],
        [
            'id' => 'symbols',
            'label' => __('Réactions'),
            'icon' => '❤️',
            'items' => [
                ['❤️', 'coeur rouge amour'],
                ['🧡', 'coeur orange'],
                ['💛', 'coeur jaune'],
                ['💚', 'coeur vert emeraude gaudev'],
                ['💙', 'coeur bleu'],
                ['💜', 'coeur violet'],
                ['🖤', 'coeur noir'],
                ['🤍', 'coeur blanc'],
                ['❤️‍🔥', 'coeur feu passion'],
                ['💯', '100 parfait top'],
                ['✅', 'valide coche ok resolu'],
                ['☑️', 'coche'],
                ['✔️', 'ok'],
                ['❌', 'erreur non annuler'],
                ['⚠️', 'attention alerte warning'],
                ['❓', 'question aide'],
                ['❗', 'important alerte'],
                ['💬', 'discussion message bulle'],
                ['💭', 'pensee'],
                ['🔔', 'cloche notification'],
                ['🎉', 'fete succes celebration'],
                ['🎊', 'confettis'],
                ['🎁', 'cadeau recompense'],
                ['🌟', 'etoile brillant'],
                ['⭐', 'etoile favori'],
                ['💎', 'diamant qualite'],
                ['🏷️', 'tag etiquette'],
                ['🔗', 'lien url'],
            ],
        ],
    ];
@endphp

<div x-data="{
    open: false,
    search: '',
    activeCategory: 'faces',
    recents: [],
    categories: @js($emojiCategories),
    init() {
        try {
            const stored = localStorage.getItem('gaudev_recent_emojis');
            if (stored) {
                const parsed = JSON.parse(stored);
                if (Array.isArray(parsed)) {
                    this.recents = parsed.slice(0, 16);
                }
            }
        } catch (e) {}
    },
    filteredItems() {
        const q = this.search.trim().toLowerCase();
        if (q !== '') {
            const results = [];
            this.categories.forEach((cat) => {
                cat.items.forEach(([emoji, keywords]) => {
                    if (emoji.includes(q) || keywords.toLowerCase().includes(q)) {
                        results.push(emoji);
                    }
                });
            });
            return results;
        }
        const cat = this.categories.find((c) => c.id === this.activeCategory) || this.categories[0];
        return cat.items.map(([emoji]) => emoji);
    },
    pick(emoji) {
        this.recents = [emoji, ...this.recents.filter((item) => item !== emoji)].slice(0, 16);
        try {
            localStorage.setItem('gaudev_recent_emojis', JSON.stringify(this.recents));
        } catch (e) {}
        this.$dispatch('emoji-selected', { emoji });
        this.open = false;
    }
}" @click.outside="open = false" @keydown.escape.window="open = false"
    class="relative inline-block">
    <button type="button" @click="open = !open" :aria-expanded="open.toString()" title="{{ __('Insérer un émoji') }}"
        class="inline-flex h-7 items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-2 text-xs font-medium text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
        <flux:icon.face-smile class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
        <span>{{ __('Émoji') }}</span>
    </button>

    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute bottom-full z-40 mb-2 w-72 overflow-hidden rounded-sm border border-emerald-950/[0.12] bg-white dark:border-white/[0.12] dark:bg-[#0c1815] {{ $align === 'right' ? 'right-0' : 'left-0' }}">
        <div class="border-b border-emerald-950/[0.08] p-2 dark:border-white/[0.08]">
            <input type="text" x-model="search" placeholder="{{ __('Rechercher un émoji (ex: fusée, code, ok)…') }}"
                class="w-full rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-2.5 py-1.5 text-xs text-[#0b1f1a] placeholder-[#5c7d71] focus:border-emerald-600/50 focus:outline-none dark:border-white/[0.1] dark:bg-[#08120e] dark:text-white dark:placeholder-[#8ea99e]" />
        </div>

        <template x-if="search.trim() === '' && recents.length > 0">
            <div class="border-b border-emerald-950/[0.06] px-2 py-1.5 dark:border-white/[0.06]">
                <p
                    class="mb-1 px-1 text-[10px] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                    {{ __('Récents') }}
                </p>
                <div class="grid grid-cols-8 gap-0.5">
                    <template x-for="emoji in recents.slice(0, 8)" :key="'recent-' + emoji">
                        <button type="button" @click="pick(emoji)"
                            class="grid size-7 place-items-center rounded-xs text-base transition-colors hover:bg-emerald-500/12"
                            x-text="emoji"></button>
                    </template>
                </div>
            </div>
        </template>

        <div x-show="search.trim() === ''"
            class="flex items-center justify-between border-b border-emerald-950/[0.08] bg-[#f8fbf9] px-1.5 py-1 dark:border-white/[0.08] dark:bg-[#08120e]">
            <template x-for="cat in categories" :key="cat.id">
                <button type="button" @click="activeCategory = cat.id" :title="cat.label"
                    :class="activeCategory === cat.id ?
                        'bg-emerald-600/15 text-emerald-800 dark:bg-emerald-400/20 dark:text-emerald-300' :
                        'text-[#5c7d71] hover:bg-black/5 dark:text-[#8ea99e] dark:hover:bg-white/5'"
                    class="flex flex-1 items-center justify-center gap-1 rounded-xs py-1 text-[11px] font-medium transition-colors">
                    <span x-text="cat.icon"></span>
                    <span class="hidden sm:inline" x-text="cat.label"></span>
                </button>
            </template>
        </div>

        <div class="max-h-48 overflow-y-auto p-2">
            <div class="grid grid-cols-8 gap-1">
                <template x-for="(emoji, idx) in filteredItems()" :key="emoji + '-' + idx">
                    <button type="button" @click="pick(emoji)"
                        class="grid size-7 place-items-center rounded-xs text-base transition-transform hover:scale-110 hover:bg-emerald-500/12"
                        x-text="emoji"></button>
                </template>
            </div>
            <p x-show="filteredItems().length === 0"
                class="py-4 text-center text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                {{ __('Aucun émoji trouvé.') }}
            </p>
        </div>
    </div>
</div>
