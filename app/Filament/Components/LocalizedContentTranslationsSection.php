<?php

namespace App\Filament\Components;

use App\Models\LocalizedContentTranslation;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;

class LocalizedContentTranslationsSection
{
    /** @param class-string<Model> $modelClass */
    public static function make(string $modelClass): Section
    {
        $fields = config("localized_content.models.{$modelClass}", []);

        return Section::make(__('Traductions par langue'))
            ->description(__('Ajoutez une version relue pour chaque langue. Seules les versions publiées sont visibles sur le site.'))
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
                        Grid::make(2)
                            ->schema(self::makeTranslationFields($fields)),
                    ])
                    ->columns(1)
                    ->reorderable(false)
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => isset($state['locale'])
                        ? strtoupper((string) $state['locale']).' · '.(($state['status'] ?? 'draft') === 'published' ? __('Publié') : __('Brouillon'))
                        : null),
            ]);
    }

    /**
     * @param  array<string, array{label: string, type: string, attachments_disk?: string, attachments_directory?: string}>  $fields
     * @return array<int, TextInput|Textarea|RichEditor|TagsInput>
     */
    private static function makeTranslationFields(array $fields): array
    {
        $components = [];

        foreach ($fields as $name => $field) {
            $path = "data.{$name}";
            $label = __($field['label']);

            $component = match ($field['type']) {
                'text' => TextInput::make($path)->label($label)->maxLength(1000),
                'textarea' => Textarea::make($path)->label($label)->rows(4),
                'rich_json' => RichEditor::make($path)
                    ->label($label)
                    ->json()
                    ->fileAttachmentsDisk($field['attachments_disk'] ?? 'public')
                    ->fileAttachmentsDirectory($field['attachments_directory'] ?? 'localized-content')
                    ->columnSpanFull(),
                'rich_html' => RichEditor::make($path)
                    ->label($label)
                    ->fileAttachmentsDisk($field['attachments_disk'] ?? 'public')
                    ->fileAttachmentsDirectory($field['attachments_directory'] ?? 'localized-content')
                    ->columnSpanFull(),
                'tags' => TagsInput::make($path)->label($label)->columnSpanFull(),
                default => null,
            };

            if ($component !== null) {
                $components[] = $component;
            }
        }

        return $components;
    }
}
