<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Filament\Components\LocalizedContentTranslationsSection;
use App\Filament\Components\SeoFields;
use App\Models\Service;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Informations générales')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')
                                    ->required()
                                    ->maxLength(255)
                                    ->label('Titre')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                        $set('slug', Str::slug($state ?? ''));
                                        SeoFields::updateTitle($get, $set, $state);
                                    }),

                                TextInput::make('slug')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->label('Slug'),
                            ]),

                        RichEditor::make('excerpt')
                            ->label('Résumé')
                            ->maxLength(500)
                            ->columnSpanFull()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => SeoFields::updateDescription($get, $set))
                            ->json()
                            ->resizableImages()
                            ->textColors(self::richEditorTextColors())
                            ->toolbarButtons(self::richEditorToolbarButtons())
                            ->floatingToolbars(self::richEditorFloatingToolbars()),

                        RichEditor::make('content')
                            ->label('Description complète')
                            ->required()
                            ->columnSpanFull()
                            ->json()
                            ->fileAttachmentsDisk('media')
                            ->fileAttachmentsDirectory('services/content')
                            ->fileAttachmentsAcceptedFileTypes(['image/png', 'image/jpeg'])
                            ->resizableImages()
                            ->textColors(self::richEditorTextColors())
                            ->toolbarButtons(self::richEditorToolbarButtons())
                            ->floatingToolbars(self::richEditorFloatingToolbars()),
                    ]),

                LocalizedContentTranslationsSection::make(Service::class),

                Section::make('SEO')
                    ->icon('heroicon-o-globe-alt')
                    ->schema([
                        ...SeoFields::make(),
                    ]),

                Section::make('Média')
                    ->icon('heroicon-o-photo')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                SpatieMediaLibraryFileUpload::make('image')
                                    ->label('Image principale')
                                    ->collection('image')
                                    ->image()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('services/images')
                                    ->visibility('public')
                                    ->maxSize(5120)
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->customProperties([
                                        'title' => '',
                                        'description' => '',
                                        'alt' => '',
                                    ])
                                    ->helperText('Format 16:9 recommandé, max 5 Mo. Cliquez sur l\'image pour ajouter titre/alt.'),

                                SpatieMediaLibraryFileUpload::make('service_icon')
                                    ->label('Icône (Image)')
                                    ->collection('service_icon')
                                    ->image()
                                    ->disk('public')
                                    ->directory('services/icons')
                                    ->visibility('public')
                                    ->maxSize(2048)
                                    ->acceptedFileTypes(['image/png', 'image/webp'])
                                    ->helperText('Format carré recommandé (PNG ou WEBP), max 2 Mo.'),
                            ]),

                        SpatieMediaLibraryFileUpload::make('gallery')
                            ->label('Galerie d’images')
                            ->collection('gallery')
                            ->multiple()
                            ->image()
                            ->imageEditor()
                            ->responsiveImages()
                            ->conversion('thumb')
                            ->disk('public')
                            ->directory('services/gallery')
                            ->visibility('public')
                            ->maxFiles(10)
                            ->maxSize(5120)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->reorderable()
                            ->appendFiles()
                            ->panelLayout('grid')
                            ->customProperties([
                                'title' => '',
                                'description' => '',
                                'alt' => '',
                            ])
                            ->helperText('Images supplémentaires du service, 5 Mo maximum par fichier.')
                            ->columnSpanFull(),
                    ]),

                // ========== NOUVELLE SECTION : DOCUMENTS PDF ==========
                Section::make('Documents PDF')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('documents')
                            ->label('Brochures et documents PDF')
                            ->collection('documents')
                            ->multiple()
                            ->disk('public')
                            ->directory('services/documents')
                            ->visibility('public')
                            ->maxFiles(5)
                            ->maxSize(10240) // 10 MB
                            ->acceptedFileTypes(['application/pdf'])
                            ->downloadable()
                            ->previewable(true)
                            ->openable()
                            ->reorderable()
                            ->appendFiles()
                            ->columnSpanFull()
                            ->helperText('Téléchargez les brochures ou documents descriptifs du service (PDF). Poids max : 10 Mo par fichier.'),
                    ]),

                Section::make('Paramètres')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('icon')
                                    ->label('Icône (Texte/Classe CSS)')
                                    ->maxLength(255)
                                    ->helperText('Optionnel si une image est fournie. Exemple : heroicon-o-academic-cap, fas fa-leaf ou code SVG.'),

                                Toggle::make('is_active')
                                    ->label('Actif')
                                    ->default(true)
                                    ->onColor('success')
                                    ->offColor('danger'),

                                TextInput::make('sort_order')
                                    ->label('Ordre d’affichage')
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0),
                            ]),
                    ]),

                Section::make('Relations')
                    ->icon('heroicon-o-link')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('projects')
                                    ->label('Projets associés')
                                    ->relationship('projects', 'title')
                                    ->multiple()
                                    ->searchable()
                                    ->preload(),

                                Select::make('posts')
                                    ->label('Articles associés')
                                    ->relationship('posts', 'title')
                                    ->multiple()
                                    ->searchable()
                                    ->preload(),
                            ]),
                    ]),

                Section::make('Expertises mobilisées & Tags')
                    ->icon('heroicon-o-tag')
                    ->description('Définissez dynamiquement les expertises mobilisées affichées sur la carte du service.')
                    ->schema([
                        Repeater::make('expertises')
                            ->label('Expertises mobilisées')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('label')
                                            ->label('Intitulé de l’expertise')
                                            ->required()
                                            ->maxLength(80)
                                            ->placeholder('Ex. : Architecture Laravel, API REST, Livewire 4'),
                                        Select::make('icon')
                                            ->label('Icône')
                                            ->options([
                                                'code-bracket' => 'Code / Architecture',
                                                'cpu-chip' => 'Système / Performance',
                                                'shield-check' => 'Sécurité',
                                                'server-stack' => 'Base de données / Serveur',
                                                'sparkles' => 'UI / Expérience',
                                                'device-phone-mobile' => 'Mobile / Responsive',
                                                'rocket-launch' => 'Déploiement',
                                                'wrench-screwdriver' => 'Maintenance',
                                            ])
                                            ->default('code-bracket')
                                            ->native(false),
                                    ]),
                            ])
                            ->defaultItems(0)
                            ->addActionLabel('Ajouter une expertise')
                            ->reorderableWithButtons()
                            ->collapsible()
                            ->columnSpanFull(),

                        SpatieTagsInput::make('tags')
                            ->label('Tags complémentaires')
                            ->type('services')
                            ->splitKeys(['Tab', ' ', ','])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function richEditorTextColors(): array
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

    private static function richEditorToolbarButtons(): array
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

    private static function richEditorFloatingToolbars(): array
    {
        return [
            'paragraph' => ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link', 'textColor'],
            'heading' => ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'],
            'table' => ['tableAddColumnBefore', 'tableAddColumnAfter', 'tableDeleteColumn', 'tableAddRowBefore', 'tableAddRowAfter', 'tableDeleteRow', 'tableMergeCells', 'tableSplitCell', 'tableToggleHeaderRow', 'tableToggleHeaderCell', 'tableDelete'],
        ];
    }
}
