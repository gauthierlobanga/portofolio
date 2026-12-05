<?php

namespace App\Filament\Resources\Assessments\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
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
                                        TextInput::make('attempts_limit')
                                            ->numeric()
                                            ->label('Tentatives max')
                                            ->default(2)
                                            ->minValue(1)
                                            ->maxValue(20)
                                            ->columnSpan(1),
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
                                                }
                                            }),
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
            ]);
    }
}
