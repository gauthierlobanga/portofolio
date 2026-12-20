<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Filament\Forms\Components\PhoneInput;
use App\Services\PhoneInputService;
use App\Settings\AboutSettings;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Propaganistas\LaravelPhone\Rules\Phone;
use UnitEnum;

class ManageAboutPage extends SettingsPage
{
    protected static string $settings = AboutSettings::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Settings;

    protected static ?string $navigationLabel = 'Page À propos';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedInformationCircle;

    protected static ?string $slug = 'about-page';

    protected static ?int $navigationSort = 2;

    /**
     * Anciennes images.
     */
    protected ?string $oldHeroImage = null;

    protected ?string $oldAboutImage = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->oldHeroImage = $data['hero_image_url'] ?? null;
        $this->oldAboutImage = $data['about_image_url'] ?? null;

        if (empty($data['impact_content'] ?? [])) {
            $data['impact_content'] = [[
                'impact_heading' => $data['impact_heading'] ?? null,
                'impact_subtitle' => $data['impact_subtitle'] ?? null,
                'impact_description' => $data['impact_description'] ?? null,
                'impact_highlight_heading' => $data['impact_highlight_heading'] ?? null,
                'impact_highlight_text' => $data['impact_highlight_text'] ?? null,
                'impact_highlight_cta_label' => $data['impact_highlight_cta_label'] ?? null,
                'impact_highlight_cta_url' => $data['impact_highlight_cta_url'] ?? null,
            ]];
        }

        $data['about_blocks'] = collect(AboutSettings::normalizeBlocks($data['about_blocks'] ?? []))
            ->map(fn ($item) => ['type' => 'content', 'data' => $item])
            ->toArray();

        $data['vision_blocks'] = collect(AboutSettings::normalizeBlocks($data['vision_blocks'] ?? []))
            ->map(fn ($item) => ['type' => 'content', 'data' => $item])
            ->toArray();

        $data['mission_blocks'] = collect(AboutSettings::normalizeBlocks($data['mission_blocks'] ?? []))
            ->map(fn ($item) => ['type' => 'content', 'data' => $item])
            ->toArray();

        // Map legacy single fields into the new Builder-backed blocks for compatibility.
        if (empty($data['about_blocks']) && isset($data['about_text'])) {
            $data['about_blocks'] = [[
                'type' => 'content',
                'data' => [
                    'title' => $data['about_title'] ?? null,
                    'description' => $data['about_text'],
                    'image_url' => $data['about_image_url'] ?? null,
                ],
            ]];
        }

        if (empty($data['vision_blocks']) && isset($data['vision_text'])) {
            $data['vision_blocks'] = [[
                'type' => 'content',
                'data' => [
                    'title' => $data['vision_title'] ?? null,
                    'description' => $data['vision_text'],
                    'image_url' => $data['about_image_url'] ?? null,
                ],
            ]];
        }

