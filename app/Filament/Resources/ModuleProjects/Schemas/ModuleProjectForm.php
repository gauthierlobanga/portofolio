<?php

namespace App\Filament\Resources\ModuleProjects\Schemas;

use App\Filament\Components\LocalizedContentTranslationsSection;
use App\Models\ModuleProject;
// use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ModuleProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make('Projet de module')
                    ->tabs([
                        Tab::make('Détails')
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Select::make('formation_module_id')
                                            ->label('Module associé')
                                            ->relationship('module', 'title')
                                            ->required()
                                            ->searchable()
                                            ->preload()
                                            ->helperText('Choisissez le module auquel ce projet appartient.'),

                                        TextInput::make('slug')
                                            ->label('Identifiant du projet')
                                            ->maxLength(255)
                                            ->unique(ignoreRecord: true)
                                            ->helperText('Généré automatiquement s’il reste vide.'),

                                        TextInput::make('title')
                                            ->label('Titre du projet')
                                            ->required()
                                            ->maxLength(255)
                                            ->columnSpan(1),

                                        Select::make('activity_type')
                                            ->label('Type de travail')
                                            ->options(ModuleProject::activityTypes())
                                            ->default('project')
                                            ->required(),
                                    ]),

                                Grid::make(3)
                                    ->schema([
                                        TextInput::make('deadline_days')
                                            ->label('Délai (jours)')
                                            ->numeric()
                                            ->default(7)
                                            ->minValue(1)
                                            ->suffix('jours')
                                            ->helperText('Nombre de jours accordés pour rendre le projet.'),

                                        TextInput::make('points')
                                            ->label('Points / Note max')
                                            ->numeric()
                                            ->default(100)
                                            ->minValue(0)
                                            ->maxValue(1000)
                                            ->suffix('pts'),

                                        Toggle::make('is_mandatory')
                                            ->label('Remise obligatoire pour valider le module')
                                            ->default(true)
                                            ->onIcon('heroicon-o-check')
                                            ->offIcon('heroicon-o-x-mark')
                                            ->helperText('Activé : l’apprenant doit remettre ce projet. S’il manque après une évaluation, il sera dirigé vers cette page. Désactivé : le projet reste facultatif.'),

                                        Toggle::make('is_final_evidence')
                                            ->label('Preuve finale de la formation')
                                            ->helperText('Réservez ce projet pour la présentation ou le travail final de l’apprenant.'),
                                    ]),
                            ]),

                        Tab::make('Contenu & médias')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                RichEditor::make('description')
                                    ->label('Description / Consignes')
                                    ->required()
                                    ->resizableImages()
                                    ->textColors(self::richEditorTextColors())
                                    ->toolbarButtons(self::richEditorToolbarButtons())
                                    ->floatingToolbars(self::richEditorFloatingToolbars())
                                    ->fileAttachmentsDisk('public')
                                    ->fileAttachmentsDirectory('module-projects/descriptions')
                                    ->columnSpanFull(),

                                LocalizedContentTranslationsSection::make(ModuleProject::class),

                                // FileUpload::make('documents')
                                //     ->label('Documents ressources')
                                //     ->multiple()
                                //     ->disk('public')
                                //     ->directory('module-projects/documents')
                                //     ->acceptedFileTypes(['application/pdf', 'application/zip', 'image/*'])
                                //     ->maxSize(10240)
                                //     ->helperText('Ajoutez des énoncés, gabarits ou fichiers utiles.')
                                //     ->columnSpanFull(),

                                // FileUpload::make('cover_image')
                                //     ->label('Image de couverture')
                                //     ->image()
                                //     ->disk('public')
                                //     ->directory('module-projects/covers')
                                //     ->imageEditor()
                                //     ->columnSpanFull(),
                            ]),

                        Tab::make('Correction pédagogique')
                            ->icon('heroicon-o-academic-cap')
                            ->schema([
                                RichEditor::make('correction_content')
                                    ->label('Correction détaillée / démonstration')
                                    ->helperText('Rédigez une correction pédagogique générale. Ne placez ici aucune note ni aucun retour individuel d’apprenant.')
                                    ->required(fn (Get $get): bool => (bool) $get('correction_is_public'))
                                    ->resizableImages()
                                    ->textColors(self::richEditorTextColors())
                                    ->toolbarButtons(self::richEditorToolbarButtons())
                                    ->floatingToolbars(self::richEditorFloatingToolbars())
                                    ->fileAttachmentsDisk('public')
                                    ->fileAttachmentsDirectory('module-projects/corrections')
                                    ->columnSpanFull(),

                                Toggle::make('correction_is_public')
                                    ->label('Publier la correction de démonstration')
                                    ->helperText('La page sera accessible sans compte. Les corrections et notes individuelles restent privées.')
                                    ->default(false),
                            ]),
                    ])
                    ->persistTabInQueryString()
                    ->columnSpanFull(),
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
