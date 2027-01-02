<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Services\ProjectEstimatorService;
use App\Settings\ProjectEstimateSettings;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class ManageProjectEstimateSettings extends SettingsPage
{
    protected static string $settings = ProjectEstimateSettings::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Settings;

    protected static ?string $navigationLabel = 'Estimations de projets';

    protected static ?string $title = 'Configuration des estimations';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $slug = 'estimations-projets';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    /** @return array<string, string> */
    private function previewOptions(string $catalog): array
    {
        $options = [];

        foreach ($this->data[$catalog] ?? [] as $item) {
            if (filled($item['key'] ?? null) && filled($item['label'] ?? null)) {
                $options[$item['key']] = $item['label'];
            }
        }

        return $options;
    }

    private function previewEstimate(): string
    {
        $catalogs = [];

        foreach (['project_types', 'timelines', 'options'] as $catalog) {
            $catalogs[$catalog] = [];

            foreach ($this->data[$catalog] ?? [] as $item) {
                if (filled($item['key'] ?? null)) {
                    $catalogs[$catalog][$item['key']] = $item;
                }
            }
        }

        $type = $catalogs['project_types'][$this->data['preview_type'] ?? ''] ?? reset($catalogs['project_types']);
        $timelineKey = $this->data['preview_timeline'] ?? 'standard';
        $timeline = $catalogs['timelines'][$timelineKey] ?? reset($catalogs['timelines']);

        if (! is_array($type) || ! isset($type['base_min'], $type['base_max'], $type['weeks']) || ! is_array($timeline)) {
            return 'Renseignez un type de projet et une cadence pour afficher la simulation.';
        }

        $estimate = app(ProjectEstimatorService::class)->calculate(
            $type,
            $timeline,
            $catalogs['options'],
            $this->data['preview_options'] ?? [],
            (int) ($this->data['promotion_percent'] ?? 0),
            $timelineKey,
        );

        return 'Estimation indicative · '.number_format($estimate['min_usd'], 0, ',', ' ').' à '
            .number_format($estimate['max_usd'], 0, ',', ' ').' USD · '.$estimate['estimated_weeks'].' semaine(s)'
            .(isset($estimate['promotion_percent'], $estimate['original_min_usd'], $estimate['original_max_usd'])
                ? ' · réduction '.$estimate['promotion_percent'].' % (avant promotion '
                    .number_format($estimate['original_min_usd'], 0, ',', ' ').' à '
                    .number_format($estimate['original_max_usd'], 0, ',', ' ').' USD)'
                : '');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Simulateur de devis')
                ->description('Testez les tarifs et les délais avec les valeurs du formulaire avant de les enregistrer.')
                ->icon(Heroicon::OutlinedCalculator)
                ->schema([
                    Select::make('preview_type')->label('Type de projet')->placeholder('Choisir un type de projet')
                        ->options(fn (): array => $this->previewOptions('project_types'))->live()->dehydrated(false)
                        ->prefixIcon(Heroicon::OutlinedBriefcase)
                        ->helperText('Choisissez le périmètre à chiffrer.'),
                    Select::make('preview_timeline')->label('Cadence')->placeholder('Choisir une cadence')
                        ->options(fn (): array => $this->previewOptions('timelines'))->live()->dehydrated(false)
                        ->prefixIcon(Heroicon::OutlinedClock)
                        ->helperText('Le tarif et la durée s’ajustent selon le rythme choisi.'),
                    CheckboxList::make('preview_options')->label('Options à inclure')
                        ->options(fn (): array => $this->previewOptions('options'))->live()->dehydrated(false)->columns(2)->columnSpanFull()
                        ->helperText('Sélectionnez les services complémentaires à intégrer à la simulation.'),
                    Text::make(fn (): string => $this->previewEstimate())->columnSpanFull(),
                ])->columns(2)->columnSpanFull(),
            Tabs::make('Configuration')->columnSpanFull()->tabs([
                Tab::make('Présentation')->icon(Heroicon::OutlinedRectangleStack)->schema([
                    Section::make('En-tête public')->description('Textes affichés sur la page Travaillons ensemble.')->schema([
                        TextInput::make('hero_badge')->label('Badge')->placeholder('Ex. Studio disponible · réponse sous 24 h')
                            ->prefixIcon(Heroicon::OutlinedTag)->helperText('Courte indication affichée au-dessus du titre.')->required()->maxLength(120),
                        TextInput::make('hero_title')->label('Titre')->placeholder('Ex. Travaillons ensemble')
                            ->prefixIcon(Heroicon::OutlinedDocumentText)->helperText('Début du titre principal de la page publique.')->required()->maxLength(120),
                        TextInput::make('hero_accent')->label('Suite du titre')->placeholder('Ex. sur votre solution sur mesure.')
                            ->prefixIcon(Heroicon::OutlinedPencilSquare)->helperText('Partie du titre mise en évidence.')->required()->maxLength(160),
                        Textarea::make('hero_description')->label('Sous-titre')->placeholder('Présentez les projets et le bénéfice du simulateur…')
                            ->helperText('Expliquez en quelques phrases ce que le visiteur peut faire.')->required()->maxLength(500)->rows(3)->columnSpanFull(),
                    ]),
                ]),
                Tab::make('Projets')->icon(Heroicon::OutlinedBriefcase)->schema([
                    $this->catalogRepeater('project_types', 'Types de projets', [
                        Textarea::make('description')->label('Description')->placeholder('Ex. Application avec espace client et administration')
                            ->helperText('Décrivez le périmètre inclus dans le tarif de base.')->required()->maxLength(500)->rows(2)->columnSpanFull(),
                        TextInput::make('base_min')->label('Budget minimum (USD)')->placeholder('Ex. 2500')->prefix('$')->prefixIcon(Heroicon::OutlinedBanknotes)->live(onBlur: true)->numeric()->integer()->minValue(0)->maxValue(10000000)->required(),
                        TextInput::make('base_max')->label('Budget maximum (USD)')->placeholder('Ex. 5500')->prefix('$')->prefixIcon(Heroicon::OutlinedBanknotes)->live(onBlur: true)->numeric()->integer()->minValue(0)->maxValue(10000000)->required(),
                        TextInput::make('weeks')->label('Durée de base (semaines)')->placeholder('Ex. 6')->suffix('sem.')
                            ->prefixIcon(Heroicon::OutlinedClock)->live(onBlur: true)->numeric()->integer()->minValue(1)->maxValue(520)->required(),
                    ]),
                ]),
                Tab::make('Cadences')->icon(Heroicon::OutlinedClock)->schema([
                    $this->catalogRepeater('timelines', 'Cadences', [
                        TextInput::make('multiplier')->label('Coefficient tarifaire')->placeholder('Ex. 1.25')->prefixIcon(Heroicon::OutlinedCurrencyDollar)
                            ->helperText('1 conserve le tarif, 1.25 ajoute 25 %.')->live(onBlur: true)->numeric()->minValue(0.1)->maxValue(10)->required(),
                        TextInput::make('duration_multiplier')->label('Coefficient de durée')->placeholder('Ex. 0.75')->prefixIcon(Heroicon::OutlinedClock)
                            ->live(onBlur: true)->numeric()->minValue(0.1)->maxValue(10)->default(1)->required()
                            ->helperText('Exemple : 0.75 réduit la durée de 25 %. Utilisez un point décimal.'),
                    ]),
                ]),
                Tab::make('Options')->icon(Heroicon::OutlinedAdjustmentsHorizontal)->schema([
                    $this->catalogRepeater('options', 'Options supplémentaires', [
                        TextInput::make('cost')->label('Coût (USD)')->placeholder('Ex. 650')->prefix('$')->prefixIcon(Heroicon::OutlinedBanknotes)
                            ->live(onBlur: true)->numeric()->integer()->minValue(0)->maxValue(10000000)->required(),
                        TextInput::make('weeks')->label('Durée ajoutée (semaines)')->placeholder('Ex. 1')->suffix('sem.')
                            ->prefixIcon(Heroicon::OutlinedClock)->live(onBlur: true)->numeric()->integer()->minValue(0)->maxValue(520)->required(),
                    ]),
                ]),
                Tab::make('Promotion')->icon(Heroicon::OutlinedTag)->schema([
                    Section::make('Réduction globale')->description('Une valeur de 0 désactive la promotion.')->schema([
                        TextInput::make('promotion_percent')->label('Réduction')->placeholder('Ex. 15')->prefixIcon(Heroicon::OutlinedReceiptPercent)
                            ->helperText('Appliquée à la fourchette totale après calcul des options et de la cadence.')
                            ->live(onBlur: true)->numeric()->integer()->minValue(0)->maxValue(100)->suffix('%')->required(),
                    ]),
                ]),
            ]),
        ]);
    }

    /** @param array<int, Component> $fields */
    private function catalogRepeater(string $name, string $label, array $fields): Section
    {
        return Section::make($label)->description('Ajoutez et réordonnez les éléments affichés dans le configurateur. Les identifiants existants servent aux demandes enregistrées.')->schema([
            Repeater::make($name)
                ->label($label)
                ->schema([
                    TextInput::make('key')->label('Identifiant technique')->required()->maxLength(60)
                        ->placeholder('Ex. application_web')->prefixIcon(Heroicon::OutlinedKey)->live(onBlur: true)
                        ->regex('/^[a-z][a-z0-9_]*$/')
                        ->helperText('Minuscules, chiffres et tirets bas. Conservez les identifiants existants.'),
                    TextInput::make('label')->label('Nom affiché')->placeholder('Ex. Application web')
                        ->prefixIcon(Heroicon::OutlinedTag)->helperText('Nom visible par le visiteur.')->live(onBlur: true)->required()->maxLength(120),
                    ...$fields,
                ])
                ->columns(2)
                ->defaultItems(0)
                ->minItems(1)
                ->maxItems(50)
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                ->addActionLabel('Ajouter un élément'),
        ])->columnSpanFull();
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (['project_types', 'timelines', 'options'] as $catalog) {
            $rows = [];
            foreach ($data[$catalog] as $key => $item) {
                $rows[] = ['key' => $key, ...$item];
            }
            $data[$catalog] = $rows;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $requiredKeys = [
            'project_types' => array_keys(ProjectEstimateSettings::PROJECT_TYPES),
            'timelines' => array_keys(ProjectEstimateSettings::TIMELINES),
            'options' => array_keys(ProjectEstimateSettings::OPTIONS),
        ];

        foreach ($requiredKeys as $catalog => $required) {
            $items = [];
            foreach ($data[$catalog] as $rowKey => $item) {
                $stateKey = array_keys($this->data[$catalog])[$rowKey] ?? $rowKey;
                $key = $item['key'];
                if (isset($items[$key])) {
                    throw ValidationException::withMessages([
                        "data.{$catalog}.{$stateKey}.key" => 'Cet identifiant est déjà utilisé.',
                    ]);
                }

                if ($catalog === 'project_types' && $item['base_max'] < $item['base_min']) {
                    throw ValidationException::withMessages([
                        "data.{$catalog}.{$stateKey}.base_max" => 'Le budget maximum doit être supérieur ou égal au minimum.',
                    ]);
                }

                unset($item['key']);
                foreach (['base_min', 'base_max', 'cost', 'weeks'] as $field) {
                    if (isset($item[$field])) {
                        $item[$field] = (int) $item[$field];
                    }
                }
                foreach (['multiplier', 'duration_multiplier'] as $field) {
                    if (isset($item[$field])) {
                        $item[$field] = (float) $item[$field];
                    }
                }
                $items[$key] = $item;
            }

            if (array_diff($required, array_keys($items)) !== []) {
                throw ValidationException::withMessages([
                    "data.{$catalog}" => 'Conservez les identifiants des éléments de base pour préserver les demandes existantes.',
                ]);
            }
            $data[$catalog] = $items;
        }

        $data['promotion_percent'] = (int) $data['promotion_percent'];

        return $data;
    }
}
