<?php

namespace App\Filament\Resources\NewsletterCampaigns\Schemas;

use App\Models\Newsletter;
use App\Models\NewsletterCampaign;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class NewsletterCampaignForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Campagne')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Paramètres')
                            ->icon('heroicon-o-cog-6-tooth')
                            ->schema([
                                TextInput::make('titre')
                                    ->label('Titre de la campagne')
                                    ->required()
                                    ->prefixIcon('heroicon-m-megaphone')
                                    ->columnSpanFull(),

                                TextInput::make('sujet')
                                    ->label("Sujet de l'email")
                                    ->required()
                                    ->prefixIcon('heroicon-m-envelope')
                                    ->columnSpanFull(),

                                Select::make('status')
                                    ->label('Statut')
                                    ->options(NewsletterCampaign::getStatuses())
                                    ->default(NewsletterCampaign::STATUS_BROUILLON)
                                    ->required()
                                    ->native(false)
                                    ->prefixIcon('heroicon-m-flag'),

                                DateTimePicker::make('scheduled_at')
                                    ->label("Date d'envoi programmé")
                                    ->native(false)
                                    ->prefixIcon('heroicon-m-clock'),
                            ])->columns(2),

                        Tab::make('Contenu')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Select::make('cree_par')
                                    ->label('Auteur')
                                    ->relationship('creePar', 'name')
                                    ->preload()
                                    ->searchable(),
                                RichEditor::make('contenu_html')
                                    ->label('Contenu HTML')
                                    ->required()
                                    ->columnSpanFull()
                                    ->resizableImages()
                                    ->textColors(self::richEditorTextColors())
                                    ->toolbarButtons(self::richEditorToolbarButtons())
                                    ->floatingToolbars(self::richEditorFloatingToolbars()),

                                Textarea::make('contenu_text')
                                    ->label('Contenu texte (fallback)')
                                    ->columnSpanFull()
                                    ->rows(6)
                                    ->helperText('Version texte brut pour les clients email qui ne supportent pas le HTML.'),
                            ]),

                        Tab::make('Audience')
                            ->icon('heroicon-o-user-group')
                            ->schema([
                                Section::make('Segmentation intelligente')
                                    ->description('Ciblez automatiquement vos abonnés actifs selon leurs centres d’intérêt, fréquence et date d’inscription.')
                                    ->schema([
                                        CheckboxList::make('segments_cibles.categories')
                                            ->label('Thématiques ciblées (vide = tous les abonnés)')
                                            ->options([
                                                'formations' => 'Nouvelles formations',
                                                'projets' => 'Études de cas & projets',
                                                'articles' => 'Articles techniques',
                                                'evenements' => 'Webinaires & ateliers',
                                            ])
                                            ->columns(2)
                                            ->live()
                                            ->columnSpanFull(),

                                        Grid::make(3)
                                            ->schema([
                                                Select::make('segments_cibles.frequence')
                                                    ->label('Fréquence souhaitée')
                                                    ->options([
                                                        'toutes' => 'Toutes les fréquences',
                                                        'hebdomadaire' => 'Hebdomadaire uniquement',
                                                        'mensuel' => 'Mensuel uniquement',
                                                    ])
                                                    ->default('toutes')
                                                    ->native(false)
                                                    ->live(),

                                                DatePicker::make('segments_cibles.date_inscription_min')
                                                    ->label('Inscrits depuis le')
                                                    ->native(false)
                                                    ->live(),

                                                DatePicker::make('segments_cibles.date_inscription_max')
                                                    ->label('Inscrits jusqu’au')
                                                    ->native(false)
                                                    ->live(),
                                            ]),

                                        Placeholder::make('estimated_audience')
                                            ->label('Audience estimée (abonnés confirmés)')
                                            ->content(function (Get $get): string {
                                                $campaign = new NewsletterCampaign([
                                                    'segments_cibles' => [
                                                        'categories' => $get('segments_cibles.categories') ?? [],
                                                        'frequence' => $get('segments_cibles.frequence') ?? 'toutes',
                                                        'date_inscription_min' => $get('segments_cibles.date_inscription_min'),
                                                        'date_inscription_max' => $get('segments_cibles.date_inscription_max'),
                                                    ],
                                                ]);

                                                $count = $campaign->estimatedRecipientsCount();
                                                $total = Newsletter::actifs()->count();

                                                return "{$count} destinataire(s) ciblé(s) sur {$total} abonné(s) actif(s)";
                                            })
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Statistiques')
                            ->icon('heroicon-o-chart-bar')
                            ->schema([
                                Section::make('Métriques de performance')
                                    ->columns(4)
                                    ->schema([
                                        Placeholder::make('total_envoyes_display')
                                            ->label('Envoyés')
                                            ->content(fn ($record) => $record?->total_envoyes ?? 0),
                                        Placeholder::make('total_ouverts_display')
                                            ->label('Ouverts')
                                            ->content(fn ($record) => ($record?->total_ouverts ?? 0)),
                                        // ->content(fn ($record) => ($record?->total_ouverts ?? 0).' ('.($record?->taux_ouverture ?? 0).'%)'),
                                        Placeholder::make('total_clics_display')
                                            ->label('Clics')
                                            ->content(fn ($record) => ($record?->total_clics ?? 0)),
                                        // ->content(fn ($record) => ($record?->total_clics ?? 0).' ('.($record?->taux_clic ?? 0).'%)'),
                                        Placeholder::make('total_desabonnements_display')
                                            ->label('Désabonnements')
                                            ->content(fn ($record) => ($record?->total_desabonnements ?? 0).' ('.($record?->taux_desabonnement ?? 0).'%)'),
                                        DateTimePicker::make('sent_at')
                                            ->label('Envoyé le')
                                            ->disabled()
                                            ->dehydrated(false),
                                        KeyValue::make('statistiques')
                                            ->label('Statistiques détaillées')
                                            ->disabled()
                                            ->dehydrated(false)
                                            ->columnSpanFull(),
                                        KeyValue::make('metadata')
                                            ->label('Métadonnées techniques')
                                            ->disabled()
                                            ->dehydrated(false)
                                            ->columnSpanFull(),
                                    ]),
                            ])
                            ->visible(fn ($record) => $record !== null),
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
