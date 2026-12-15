<?php

namespace App\Filament\Resources\FormationModules\Schemas;

use App\Filament\Components\LocalizedContentTranslationsSection;
use App\Models\FormationModule;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class FormationModuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Informations du module')
                    ->columns(2)
                    ->schema([
                        Select::make('formation_id')
                            ->relationship('formation', 'title')
                            ->required()
                            ->live()
                            ->searchable()
                            ->preload(),

                        TextInput::make('title')
                            ->label('Titre')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
                                if (! $get('slug') && $state) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Identifiant unique pour l\'URL'),

                        TextInput::make('sort_order')
                            ->label('Ordre')
                            ->numeric()
                            ->default(0),

                        Select::make('prerequisite_module_id')
                            ->label('Module prérequis')
                            ->options(fn (Get $get, ?FormationModule $record): array => FormationModule::query()
                                ->where('formation_id', $record?->formation_id ?? $get('formation_id'))
                                ->when($record?->getKey(), fn ($query, $id) => $query->where('id', '!=', $id))
                                ->orderBy('sort_order')
                                ->orderBy('title')
                                ->pluck('title', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('L’apprenant devra terminer ce module avant de débloquer celui-ci.'),

                        Toggle::make('is_paid')
                            ->label('Module payant')
                            ->live()
                            ->default(false)
                            ->helperText('Activez cette option uniquement si ce module se vend séparément.'),

                        TextInput::make('price')
                            ->label('Prix du module')
                            ->numeric()
                            ->minValue(0.01)
                            ->step(0.01)
                            ->required(fn (Get $get): bool => (bool) $get('is_paid'))
                            ->visible(fn (Get $get): bool => (bool) $get('is_paid'))
                            ->helperText('La devise est celle de la formation liée.'),

                        TagsInput::make('objectives')
                            ->label('Objectifs pédagogiques')
                            ->placeholder('Ajouter un objectif puis valider')
                            ->columnSpanFull(),

                        Toggle::make('is_active')
                            ->label('Actif')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),

                Section::make('Vidéo du module')
                    ->description('Ajoutez la vidéo de cette leçon. Chaque module possède sa propre vidéo, chargée lorsque l’apprenant ouvre ce module.')
                    ->icon('heroicon-o-video-camera')
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('videos')
                            ->label('Vidéo de la leçon')
                            ->collection('videos')
                            ->disk('local')
                            ->acceptedFileTypes(FormationModule::VIDEO_MIME_TYPES)
                            ->maxSize(102400)
                            ->helperText('Formats acceptés : MP4, WebM et OGG. Une seule vidéo est associée à ce module.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Contenu de la leçon')
                    ->schema([
                        RichEditor::make('description')
                            ->label('Cours à lire par les apprenants')
                            ->helperText('Rédigez ici le contenu complet de ce module. Il s’affichera directement dans l’espace d’apprentissage, sous le titre de la leçon.')
                            ->textColors(self::richEditorTextColors())
                            ->toolbarButtons(self::richEditorToolbarButtons())
                            ->floatingToolbars(self::richEditorFloatingToolbars())
                            ->columnSpanFull(),
                    ]),

                LocalizedContentTranslationsSection::make(FormationModule::class),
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
