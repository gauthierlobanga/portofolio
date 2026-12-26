<?php

namespace App\Filament\Resources\LearningReleases\Schemas;

use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class LearningReleaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('version')
                    ->label('Version')
                    ->placeholder('ex. 2.4.0')
                    ->maxLength(40)
                    ->helperText('Le brouillon reste invisible. Publiez-le depuis la liste après le déploiement du code.')
                    ->required(),
                Select::make('stage')
                    ->label('Statut de publication')
                    ->options([
                        'alpha' => 'Alpha',
                        'beta' => 'Bêta',
                        'stable' => 'Stable',
                        'fix' => 'Correctif',
                        'deprecated' => 'Retrait prévu',
                    ])
                    ->default('beta')
                    ->required(),
                TextInput::make('title')
                    ->label('Titre')
                    ->maxLength(180)
                    ->required(),
                Textarea::make('summary')
                    ->label('Résumé')
                    ->rows(3)
                    ->maxLength(3000)
                    ->required(),
                CheckboxList::make('audiences')
                    ->label('Public concerné')
                    ->options([
                        'learner' => 'Apprenants',
                        'trainer' => 'Formateurs',
                    ])
                    ->columns(2)
                    ->required(),
                TextInput::make('rollout_percent')
                    ->label('Déploiement progressif (%)')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(100)
                    ->default(100)
                    ->required()
                    ->helperText('Le même groupe d’utilisateurs reste sélectionné à chaque visite.'),
                TextInput::make('action_url')
                    ->label('Lien interne')
                    ->maxLength(2048)
                    ->nullable()
                    ->rules([
                        function (): Closure {
                            return function (string $attribute, mixed $value, Closure $fail): void {
                                if ($value === null || $value === '') {
                                    return;
                                }

                                if (! is_string($value)
                                    || ! str_starts_with($value, '/')
                                    || str_starts_with($value, '//')
                                    || str_contains($value, '\\')
                                    || Str::startsWith($value, ['http:', 'https:', 'javascript:'])) {
                                    $fail('Le lien doit être un chemin interne commençant par un seul « / ».');
                                }
                            };
                        },
                    ])
                    ->helperText('Chemin GauDev uniquement, par exemple /dashboard/taches.'),
                DateTimePicker::make('expires_at')
                    ->label('Fin de visibilité')
                    ->seconds(false)
                    ->nullable(),
                Repeater::make('steps')
                    ->label('Étapes du guide')
                    ->relationship('steps')
                    ->orderColumn('position')
                    ->schema([
                        TextInput::make('title')
                            ->label('Titre de l’étape')
                            ->maxLength(180)
                            ->required(),
                        Textarea::make('body')
                            ->label('Consigne')
                            ->rows(3)
                            ->maxLength(3000)
                            ->required(),
                        TextInput::make('target')
                            ->label('Cible d’interface')
                            ->maxLength(120)
                            ->helperText('Valeur data-tour : learning-dashboard, learning-tasks-board, learning-guide-library, assessment-overview ou trainer-submissions-board. D’autres cibles peuvent être ajoutées au code.'),
                        TextInput::make('route_path')
                            ->label('Chemin interne de l’étape')
                            ->maxLength(2048)
                            ->nullable()
                            ->rules([
                                function (): Closure {
                                    return function (string $attribute, mixed $value, Closure $fail): void {
                                        if ($value === null || $value === '') {
                                            return;
                                        }

                                        if (! is_string($value)
                                            || ! str_starts_with($value, '/')
                                            || str_starts_with($value, '//')
                                            || str_contains($value, '\\')) {
                                            $fail('Le chemin doit être interne et commencer par un seul « / ».');
                                        }
                                    };
                                },
                            ]),
                    ])
                    ->columns(2)
                    ->collapsible()
                    ->reorderable()
                    ->addActionLabel('Ajouter une étape')
                    ->columnSpanFull(),
            ]);
    }
}
