<?php

namespace App\Filament\Resources\Faqs\Schemas;

use App\Models\LocalizedContentTranslation;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('Contenu de la FAQ'))
                    ->icon('heroicon-o-question-mark-circle')
                    ->schema([
                        TextInput::make('question')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->live()
                            ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),

                        RichEditor::make('answer')
                            ->required()
                            ->columnSpanFull()
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('faqs')
                            ->textColors(self::richEditorTextColors())
                            ->toolbarButtons(self::richEditorToolbarButtons())
                            ->floatingToolbars(self::richEditorFloatingToolbars()),
                    ]),

                Section::make(__('Traductions par langue'))
                    ->description(__('Publiez une traduction après l’avoir relue. Sans traduction publiée, le contenu français reste affiché.'))
                    ->icon('heroicon-o-language')
                    ->schema([
                        Repeater::make('localizedContentTranslations')
                            ->label(__('Versions traduites'))
                            ->relationship()
                            ->defaultItems(0)
                            ->maxItems(2)
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Select::make('locale')
                                            ->label(__('Langue'))
                                            ->options([
                                                'fr' => __('Français'),
                                                'en' => __('Anglais'),
                                            ])
                                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                            ->native(false)
                                            ->required(),
                                        Select::make('status')
                                            ->label(__('Statut de publication'))
                                            ->options([
                                                LocalizedContentTranslation::STATUS_DRAFT => __('Brouillon'),
                                                LocalizedContentTranslation::STATUS_PUBLISHED => __('Publié'),
                                            ])
                                            ->default(LocalizedContentTranslation::STATUS_DRAFT)
                                            ->native(false)
                                            ->required(),
                                    ]),
                                TextInput::make('data.question')
                                    ->label(__('Question traduite'))
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                RichEditor::make('data.answer')
                                    ->label(__('Réponse traduite'))
                                    ->columnSpanFull()
                                    ->fileAttachmentsDisk('public')
                                    ->fileAttachmentsDirectory('faqs')
                                    ->textColors(self::richEditorTextColors())
                                    ->toolbarButtons(self::richEditorToolbarButtons())
                                    ->floatingToolbars(self::richEditorFloatingToolbars()),
                            ])
                            ->columns(1)
                            ->reorderable(false)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => isset($state['locale'])
                                ? strtoupper((string) $state['locale']).' · '.(($state['status'] ?? 'draft') === 'published' ? __('Publié') : __('Brouillon'))
                                : null),
                    ]),

                Section::make(__('Paramètres'))
                    ->icon('heroicon-o-cog-6-tooth')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Toggle::make('is_active')
                                    ->label(__('Actif'))
                                    ->default(true)
                                    ->onColor('success')
                                    ->offColor('danger'),

                                TextInput::make('sort_order')
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->label(__('Ordre d’affichage')),
                            ]),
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
