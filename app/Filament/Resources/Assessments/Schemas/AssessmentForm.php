<?php

namespace App\Filament\Resources\Assessments\Schemas;

use App\Filament\Components\LocalizedContentTranslationsSection;
use App\Models\Assessment;
use App\Models\AssessmentOption;
use App\Models\AssessmentQuestion;
use App\Models\Formation;
use App\Models\FormationModule;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class AssessmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Évaluation')
                    ->tabs([
                        Tab::make('Détails')
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Select::make('formation_id')
                                            ->relationship('formation', 'title')
                                            ->required()
                                            ->live()
                                            ->searchable()
                                            ->preload()
                                            ->columnSpan(1),
                                        Select::make('formation_module_id')
                                            ->relationship('module', 'title')
                                            ->nullable()
                                            ->searchable()
                                            ->preload()
                                            ->disabled(fn (Get $get): bool => $get('type') === 'admission')
                                            ->helperText(fn (Get $get): string => $get('type') === 'admission'
                                                ? 'Un test d’admission porte sur l’ensemble de la formation (aucun module requis).'
                                                : 'Optionnel pour une évaluation globale de formation.')
                                            ->columnSpan(1),
                                    ]),
                                TextInput::make('title')
                                    ->required()
                                    ->columnSpanFull()
                                    ->helperText('Le titre doit être clair et descriptif.'),
                                RichEditor::make('description')
                                    ->columnSpanFull()
                                    ->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'link'])
                                    ->fileAttachmentsDisk('public')
                                    ->fileAttachmentsDirectory('assessments')
                                    ->fileAttachmentsVisibility('public')

                                    ->helperText('Description optionnelle de l’évaluation.'),
                                Grid::make(4)
                                    ->schema([
                                        ToggleButtons::make('type')
                                            ->options([
                                                'admission' => 'Test d’admission',
                                                'tp' => 'TP',
                                                'td' => 'TD',
                                                'quiz' => 'Quiz',
                                                'exam' => 'Examen final',
                                            ])
                                            ->icons([
                                                'admission' => 'heroicon-o-academic-cap',
                                                'tp' => 'heroicon-o-beaker',
                                                'td' => 'heroicon-o-pencil',
                                                'quiz' => 'heroicon-o-bolt',
                                                'exam' => 'heroicon-o-document-check',
                                            ])
                                            ->inline()
                                            ->required()
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                                if ($state === 'admission') {
                                                    $set('formation_module_id', null);
                                                }
                                            })
                                            ->columnSpanFull(),
                                        Text::make('Mode Admission activé : reliez ce test dans la fiche de la formation (« Test d’admission préalable ») pour débloquer les inscriptions uniquement après réussite.')
                                            ->color('warning')
                                            ->visible(fn (Get $get): bool => $get('type') === 'admission')
                                            ->columnSpanFull(),
                                        TextInput::make('duration_minutes')
                                            ->numeric()
                                            ->label('Durée (min)')
                                            ->minValue(1)
                                            ->suffix('minutes')
                                            ->columnSpan(1),
                                        DateTimePicker::make('opens_at')
                                            ->label('Ouverture de l’évaluation')
                                            ->native(false)
                                            ->seconds(false)
                                            ->live()
                                            ->required(fn (Get $get): bool => self::requiresScheduledWindow($get))
                                            ->helperText('Les évaluations des formations en présentiel sont accessibles uniquement dans cette période.')
                                            ->columnSpan(1),
                                        DateTimePicker::make('closes_at')
                                            ->label('Clôture de l’évaluation')
                                            ->native(false)
                                            ->seconds(false)
                                            ->after(fn (Get $get): mixed => $get('opens_at'))
                                            ->required(fn (Get $get): bool => self::requiresScheduledWindow($get))
                                            ->helperText('Après cette date, aucune nouvelle tentative ne pourra démarrer.')
                                            ->columnSpan(1),
                                        TextInput::make('attempts_limit')
                                            ->numeric()
                                            ->label('Tentatives max')
                                            ->default(2)
                                            ->minValue(1)
                                            ->maxValue(2)
                                            ->helperText('Les examens proposent deux tentatives initiales. Une reprise payante peut ensuite être configurée.')
                                            ->columnSpan(1),
                                        TextInput::make('retake_price')
                                            ->label('Prix d’une reprise après deux échecs')
                                            ->numeric()
                                            ->minValue(0.01)
                                            ->step(0.01)
                                            ->visible(fn (Get $get): bool => $get('type') === 'exam')
                                            ->helperText('Renseignez le tarif pour proposer une reprise payante.'),
                                        Select::make('retake_currency')
                                            ->label('Devise de reprise')
                                            ->options(['USD' => 'USD', 'CDF' => 'CDF'])
                                            ->default('USD')
                                            ->required()
                                            ->visible(fn (Get $get): bool => $get('type') === 'exam'),
                                        TextInput::make('passing_score')
                                            ->required()
                                            ->numeric()
                                            ->default(50)
                                            ->minValue(0)
                                            ->maxValue(100)
                                            ->suffix('%')
                                            ->columnSpan(1),
                                        Toggle::make('is_active')
                                            ->label('Activer l’évaluation')
                                            ->onIcon('heroicon-o-check')
                                            ->offIcon('heroicon-o-x-mark')
                                            ->default(true)
                                            ->columnSpan(1),
                                    ]),
                            ]),

                        Tab::make('Questions')
                            ->icon('heroicon-o-question-mark-circle')
                            ->badge(fn (Get $get): int => count($get('questions') ?? []))
                            ->schema([
                                Text::make(fn (Get $get): string => number_format(collect($get('questions') ?? [])->sum(fn ($q) => floatval($q['points'] ?? 0)), 1).' points')
                                    ->size('lg')
                                    ->color('secondary')
                                    ->badge(false),
                                Repeater::make('questions')
                                    ->relationship()
                                    ->schema([
                                        TextInput::make('question_text')
                                            ->required()
                                            ->columnSpanFull()
                                            ->live(onBlur: true),
                                        Select::make('type')
                                            ->options([
                                                'multiple_choice' => 'QCM (Choix multiple)',
                                                'text' => 'Texte libre',
                                                'code_editor' => 'Éditeur de code',
                                            ])
                                            ->required()
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, ?string $state) {
                                                if ($state !== 'multiple_choice') {
                                                    $set('options', []); // vider si changement
                                                    $set('allows_multiple_answers', false);
                                                }
                                            }),
                                        Toggle::make('allows_multiple_answers')
                                            ->label('Autoriser plusieurs bonnes réponses')
                                            ->helperText('L’apprenant devra sélectionner toutes les options correctes.')
                                            ->default(false)
                                            ->visible(fn (Get $get): bool => $get('type') === 'multiple_choice'),
                                        Toggle::make('allows_justification')
                                            ->label('Demander une justification')
                                            ->helperText('Ajoute une zone de texte pour expliquer la réponse.')
                                            ->default(false)
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, ?bool $state): void {
                                                if (! $state) {
                                                    $set('requires_justification', false);
                                                }
                                            }),
                                        Toggle::make('requires_justification')
                                            ->label('Rendre la justification obligatoire')
                                            ->default(false)
                                            ->visible(fn (Get $get): bool => (bool) $get('allows_justification')),
                                        TextInput::make('points')
                                            ->required()
                                            ->numeric()
                                            ->default(1)
                                            ->minValue(0)
                                            ->live(onBlur: true),
                                        Textarea::make('accepted_answers')
                                            ->label('Réponses acceptées (auto-correction, 1 par ligne)')
                                            ->rows(3)
                                            ->columnSpanFull()
                                            ->visible(fn (Get $get): bool => $get('type') === 'text')
                                            ->helperText('Laissez vide pour une correction manuelle par le formateur.'),
                                        Textarea::make('code_test_input')
                                            ->label('Entrée standard (stdin) du test')
                                            ->rows(2)
                                            ->visible(fn (Get $get): bool => $get('type') === 'code_editor'),
                                        Textarea::make('expected_output')
                                            ->label('Sortie attendue (stdout) pour auto-correction')
                                            ->rows(2)
                                            ->columnSpan(2)
                                            ->visible(fn (Get $get): bool => $get('type') === 'code_editor'),
                                        // Le Repeater d'options n'apparaît que pour QCM
                                        Repeater::make('options')
                                            ->relationship()
                                            ->schema([
                                                TextInput::make('option_text')
                                                    ->required()
                                                    ->columnSpan(2),
                                                Toggle::make('is_correct')
                                                    ->label('Correcte')
                                                    ->inline(false),
                                                LocalizedContentTranslationsSection::make(AssessmentOption::class),
                                            ])
                                            ->columns(3)
                                            ->columnSpanFull()
                                            ->visible(fn (Get $get) => $get('type') === 'multiple_choice')
                                            ->addActionLabel('Ajouter une option')
                                            ->reorderableWithDragAndDrop()
                                            ->cloneable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['option_text'] ?? 'Option sans texte')
                                            ->minItems(2)
                                            ->maxItems(8),
                                        LocalizedContentTranslationsSection::make(AssessmentQuestion::class),
                                    ])
                                    ->columns(3)
                                    ->addActionLabel('Ajouter une question')
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => $state['question_text'] ?? 'Nouvelle question')
                                    ->orderColumn('sort_order')
                                    ->reorderableWithDragAndDrop()
                                    ->cloneable()
                                    ->minItems(1)
                                    ->maxItems(100),
                            ]),
                    ])
                    ->persistTabInQueryString()
                    ->columnSpanFull(),
                LocalizedContentTranslationsSection::make(Assessment::class),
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

    private static function requiresScheduledWindow(Get $get): bool
    {
        $formationId = $get('formation_id');
        $moduleId = $get('formation_module_id');

        if (blank($formationId) && filled($moduleId)) {
            $formationId = FormationModule::query()->whereKey($moduleId)->value('formation_id');
        }

        return filled($formationId)
            && Formation::query()
                ->whereKey($formationId)
                ->where('delivery_mode', 'in_person')
                ->exists();
    }
}