        if (empty($data['mission_blocks']) && isset($data['mission_text'])) {
            $data['mission_blocks'] = [[
                'type' => 'content',
                'data' => [
                    'title' => $data['mission_title'] ?? null,
                    'description' => $data['mission_text'],
                    'image_url' => $data['about_image_url'] ?? null,
                ],
            ]];
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Gestion des images
        if ($this->oldHeroImage && $this->oldHeroImage !== ($data['hero_image_url'] ?? null)) {
            Storage::disk('public')->delete($this->oldHeroImage);
        }

        if ($this->oldAboutImage && $this->oldAboutImage !== ($data['about_image_url'] ?? null)) {
            Storage::disk('public')->delete($this->oldAboutImage);
        }

        // Garantir la présence des clés
        $data['impact_content'] = $data['impact_content'] ?? [];
        $data['impact_stats'] = $data['impact_stats'] ?? [];

        // Récupérer les paramètres actuels pour les valeurs par défaut
        $settings = app(AboutSettings::class);

        $defaults = [
            'hero_title' => $settings->hero_title,
            'hero_subtitle' => $settings->hero_subtitle,
            'hero_badge' => $settings->hero_badge,
            'about_technologies_label' => $settings->about_technologies_label,
            'about_technologies' => $settings->about_technologies,
            'about_text' => $settings->about_text,
            'vision_text' => $settings->vision_text,
            'mission_text' => $settings->mission_text,
            'impact_heading' => $settings->impact_heading,
            'impact_subtitle' => $settings->impact_subtitle,
            'impact_description' => $settings->impact_description,
            'impact_highlight_heading' => $settings->impact_highlight_heading,
            'impact_highlight_text' => $settings->impact_highlight_text,
            'impact_highlight_cta_label' => $settings->impact_highlight_cta_label,
            'impact_highlight_cta_url' => $settings->impact_highlight_cta_url,
            'impact_content' => $settings->impact_content,
            'impact_stats' => $settings->impact_stats,

            'about_blocks' => $settings->about_blocks,
            'vision_blocks' => $settings->vision_blocks,
            'mission_blocks' => $settings->mission_blocks,

            'hero_image_url' => $settings->hero_image_url,
            'about_image_url' => $settings->about_image_url,
            'contact_email' => $settings->contact_email ?? null,
            'contact_phone' => $settings->contact_phone ?? null,
            'address' => $settings->address ?? null,
        ];

        // Fusionner les valeurs manquantes (ne pas écraser les valeurs soumises)
        foreach ($defaults as $key => $value) {
            if (! array_key_exists($key, $data) || $data[$key] === null) {
                $data[$key] = $value;
            }
        }

        // Ensure all declared settings properties are present in the payload before saving.
        // This avoids Spatie\LaravelSettings MissingSettings exceptions when saving a subset.
        try {
            $reflectedKeys = $settings->settingsConfig()->getReflectedProperties()->keys()->toArray();
            foreach ($reflectedKeys as $prop) {
                if (! array_key_exists($prop, $data)) {
                    // Prefer submitted value, otherwise use current settings value or null
                    $data[$prop] = $settings->{$prop} ?? null;
                }
            }
        } catch (\Throwable $e) {
        }

        return $data;
    }

