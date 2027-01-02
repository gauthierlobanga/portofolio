<?php

namespace App\Filament\Resources\Formations\Schemas;

use App\Filament\Components\LocalizedContentTranslationsSection;
use App\Filament\Components\SeoFields;
use App\Models\Formation;
use App\Models\FormationCategory;
use App\Models\FormationModule;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class FormationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Informations générales')
                    ->description('Titre, slug et catégorie de la formation.')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Titre')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                        $set('slug', Str::slug($state ?? ''));
                                        SeoFields::updateTitle($get, $set, $state);
                                    }),

                                TextInput::make('slug')
                                    ->label('Slug')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->helperText('Généré automatiquement si laissé vide.'),
                            ]),

                        Select::make('formation_category_id')
                            ->label('Catégorie')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nom de la catégorie')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('slug')
                                    ->label('Slug')
                                    ->maxLength(255),
                                ColorPicker::make('color')
                                    ->label('Couleur')
                                    ->default('#6b7280'),
                                TextInput::make('icon')
                                    ->label('Icône (optionnel)')
                                    ->maxLength(255),
                            ])
                            ->placeholder('Choisissez ou créez une catégorie'),
                    ]),

                Section::make('Description')
                    ->description('Résumé et contenu détaillé.')
                    ->icon('heroicon-o-pencil-square')
                    ->schema([
                        TextInput::make('subtitle')
                            ->label('Sous‑titre')
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => SeoFields::updateDescription($get, $set, ['excerpt', 'subtitle'])),

                        RichEditor::make('excerpt')
                            ->label('Résumé')
                            ->maxLength(5000)
                            ->columnSpanFull()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => SeoFields::updateDescription($get, $set, ['excerpt', 'subtitle']))
                            ->json()
                            ->textColors(self::richEditorTextColors())
                            ->toolbarButtons(self::richEditorToolbarButtons())
                            ->floatingToolbars(self::richEditorFloatingToolbars()),

                        RichEditor::make('content')
                            ->label('Contenu complet')
                            ->columnSpanFull()
                            ->json()
                            ->fileAttachmentsDisk('media')
                            ->fileAttachmentsDirectory('formations/content')
                            ->fileAttachmentsAcceptedFileTypes(['image/png', 'image/jpeg'])
                            ->resizableImages()
                            ->textColors(self::richEditorTextColors())
                            ->toolbarButtons(self::richEditorToolbarButtons())
                            ->floatingToolbars(self::richEditorFloatingToolbars()),

                    ]),

                LocalizedContentTranslationsSection::make(Formation::class)
                    ->columnSpanFull(),

                Section::make('SEO')
                    ->icon('heroicon-o-globe-alt')
                    ->schema([
                        ...SeoFields::make(descriptionSourceFields: ['excerpt', 'subtitle']),
                    ]),

                Section::make('Médias')
                    ->description('Image de couverture et galerie.')
                    ->icon('heroicon-o-photo')
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('cover')
                            ->collection('cover')
                            ->image()
                            ->imageEditor()
                            ->disk('public')
                            ->directory('formations/covers')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->helperText('Format 16:9 recommandé, max 5 Mo.')
                            ->columnSpanFull(),

                        SpatieMediaLibraryFileUpload::make('gallery')
                            ->label('Galerie d\'images')
                            ->collection('gallery')
                            ->multiple()
                            ->image()
                            ->imageEditor()
                            ->responsiveImages()
                            ->conversion('thumb')
                            ->disk('public')
                            ->directory('formations/gallery')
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
                            ->helperText('Images supplémentaires (max 10 fichiers, 5 Mo chacun). Cliquez sur une image pour ajouter un titre, une description et un texte alternatif.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Vidéos')
                    ->description('Ajoutez une vidéo pour chaque chapitre ou leçon. Une fois la vidéo téléversée, cliquez sur le bouton d\'édition (icône crayon) du média pour renseigner la propriété personnalisée "target_id" (ex: chapter-0, chapter-2-lesson-1).')
                    ->icon('heroicon-o-video-camera')
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('videos')
                            ->collection('videos')
                            ->multiple()
                            ->disk('public')
                            ->directory('formations/videos')
                            ->visibility('public')
                            ->acceptedFileTypes(FormationModule::VIDEO_MIME_TYPES)
                            ->maxSize(102400)
                            ->helperText('Formats acceptés : MP4, WebM et OGG (100 Mo maximum).')
                            ->customProperties(fn () => ['target_id' => ''])
                            ->panelLayout('list')
                            ->reorderable()
                            ->appendFiles(),
                    ]),

                Section::make('Détails de la formation')
                    ->description('Dates, localisation et statut.')
                    ->icon('heroicon-o-map-pin')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('location')
                                    ->label('Localisation')
                                    ->maxLength(255),

                                Select::make('delivery_mode')
                                    ->label('Mode de formation')
                                    ->options(Formation::deliveryModes())
                                    ->required()
                                    ->default('online')
                                    ->live(),

                                TextInput::make('duration')
                                    ->label('Durée')
                                    ->maxLength(255)
                                    ->placeholder('ex: 3h30, 2 jours, etc.'),

                                ToggleButtons::make('status')
                                    ->label('Statut')
                                    ->options([
                                        'planned' => 'Planifié',
                                        'ongoing' => 'En cours',
                                        'completed' => 'Terminé',
                                    ])
                                    ->colors([
                                        'planned' => 'gray',
                                        'ongoing' => 'warning',
                                        'completed' => 'success',
                                    ])
                                    ->icons([
                                        'planned' => 'heroicon-o-calendar',
                                        'ongoing' => 'heroicon-o-clock',
                                        'completed' => 'heroicon-o-check-circle',
                                    ])
                                    ->inline()
                                    ->required()
                                    ->default('planned'),

                                Select::make('niveau')
                                    ->label('Niveau')
                                    ->options([
                                        'Débutant' => 'Débutant',
                                        'Intermédiaire' => 'Intermédiaire',
                                        'Junior' => 'Junior',
                                        'Senior' => 'Senior',
                                        'Avancé' => 'Avancé',
                                        'Tous niveaux' => 'Tous niveaux',
                                    ])
                                    ->nullable()
                                    ->searchable(),

                                DatePicker::make('start_date')
                                    ->label('Date de début')
                                    ->native(false)
                                    ->displayFormat('d/m/Y'),

                                DatePicker::make('end_date')
                                    ->label('Date de fin')
                                    ->native(false)
                                    ->displayFormat('d/m/Y')
                                    ->after('start_date')
                                    ->helperText('Optionnelle.'),

                                DateTimePicker::make('published_at')
                                    ->label('Date de publication')
                                    ->native(false)
                                    ->seconds(false)
                                    ->displayFormat('d/m/Y H:i')
                                    ->helperText('Date prévue de publication de la formation.'),
                            ]),
                    ]),

                Section::make('Inscription et accès')
                    ->description('Tarif, capacité et informations nécessaires à l’inscription.')
                    ->icon('heroicon-o-ticket')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('price')
                                    ->label('Tarif')
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->prefixIcon('heroicon-m-banknotes')
                                    ->helperText('Laissez vide pour une formation gratuite.'),

                                TextInput::make('promotional_price')
                                    ->label('Prix promotionnel')
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->nullable()
                                    ->helperText('Tarif appliqué pendant la période de promotion, s’il est inférieur au tarif normal.'),

                                DateTimePicker::make('promotion_starts_at')
                                    ->label('Début de promotion')
                                    ->native(false)
                                    ->nullable(),

                                DateTimePicker::make('promotion_ends_at')
                                    ->label('Fin de promotion')
                                    ->native(false)
                                    ->after('promotion_starts_at')
                                    ->nullable(),

                                Select::make('currency')
                                    ->label('Devise')
                                    ->options(fn (Get $get): array => Formation::currencyOptions($get('currency')))
                                    ->required()
                                    ->default('USD'),

                                TextInput::make('capacity')
                                    ->label('Nombre de places')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->nullable()
                                    ->helperText('Laissez vide pour un nombre de places illimité.'),

                                DatePicker::make('registration_deadline')
                                    ->label('Clôture des inscriptions')
                                    ->native(false)
                                    ->displayFormat('d/m/Y')
                                    ->helperText('Laissez vide pour garder les inscriptions ouvertes jusqu’au début de la session.'),

                                TextInput::make('online_url')
                                    ->label('Lien d’accès en ligne')
                                    ->url()
                                    ->maxLength(2048)
                                    ->visible(fn (callable $get): bool => in_array($get('delivery_mode'), ['online', 'hybrid'], true))
                                    // ->required(fn (callable $get): bool => in_array($get('delivery_mode'), ['online', 'hybrid'], true))
                                    ->helperText('Ce lien sera communiqué uniquement aux participants approuvés.')
                                    ->columnSpanFull(),

                                Textarea::make('payment_instructions')
                                    ->label('Instructions de paiement')
                                    ->rows(4)
                                    ->maxLength(2000)
                                    ->placeholder('Coordonnées bancaires, Mobile Money ou consignes de paiement manuel…')
                                    ->helperText('Utilisé pour les formations payantes avant intégration d’un prestataire de paiement.')
                                    ->columnSpanFull(),
                            ]),
                    ]),

                Section::make('Tags')
                    ->description('Mots-clés associés à la formation.')
                    ->icon('heroicon-o-tag')
                    ->schema([
                        SpatieTagsInput::make('tags')
                            ->label('Tags')
                            ->suggestions(function () {
                                // Récupère les noms des catégories de formation comme suggestions de base
                                $categoryNames = FormationCategory::pluck('name')->toArray();
                                // Ajoute des tags complémentaires
                                $extraTags = ['Débutant', 'Intermédiaire', 'Avancé', 'Certifiant', 'Présentiel', 'Distanciel'];

                                return array_merge($categoryNames, $extraTags);
                            })
                            ->columnSpanFull(),
                    ]),

                Section::make('Test d’admission préalable')
                    ->description('Conditionnez l’inscription à la réussite d’une évaluation de niveau.')
                    ->icon('heroicon-o-academic-cap')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Toggle::make('requires_admission_test')
                                    ->label('Exiger un test d’admission avant l’inscription')
                                    ->helperText('Lorsque cette option est active, les apprenants doivent réussir le test sélectionné pour s’inscrire.')
                                    ->live()
                                    ->default(false),

                                Toggle::make('requires_registration_approval')
                                    ->label('Approbation manuelle des inscriptions')
                                    ->helperText('Les nouvelles demandes restent en attente jusqu’à leur validation par l’équipe.')
                                    ->default(false),

                                Select::make('admission_assessment_id')
                                    ->label('Test d’admission associé')
                                    ->relationship(
                                        name: 'admissionAssessment',
                                        titleAttribute: 'title',
                                        modifyQueryUsing: fn ($query, ?Formation $record) => $query
                                            ->where('type', 'admission')
                                            ->when($record?->getKey(), fn ($q, $id) => $q->where('formation_id', $id)),
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->nullable()
                                    ->visible(fn (Get $get): bool => (bool) $get('requires_admission_test'))
                                    ->required(fn (Get $get): bool => (bool) $get('requires_admission_test'))
                                    ->helperText('Sélectionnez une évaluation active de type « Test d’admission » liée à cette formation.'),
                            ]),
                    ]),

                Section::make('Paramètres')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->schema([
                        KeyValue::make('meta')
                            ->label('Métadonnées complémentaires')
                            ->keyLabel('Clé')
                            ->valueLabel('Valeur')
                            ->addActionLabel('Ajouter une métadonnée')
                            ->afterStateHydrated(function (KeyValue $component): void {
                                $component->state(self::formatMetadataForKeyValue($component->getState()));
                            })
                            ->dehydrateStateUsing(fn (mixed $state): array => self::restoreStructuredMetadataValues($state))
                            ->helperText('Les valeurs simples restent du texte. Pour une liste ou un objet, saisissez un JSON valide afin de conserver sa structure.')
                            ->columnSpanFull(),

                        Grid::make(3)
                            ->schema([

                                // --- Nouveau champ utilisateur ---
                                Select::make('user_id')
                                    ->label('Auteur')
                                    ->relationship('user', 'name') // suppose que la relation s'appelle 'user' dans le modèle
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('Choisissez un auteur')
                                    ->helperText('Personne qui dispense la formation.'),

                                TextInput::make('sort_order')
                                    ->label('Ordre d\'affichage')
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->helperText('Plus petit = premier.'),

                                ToggleButtons::make('is_active')
                                    ->label('Visibilité')
                                    ->options([
                                        '1' => 'Actif',
                                        '0' => 'Inactif',
                                    ])
                                    ->colors([
                                        '1' => 'success',
                                        '0' => 'danger',
                                    ])
                                    ->icons([
                                        '1' => 'heroicon-o-eye',
                                        '0' => 'heroicon-o-eye-slash',
                                    ])
                                    ->inline()
                                    ->required()
                                    ->default('1'),
                            ]),
                    ]),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function formatMetadataForKeyValue(mixed $metadata): array
    {
        if (! is_array($metadata)) {
            return [];
        }

        foreach ($metadata as $key => $value) {
            if (is_array($value) || is_object($value)) {
                $metadata[$key] = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            }
        }

        return $metadata;
    }

    /**
     * @return array<string, mixed>
     */
    private static function restoreStructuredMetadataValues(mixed $metadata): array
    {
        if (! is_array($metadata)) {
            return [];
        }

        foreach ($metadata as $key => $value) {
            if (! is_string($value)) {
                continue;
            }

            $json = trim($value);

            if (! in_array($json[0] ?? '', ['[', '{'], true)) {
                continue;
            }

            try {
                $decoded = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                continue;
            }

            if (is_array($decoded)) {
                $metadata[$key] = $decoded;
            }
        }

        return $metadata;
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