    // ── Formulaire ─────────────────────────────────────────
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columnSpanFull()
                    ->schema([
                        // ══════════════════════════════════════════
                        // SECTION HERO (page d'accueil / À propos)
                        // ══════════════════════════════════════════
                        Section::make('Hero — Page d\'accueil')
                            ->icon('heroicon-o-home')
                            ->collapsible()
                            ->schema([
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('hero_badge')
                                            ->label('Badge hero')
                                            ->maxLength(100)
                                            ->placeholder(__('ex. Portfolio 2024 · Disponible'))
                                            ->helperText(__('Petit libellé affiché au-dessus du titre principal (pastille, statut, année…).')),
                                        TextInput::make('author_home')
                                            ->label('Titre / Nom affiché (accueil)')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Jean Dupont'))
                                            ->helperText(__('Nom ou titre principal affiché en gros sur la page d’accueil.')),
                                    ]),
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('hero_title')
                                            ->label('Titre principal')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Développeur Full-Stack & Formateur'))
                                            ->helperText(__('Phrase d’accroche principale de la page d’accueil.')),
                                        TextInput::make('hero_subtitle')
                                            ->label('Sous‑titre')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Je conçois des applications web modernes et performantes.'))
                                            ->helperText(__('Courte description sous le titre principal (une phrase).')),
                                    ]),
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        FileUpload::make('hero_image_url')
                                            ->label('Image hero')
                                            ->image()
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->imageEditor()
                                            ->disk('public')
                                            ->directory('about')
                                            ->visibility('public')
                                            ->moveFiles()
                                            ->maxSize(5120)
                                            ->helperText(__('Image principale affichée à côté du titre hero (format paysage recommandé).')),
                                        FileUpload::make('about_image_url')
                                            ->label('Image secondaire (À propos)')
                                            ->image()
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->imageEditor()
                                            ->disk('public')
                                            ->directory('about')
                                            ->visibility('public')
                                            ->moveFiles()
                                            ->maxSize(5120)
                                            ->helperText(__('Image d’illustration utilisée dans la section À propos.')),
                                    ]),
                            ]),

                        // ══════════════════════════════════════════
                        // SECTION À PROPOS (blocs de contenu)
                        // ══════════════════════════════════════════
                        Section::make('À Propos — Contenu')
                            ->icon('heroicon-o-document-text')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Section::make('Technologies du hero')
                                    ->description('Gérez le libellé et les logos affichés dans le hero de la page À propos.')
                                    ->icon('heroicon-o-code-bracket')
                                    ->schema([
                                        TextInput::make('about_technologies_label')
                                            ->label('Libellé')
                                            ->required()
                                            ->maxLength(80)
                                            ->placeholder('Technologies'),
                                        Repeater::make('about_technologies')
                                            ->label('Technologies')
                                            ->addActionLabel('Ajouter une technologie')
                                            ->reorderableWithDragAndDrop()
                                            ->reorderableWithButtons()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                                            ->schema([
                                                TextInput::make('name')
                                                    ->label('Nom de la technologie')
                                                    ->required()
                                                    ->maxLength(80)
                                                    ->placeholder('ex. Laravel'),
                                                FileUpload::make('logo_file')
                                                    ->label('Logo')
                                                    ->image()
                                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                                    ->disk('public')
                                                    ->directory('about/technologies')
                                                    ->visibility('public')
                                                    ->maxSize(2048)
                                                    ->helperText('PNG, JPG ou WebP. Le fichier importé prend la priorité sur l’URL.'),
                                                TextInput::make('logo_url')
                                                    ->label('URL du logo (facultatif)')
                                                    ->url()
                                                    ->maxLength(2048)
                                                    ->placeholder('https://cdn.simpleicons.org/...')
                                                    ->helperText('Utilisez une URL si vous ne souhaitez pas importer le logo.'),
                                            ])
                                            ->columns(2)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),

                                TextInput::make('auteur_about')
                                    ->label('Auteur page À propos')
                                    ->maxLength(255)
                                    ->placeholder(__('ex. Jean Dupont'))
                                    ->helperText(__('Nom de l’auteur affiché sur la page À propos (facultatif).')),

                                Builder::make('about_blocks')
                                    ->label('Blocs À propos')
                                    ->addActionLabel('Ajouter un bloc')
                                    ->blockNumbers(false)
                                    ->blockLabels(true)
                                    ->blockIcons(false)
                                    ->blocks([$this->contentBlock('about')])
                                    ->columnSpanFull()
                                    ->helperText(__('Chaque bloc représente un paragraphe avec titre, texte enrichi et image optionnelle.')),

                                Builder::make('vision_blocks')
                                    ->label('Blocs Vision')
                                    ->addActionLabel('Ajouter un bloc')
                                    ->blockNumbers(false)
                                    ->blockLabels(true)
                                    ->blockIcons(false)
                                    ->blocks([$this->contentBlock('vision')])
                                    ->columnSpanFull()
                                    ->helperText(__('Blocs décrivant la vision (affichés dans la section Vision de la page À propos).')),

                                Builder::make('mission_blocks')
                                    ->label('Blocs Mission')
                                    ->addActionLabel('Ajouter un bloc')
                                    ->blockNumbers(false)
                                    ->blockLabels(true)
                                    ->blockIcons(false)
                                    ->blocks([$this->contentBlock('mission')])
                                    ->columnSpanFull()
                                    ->helperText(__('Blocs décrivant la mission (affichés dans la section Mission de la page À propos).')),
                            ]),

                        // ══════════════════════════════════════════
                        // SECTION SERVICES
                        // ══════════════════════════════════════════
                        Section::make('Services')
                            ->icon('heroicon-o-wrench-screwdriver')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('service_title')
                                            ->label('Titre section Services')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Vos idées web, du concept à la mise en ligne.'))
                                            ->helperText(__('Titre affiché en haut de la section Services.')),
                                        TextInput::make('service_subtitle')
                                            ->label('Sous-titre section Services')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Sites web, applications et accompagnement technique adaptés à vos objectifs.'))
                                            ->helperText(__('Phrase d’introduction sous le titre Services.')),
                                    ]),
                            ]),

                        // ══════════════════════════════════════════
                        // SECTION COMPÉTENCES
                        // ══════════════════════════════════════════
                        Section::make('Compétences')
                            ->icon('heroicon-o-light-bulb')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Group::make()
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('skill_badge')
                                            ->label('Badge section Compétences')
                                            ->maxLength(100)
                                            ->placeholder(__('ex. Expertise'))
                                            ->helperText(__('Petit libellé affiché au-dessus du titre Compétences.')),
                                        TextInput::make('skill_title')
                                            ->label('Titre section Compétences')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Mes compétences'))
                                            ->helperText(__('Titre de la section Compétences.')),
                                        TextInput::make('skill_subtitle')
                                            ->label('Sous-titre section Compétences')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Technologies et outils que je maîtrise.'))
                                            ->helperText(__('Phrase d’introduction sous le titre Compétences.')),
                                    ]),
                            ]),

                        // ══════════════════════════════════════════
                        // SECTION PROJETS
                        // ══════════════════════════════════════════
                        Section::make('Projets')
                            ->icon('heroicon-o-rectangle-stack')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Group::make()
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('project_hero_badge')
                                            ->label('Badge')
                                            ->maxLength(100)
                                            ->placeholder(__('ex. Projets GauDev'))
                                            ->helperText(__('Badge affiché dans le hero de la page Projets.')),
                                        TextInput::make('project_hero_title')
                                            ->label('Titre hero')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Des projets qui donnent vie aux idées.'))
                                            ->helperText(__('Titre principal de la page Projets.')),
                                        TextInput::make('project_hero_subtitle')
                                            ->label('Sous-titre hero')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Découvrez les projets web créés par la communauté GauDev.'))
                                            ->helperText(__('Phrase d’accroche sous le titre Projets.')),
                                    ]),
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('project_content_title')
                                            ->label('Titre du contenu')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Découvrez mes réalisations'))
                                            ->helperText(__('Titre affiché au-dessus de la grille de projets.')),
                                        TextInput::make('project_content_subtitle')
                                            ->label('Sous-titre du contenu')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Des projets web, mobile et open source.'))
                                            ->helperText(__('Sous-titre accompagnant la grille de projets.')),
                                    ]),
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('project_banner_title')
                                            ->label('Titre bannière')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Un projet en tête ?'))
                                            ->helperText(__('Titre de la bannière d’appel à l’action en bas de page.')),
                                        TextInput::make('project_banner_subtitle')
                                            ->label('Sous-titre bannière')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Discutons de votre prochain projet.'))
                                            ->helperText(__('Sous-titre de la bannière d’appel à l’action.')),
                                    ]),
                            ]),

                        // ══════════════════════════════════════════
                        // SECTION BLOG / POSTS
                        // ══════════════════════════════════════════
                        Section::make('Blog / Posts')
                            ->icon('heroicon-o-newspaper')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Group::make()
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('blog_hero_badge')
                                            ->label('Badge')
                                            ->maxLength(100)
                                            ->placeholder(__('ex. Blog GauDev'))
                                            ->helperText(__('Badge affiché dans le hero de la page Blog.')),
                                        TextInput::make('blog_hero_title')
                                            ->label('Titre hero')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Apprenez, explorez, construisez.'))
                                            ->helperText(__('Titre principal de la page Blog.')),
                                        TextInput::make('blog_hero_subtitle')
                                            ->label('Sous-titre hero')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Tutoriels et actualités pour progresser en développement web.'))
                                            ->helperText(__('Phrase d’accroche sous le titre Blog.')),
                                    ]),
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('blog_content_title')
                                            ->label('Titre du contenu')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Derniers articles'))
                                            ->helperText(__('Titre affiché au-dessus de la liste des articles.')),
                                        TextInput::make('blog_content_subtitle')
                                            ->label('Sous-titre du contenu')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Mes publications les plus récentes.'))
                                            ->helperText(__('Sous-titre accompagnant la liste des articles.')),
                                    ]),
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('blog_banner_title')
                                            ->label('Titre bannière')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Ne manquez aucun article'))
                                            ->helperText(__('Titre de la bannière d’appel à l’action en bas de page Blog.')),
                                        TextInput::make('blog_banner_subtitle')
                                            ->label('Sous-titre bannière')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Abonnez-vous à la newsletter.'))
                                            ->helperText(__('Sous-titre de la bannière Blog.')),
                                    ]),
                            ]),

                        // ══════════════════════════════════════════
                        // SECTION FORMATIONS
                        // ══════════════════════════════════════════
                        Section::make('Formations')
                            ->icon('heroicon-o-academic-cap')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('formation_title')
                                            ->label('Titre section Formations')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Formations'))
                                            ->helperText(__('Titre principal de la section Formations.')),
                                        TextInput::make('formation_subtitle')
                                            ->label('Sous-titre section Formations')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Apprenez à coder avec des experts.'))
                                            ->helperText(__('Phrase d’introduction sous le titre Formations.')),
                                    ]),
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('formation_banner_title')
                                            ->label('Titre du hero')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Apprenez à créer avec le numérique.'))
                                            ->helperText(__('Titre principal du hero de la page Formations.')),
                                        TextInput::make('formation_banner_subtitle')
                                            ->label('Sous-titre du hero')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Progressez avec des parcours pratiques en développement web.'))
                                            ->helperText(__('Phrase d’accroche sous le titre de la page Formations.')),
                                    ]),
                            ]),

                        // ══════════════════════════════════════════
                        // SECTION ÉQUIPE / TÉMOIGNAGES
                        // ══════════════════════════════════════════
                        Section::make('Équipe / Témoignages')
                            ->icon('heroicon-o-users')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('team_title')
                                            ->label('Titre section Équipe')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Notre équipe'))
                                            ->helperText(__('Titre principal de la section Équipe.')),
                                        TextInput::make('team_subtitle')
                                            ->label('Sous-titre section Équipe')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Des passionnés à votre service.'))
                                            ->helperText(__('Phrase d’introduction sous le titre Équipe.')),
                                    ]),
                            ]),

                        // ══════════════════════════════════════════
                        // SECTION PARTENAIRES
                        // ══════════════════════════════════════════
                        Section::make('Partenaires')
                            ->icon('heroicon-o-building-office')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('partner_title')
                                            ->label('Titre section Partenaires')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Nos partenaires'))
                                            ->helperText(__('Titre principal de la section Partenaires.')),
                                        TextInput::make('partner_subtitle')
                                            ->label('Sous-titre section Partenaires')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Ils nous font confiance.'))
                                            ->helperText(__('Phrase d’introduction sous le titre Partenaires.')),
                                    ]),
                            ]),

                        // ══════════════════════════════════════════
                        // SECTION IMPACT
                        // ══════════════════════════════════════════
                        Section::make('Impact')
                            ->icon('heroicon-o-chart-bar')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Repeater::make('impact_content')
                                    ->label('Bloc impact principal')
                                    ->columns(1)
                                    ->collapsible()
                                    ->itemLabel(fn (?array $state): string => $state['impact_heading'] ?? 'Impact')
                                    ->schema([
                                        TextInput::make('impact_heading')
                                            ->label('Titre de la section impact')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Notre impact'))
                                            ->helperText(__('Titre affiché dans la section Impact.')),
                                        TextInput::make('impact_subtitle')
                                            ->label('Sous-titre')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Des chiffres qui parlent d’eux-mêmes.'))
                                            ->helperText(__('Phrase d’introduction sous le titre Impact.')),
                                        RichEditor::make('impact_description')
                                            ->label('Description détaillée')
                                            ->columnSpanFull()
                                            ->json()
                                            ->customTextColors(true)
                                            ->resizableImages(true)
                                            ->uploadingFileMessage(__('Téléversement en cours...'))
                                            ->preventFileAttachmentPathTampering(true)
                                            ->textColors($this->richEditorTextColors())
                                            ->customTextColors()
                                            ->helperText(__('Description complète de la section Impact (mise en forme enrichie).')),
                                        TextInput::make('impact_highlight_heading')
                                            ->label('Titre du bloc secondaire')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. Ensemble, allons plus loin'))
                                            ->helperText(__('Titre du bloc d’appel à l’action à droite de l’impact.')),
                                        RichEditor::make('impact_highlight_text')
                                            ->label('Texte du bloc secondaire')
                                            ->columnSpanFull()
                                            ->json()
                                            ->customTextColors(true)
                                            ->resizableImages(true)
                                            ->uploadingFileMessage(__('Téléversement en cours...'))
                                            ->preventFileAttachmentPathTampering(true)
                                            ->toolbarButtons($this->richEditorToolbarButtons())
                                            ->floatingToolbars($this->richEditorFloatingToolbars())
                                            ->textColors($this->richEditorTextColors())
                                            ->customTextColors()
                                            ->helperText(__('Texte du bloc d’appel à l’action.')),
                                        TextInput::make('impact_highlight_cta_label')
                                            ->label('Libellé du bouton')
                                            ->maxLength(100)
                                            ->placeholder(__('ex. Nous contacter'))
                                            ->helperText(__('Texte affiché sur le bouton d’appel à l’action.')),
                                        TextInput::make('impact_highlight_cta_url')
                                            ->label('URL du bouton')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. /contact ou https://exemple.com'))
                                            ->helperText(__('Lien cible du bouton (chemin relatif ou URL absolue).')),
                                    ])
                                    ->defaultItems(1)
                                    ->minItems(1)
                                    ->maxItems(1)
                                    ->columnSpanFull(),

                                Builder::make('impact_stats')
                                    ->label('Cartes d\'impact')
                                    ->addActionLabel('Ajouter une carte d\'impact')
                                    ->addActionAlignment(Alignment::Start)
                                    ->blockNumbers(false)
                                    ->blockLabels(true)
                                    ->blockIcons(true)
                                    ->blockHeaders(true)
                                    ->blockPreviews(true)
                                    ->blockPickerColumns(['md' => 2, 'xl' => 3])
                                    ->blockPickerWidth('3xl')
                                    ->reorderableWithDragAndDrop()
                                    ->reorderableWithButtons()
                                    ->cloneable()
                                    ->collapsible()
                                    ->collapsed(false)
                                    ->deletable()
                                    ->blocks([
                                        Block::make('impact_card')
                                            ->label(function (?array $state): string {
                                                if ($state === null) {
                                                    return 'Carte d\'impact';
                                                }

                                                return $state['label'] ?? $state['data']['label'] ?? $state['data']['value'] ?? 'Carte d\'impact';
                                            })
                                            ->icon(Heroicon::Sparkles)
                                            ->preview('filament.forms.builder.impact-card-preview')
                                            ->schema([
                                                TextInput::make('value')
                                                    ->label('Valeur principale')
                                                    ->required()
                                                    ->placeholder(__('ex. 250+'))
                                                    ->helperText(__('Chiffre ou valeur mise en avant (ex. 250+, 98 %, 12 ans).')),
                                                TextInput::make('label')
                                                    ->label('Titre')
                                                    ->required()
                                                    ->placeholder(__('ex. Projets livrés'))
                                                    ->helperText(__('Libellé de la statistique (ex. Projets livrés, Clients satisfaits).')),
                                                TextInput::make('description')
                                                    ->label('Description courte')
                                                    ->maxLength(255)
                                                    ->placeholder(__('ex. Depuis 2018'))
                                                    ->helperText(__('Précision optionnelle affichée sous le titre.')),
                                                FileUpload::make('image_url')
                                                    ->label('Image d\'impact')
                                                    ->image()
                                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                                    ->imageEditor()
                                                    ->disk('public')
                                                    ->directory('about/impact')
                                                    ->visibility('public')
                                                    ->moveFiles()
                                                    ->maxSize(5120)
                                                    ->helperText(__('Image illustrant la carte d’impact (facultative).')),
                                                TextInput::make('icon')
                                                    ->label('Icône (chemin SVG)')
                                                    ->placeholder(__('ex. heroicon-o-rocket-launch'))
                                                    ->helperText('Laisser vide pour utiliser une icône par défaut.'),
                                            ]),
                                    ])
                                    ->columnSpanFull()
                                    ->helperText(__('Chaque carte affiche une valeur et un titre dans la grille Impact.')),
                            ]),

                        // ══════════════════════════════════════════
                        // COORDONNÉES
                        // ══════════════════════════════════════════
                        Section::make('Coordonnées')
                            ->icon('heroicon-o-phone')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Group::make()
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('contact_email')
                                            ->label('Email de contact')
                                            ->email()
                                            ->maxLength(255)
                                            ->placeholder(__('ex. contact@exemple.com'))
                                            ->helperText(__('Adresse e-mail affichée publiquement pour vous contacter.')),
                                        PhoneInput::make('contact_phone')
                                            ->label('Téléphone')
                                            ->countryField('contact_phone_country')
                                            // ->maxLength(50)
                                            ->rules(['nullable', (new Phone)->countryField('contact_phone_country')])
                                            ->helperText(__('Numéro de téléphone affiché publiquement.')),
                                        Hidden::make('contact_phone_country')
                                            ->default(fn (): string => app(PhoneInputService::class)->defaultCountry(session('country')))
                                            ->rules(app(PhoneInputService::class)->countryRules('contact_phone'))
                                            ->dehydrated(false),
                                        TextInput::make('address')
                                            ->label('Adresse')
                                            ->maxLength(255)
                                            ->placeholder(__('ex. 12 rue de la Paix, 75002 Paris'))
                                            ->helperText(__('Adresse postale affichée sur le site.')),
                                    ]),
                            ]),

                        // ══════════════════════════════════════════
                        // PIED DE PAGE (Footer)
                        // ══════════════════════════════════════════
                        Section::make('Pied de page (Footer)')
                            ->icon('heroicon-o-document-text')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                TextInput::make('citation_footer')
                                    ->label('Citation du footer')
                                    ->maxLength(255)
                                    ->placeholder(__('ex. « Codez avec passion. »'))
                                    ->helperText(__('Courte citation ou slogan affiché dans le pied de page.')),
                                TextInput::make('footer_copyright')
                                    ->label('Texte copyright')
                                    ->maxLength(255)
                                    ->placeholder(__('ex. Tous droits réservés.'))
                                    ->helperText('Ex. : "Tous droits réservés."'),
                                TextInput::make('footer_text')
                                    ->label('Texte personnalisé du footer')
                                    ->maxLength(500)
                                    ->placeholder(__('ex. Fait avec ❤️ à Paris.'))
                                    ->helperText('Vous pouvez utiliser du HTML simple.'),
                            ]),
                    ]),
            ]);
    }

    /**
     * Retourne un Builder Block "content" réutilisable pour about/vision/mission.
     */
    private function contentBlock(string $dir): Block
    {
        return Block::make('content')
            ->label('Bloc contenu')
            ->schema([
                TextInput::make('title')
                    ->label('Titre')
                    ->maxLength(255)
                    ->placeholder(__('ex. Mon histoire'))
                    ->helperText(__('Titre du bloc de contenu (facultatif).')),
                RichEditor::make('description')
                    ->label('Description')
                    ->columnSpanFull()
                    ->json()
                    ->customTextColors(true)
                    ->resizableImages(true)
                    ->uploadingFileMessage(__('Téléversement en cours...'))
                    ->preventFileAttachmentPathTampering(true)
                    ->textColors($this->richEditorTextColors())
                    ->toolbarButtons($this->richEditorToolbarButtons())
                    ->floatingToolbars($this->richEditorFloatingToolbars())
                    ->customTextColors()
                    ->helperText(__('Contenu enrichi du bloc (texte, listes, images, tableaux…).')),
                FileUpload::make('image_url')
                    ->label('Image')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->imageEditor()
                    ->disk('public')
                    ->directory('about/'.$dir)
                    ->visibility('public')
                    ->moveFiles()
                    ->maxSize(5120)
                    ->helperText(__('Illustration optionnelle affichée à côté du contenu.')),
            ]);
    }

    private function richEditorTextColors(): array
    {
        return [
            // Nuances de gris modernes (ardoise, gris, zinc)
            'slate' => TextColor::make('Ardoise', '#475569', darkColor: '#94a3b8'),
            'gray' => TextColor::make('Gris', '#6b7280', darkColor: '#9ca3af'),
            'zinc' => TextColor::make('Zinc', '#71717a', darkColor: '#a1a1aa'),
            'neutral' => TextColor::make('Neutre', '#737373', darkColor: '#a3a3a3'),
            'stone' => TextColor::make('Stone', '#78716c', darkColor: '#a8a29e'),

            // Couleurs vives
            'red' => TextColor::make('Rouge', '#ef4444', darkColor: '#f87171'),
            'orange' => TextColor::make('Orange', '#f97316', darkColor: '#fb923c'),
            'amber' => TextColor::make('Ambre', '#f59e0b', darkColor: '#fbbf24'),
            'yellow' => TextColor::make('Jaune', '#eab308', darkColor: '#facc15'),
            'lime' => TextColor::make('Citron vert', '#84cc16', darkColor: '#a3e635'),
            'green' => TextColor::make('Vert', '#22c55e', darkColor: '#4ade80'),
            'emerald' => TextColor::make('Émeraude', '#059669', darkColor: '#34d399'),
            'teal' => TextColor::make('Sarcelle', '#0d9488', darkColor: '#2dd4bf'),
            'cyan' => TextColor::make('Cyan', '#06b6d4', darkColor: '#22d3ee'),
            'sky' => TextColor::make('Bleu ciel', '#0ea5e9', darkColor: '#38bdf8'),
            'blue' => TextColor::make('Bleu', '#2563eb', darkColor: '#60a5fa'),
            'indigo' => TextColor::make('Indigo', '#4f46e5', darkColor: '#818cf8'),
            'violet' => TextColor::make('Violet', '#7c3aed', darkColor: '#a78bfa'),
            'purple' => TextColor::make('Pourpre', '#a855f7', darkColor: '#c084fc'),
            'fuchsia' => TextColor::make('Fuchsia', '#d946ef', darkColor: '#e879f9'),
            'pink' => TextColor::make('Rose', '#ec4899', darkColor: '#f472b6'),
            'rose' => TextColor::make('Rose foncé', '#e11d48', darkColor: '#fb7185'),
            ...TextColor::getDefaults(),
        ];
    }

    private function richEditorToolbarButtons(): array
    {
        return [
            ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
            [ToolbarButtonGroup::make('Heading', ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'])->icon('fi-o-heading')],
            [ToolbarButtonGroup::make('Alignment', ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'])],
            [ToolbarButtonGroup::make('Paragraph', ['paragraph', 'lead', 'small', 'code', 'highlight', 'horizontalRule', 'details'])],
            ['textColor', 'blockquote', 'codeBlock', 'bulletList', 'orderedList'],
            [ToolbarButtonGroup::make('Table', ['table', 'tableAddColumnBefore', 'tableAddColumnAfter', 'tableDeleteColumn', 'tableAddRowBefore', 'tableAddRowAfter', 'tableDeleteRow', 'tableMergeCells', 'tableSplitCell', 'tableToggleHeaderRow', 'tableToggleHeaderCell', 'tableDelete'])],
            ['grid', 'gridDelete', 'attachFiles'],
            ['undo', 'redo', 'clearFormatting'],
        ];
    }

    private function richEditorFloatingToolbars(): array
    {
        return [
            'paragraph' => ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link', 'textColor'],
            'heading' => ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'],
            'table' => ['tableAddColumnBefore', 'tableAddColumnAfter', 'tableDeleteColumn', 'tableAddRowBefore', 'tableAddRowAfter', 'tableDeleteRow', 'tableMergeCells', 'tableSplitCell', 'tableToggleHeaderRow', 'tableToggleHeaderCell', 'tableDelete'],
        ];
    }
}
