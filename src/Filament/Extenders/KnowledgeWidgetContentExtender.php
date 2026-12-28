<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Filament\Extenders;

use Capell\LayoutBuilder\Contracts\Extenders\WidgetContentExtender;
use Capell\LayoutBuilder\Filament\Components\Forms\Widget\WidgetPart;
use Capell\LayoutBuilder\Filament\Components\Forms\Widget\WidgetPicture;
use Capell\LayoutBuilder\Filament\Components\Forms\WidgetFileUpload;
use Capell\ThemeKnowledge\Enums\WidgetComponentEnum;
use Capell\ThemeKnowledge\Filament\Support\StoredContent;
use Capell\ThemeKnowledge\Support\PictureLinks;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Override;

/**
 * What an owner fills in for each of this theme's sections, in the visual editor and on the widget's own screen.
 *
 * Every field may stay empty: the section then leaves that part out. A repeater saves only what it has a field for, so
 * a stored key without a field of its own is kept in a hidden one. Every rule is for a value that the owner changes, so
 * content that is older than the rule can still be saved: see {@see StoredContent}.
 */
final class KnowledgeWidgetContentExtender implements WidgetContentExtender
{
    private const string LINK_PATTERN = '/^(?:\/(?!\/)|#|https?:\/\/|mailto:|tel:)/i';

    /** @return list<Component> */
    #[Override]
    public function contentComponents(Schema $schema, string $component): array
    {
        return match (WidgetComponentEnum::tryFrom($component)) {
            WidgetComponentEnum::PictureLinks => $this->pictureLinks(),
            WidgetComponentEnum::SearchSpotlightHero => $this->opening(),
            WidgetComponentEnum::CalloutAdmonitionSystem => $this->notes(),
            WidgetComponentEnum::VersionChangelogSurfaces => $this->changes(),
            WidgetComponentEnum::ApiReferenceParameterTable => $this->parameters(),
            WidgetComponentEnum::DocTreeSidebar => $this->pageMenu(),
            WidgetComponentEnum::InArticleTocScrollSpy => $this->headings(),
            WidgetComponentEnum::FeedbackFooter => $this->feedback(),
            null => [],
        };
    }

    /** The rules of a field hold for a value that the owner changes, never for the one that is stored. */
    private static function isChanged(Field $component): bool
    {
        return ! StoredContent::isUnchanged($component);
    }

    /** @return list<Component> */
    private function pictureLinks(): array
    {
        return [
            $this->line('meta.heading', 'heading')->helperText($this->word('picture_links_heading_hint')),
            $this->list('meta.items', 'panels', 'add_panel', [
                $this->line('heading', 'panel_heading', 80),
                WidgetPicture::make(
                    WidgetFileUpload::make('pictureUpload')
                        ->label($this->word('picture'))
                        ->helperText($this->word('picture_hint'))
                        ->disk(PictureLinks::DISK)
                        ->directory('theme-knowledge')
                        ->visibility('public')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']),
                    description: [$this->line('pictureAlt', 'picture_alt')->helperText($this->word('picture_alt_hint'))],
                    more: [
                        Select::make('pictureFocus')
                            ->label($this->word('picture_focus'))
                            ->options(['start' => $this->word('focus_start'), 'end' => $this->word('focus_end')])
                            ->placeholder($this->word('focus_middle'))
                            ->native(false),
                    ],
                    address: 'picture',
                ),
                Hidden::make('picture'),
                $this->list('links', 'links', 'add_link', $this->labelAndLink(), 'label', PictureLinks::MOST_LINKS),
            ], 'heading', PictureLinks::MOST_PANELS)
                ->defaultItems(2)
                ->minItems(static fn (Repeater $component): int => min(2, max(0, StoredContent::rows($component) ?: 2))),
        ];
    }

    /** @return list<Component> */
    private function opening(): array
    {
        $hasHeading = static fn (Get $get): bool => $get('meta.variant') !== 'compact';
        $isGuide = static fn (Get $get): bool => $get('meta.variant') === 'article';
        $isLarge = static fn (Get $get): bool => ! in_array($get('meta.variant'), ['compact', 'article'], true);

        return [
            WidgetPart::onlyWhen(
                $this->line('meta.heading', 'heading')
                    ->helperText(static fn (Get $get): ?string => $get('meta.variant') === 'article' ? (string) trans('capell-theme-knowledge::widget_form.article_heading_hint') : null),
                $hasHeading,
            ),
            WidgetPart::onlyWhen($this->paragraph('meta.summary', 'summary'), $hasHeading),
            $this->list('meta.quickLinks', 'quick_links', 'add_link', [
                $this->line('tag', 'link_tag', 40),
                ...$this->labelAndLink(),
            ], 'label', 10),
            WidgetPart::group($this->word('last_checked'), [
                $this->line('meta.checkedOn', 'checked_on', 40)->type('date'),
                $this->line('meta.checkedBy', 'checked_by'),
            ], $isGuide),
            WidgetPart::group($this->word('page_menu'), [
                $this->line('meta.treeHeading', 'menu_heading'),
                $this->style(['nested' => 'style_nested', 'flat-groups' => 'style_flat_groups'], 'meta.treeVariant', 'menu_style'),
                $this->pageTree()->helperText($this->word('opening_menu_hint')),
            ], $isLarge),
            WidgetPart::group($this->word('example_part'), [
                $this->line('meta.artefact.label', 'example_heading'),
                $this->paragraph('meta.artefact.lines', 'example', 5000)
                    ->helperText($this->word('example_hint'))
                    ->rows(8)
                    ->formatStateUsing(static fn (mixed $state): mixed => is_array($state) ? implode("\n", array_filter($state, is_string(...))) : $state)
                    // Saving asks for this more than once, and finds the lines already apart the second time.
                    ->dehydrateStateUsing(static fn (mixed $state): array => match (true) {
                        is_array($state) => array_values($state),
                        is_string($state) && trim($state) !== '' => explode("\n", str_replace("\r\n", "\n", $state)),
                        default => [],
                    }),
            ], $isLarge),
            WidgetPart::look(
                $this->style(['full' => 'style_full', 'compact' => 'style_compact', 'article' => 'style_article']),
                WidgetPart::onlyWhen($this->line('meta.eyebrow', 'small_line', 120), $hasHeading),
            ),
        ];
    }

    /** @return list<Component> */
    private function notes(): array
    {
        $isBand = static fn (Get $get): bool => $get('meta.variant') === 'phone';
        $isNotes = static fn (Get $get): bool => $get('meta.variant') !== 'phone';

        return [
            WidgetPart::onlyWhen($this->line('meta.heading', 'heading'), $isBand),
            WidgetPart::onlyWhen($this->paragraph('meta.text', 'text', 300), $isBand),
            WidgetPart::onlyWhen(
                $this->line('meta.phone', 'phone', 40)
                    ->tel()
                    ->regex(static fn (TextInput $component): ?string => self::isChanged($component) ? $component->getTelRegex() : null),
                $isBand,
            ),
            WidgetPart::onlyWhen($this->list('meta.admonitions', 'notes', 'add_note', [
                Select::make('kind')
                    ->label($this->word('note_kind'))
                    ->options([
                        'note' => __('capell-theme-knowledge::sections.admonitions.label_note'),
                        'tip' => __('capell-theme-knowledge::sections.admonitions.label_tip'),
                        'warning' => __('capell-theme-knowledge::sections.admonitions.label_warning'),
                        'danger' => __('capell-theme-knowledge::sections.admonitions.label_danger'),
                    ])
                    ->in(static fn (Select $component): array => ['note', 'tip', 'warning', 'danger', ...(StoredContent::isUnchanged($component) ? [$component->getRawState()] : [])])
                    ->default('note')
                    ->selectablePlaceholder(false)
                    ->native(false),
                $this->paragraph('body', 'text', 1000),
            ], 'body'), $isNotes),
            WidgetPart::look($this->style(['block' => 'style_block', 'inline' => 'style_inline', 'phone' => 'style_phone'])),
        ];
    }

    /** @return list<Component> */
    private function changes(): array
    {
        return [
            $this->line('meta.heading', 'heading'),
            $this->paragraph('meta.summary', 'summary'),
            $this->list('meta.entries', 'entries', 'add_entry', [
                $this->line('version', 'version', 40)->helperText($this->word('version_hint')),
                Select::make('changeType')
                    ->label($this->word('change_type'))
                    ->options([
                        'breaking' => __('capell-theme-knowledge::sections.changelog.flag_breaking'),
                        'minor' => __('capell-theme-knowledge::sections.changelog.flag_minor'),
                        'patch' => __('capell-theme-knowledge::sections.changelog.flag_patch'),
                        'none' => $this->word('change_none'),
                    ])
                    ->in(static fn (Select $component): array => ['breaking', 'minor', 'patch', 'none', ...(StoredContent::isUnchanged($component) ? [$component->getRawState()] : [])])
                    ->default('none')
                    ->selectablePlaceholder(false)
                    ->native(false),
                $this->line('title', 'entry_title'),
                $this->paragraph('summary', 'text'),
                $this->link('url', 'link'),
            ], 'title'),
            WidgetPart::look($this->style(['rows' => 'style_rows', 'timeline' => 'style_timeline'])),
        ];
    }

    /** @return list<Component> */
    private function parameters(): array
    {
        return [
            $this->line('meta.heading', 'heading'),
            $this->paragraph('meta.summary', 'summary'),
            $this->list('meta.parameters', 'parameters', 'add_parameter', [
                $this->line('name', 'parameter_name'),
                $this->line('type', 'parameter_type', 80),
                Toggle::make('required')->label($this->word('parameter_required')),
                $this->paragraph('description', 'text', 1000),
            ], 'name', 100),
            $this->paragraph('meta.codeSample', 'code_sample', 5000)->rows(8),
            WidgetPart::look($this->style(['table' => 'style_table', 'cards' => 'style_cards'])),
        ];
    }

    /** @return list<Component> */
    private function pageMenu(): array
    {
        return [
            $this->line('meta.heading', 'heading'),
            $this->pageTree(),
            WidgetPart::look($this->style(['nested' => 'style_nested', 'flat-groups' => 'style_flat_groups'])),
        ];
    }

    private function pageTree(): Repeater
    {
        return $this->list('meta.tree', 'menu_groups', 'add_menu_group', [
            ...$this->labelAndLink(),
            $this->list('children', 'menu_pages', 'add_page', [
                ...$this->labelAndLink(),
                Hidden::make('children'),
            ], 'label', 100),
        ], 'label', 100);
    }

    /** @return list<Component> */
    private function headings(): array
    {
        return [
            $this->line('meta.heading', 'heading'),
            $this->list('meta.items', 'headings', 'add_heading', [
                $this->line('label', 'label'),
                $this->line('anchor', 'anchor')->helperText($this->word('anchor_hint')),
            ], 'label', 60),
            WidgetPart::look($this->style(['rail' => 'style_rail', 'inline' => 'style_box'])),
        ];
    }

    /** @return list<Component> */
    private function feedback(): array
    {
        return [
            $this->line('meta.heading', 'heading'),
            $this->list('meta.reasons', 'reasons', 'add_reason', [
                $this->line('label', 'reason', 120),
            ], 'label')
                // A reason may be stored as plain words.
                ->afterStateHydrated(static function (Repeater $component): void {
                    $reasons = $component->getRawState();
                    $component->rawState(array_map(
                        static fn (mixed $reason): mixed => is_string($reason) ? ['label' => $reason] : $reason,
                        is_array($reasons) ? $reasons : [],
                    ));
                    // Gives each row a key of its own, as every other list has.
                    $component->hydrateItems();
                }),
            $this->line('meta.knowledge_base_collection', 'collection')->helperText($this->word('feedback_hint')),
            $this->line('meta.knowledge_base_article', 'article'),
            WidgetPart::look($this->style(['simple' => 'style_simple', 'survey' => 'style_survey'])),
        ];
    }

    /** @return list<Component> */
    private function labelAndLink(): array
    {
        return [$this->line('label', 'label'), $this->link('url', 'link')];
    }

    private function line(string $path, string $word, int $length = 255): TextInput
    {
        return TextInput::make($path)->label($this->word($word))->maxLength($this->limit($length));
    }

    private function paragraph(string $path, string $word, int $length = 500): Textarea
    {
        return Textarea::make($path)->label($this->word($word))->rows(3)->maxLength($this->limit($length));
    }

    /** A page of this site, a full address, a phone number or an email address. */
    private function link(string $path, string $word): TextInput
    {
        return $this->line($path, $word, 2048)
            ->regex(static fn (Field $component): ?string => self::isChanged($component) ? self::LINK_PATTERN : null)
            ->validationMessages(['regex' => $this->word('link_invalid')]);
    }

    /** @param  array<string, string>  $options  the stored variant and the word for it */
    private function style(array $options, string $path = 'meta.variant', string $word = 'style'): Select
    {
        return Select::make($path)
            ->label($this->word($word))
            ->options(array_map($this->word(...), $options))
            ->in(static fn (Select $component): array => [...array_keys($options), ...(StoredContent::isUnchanged($component) ? [$component->getRawState()] : [])])
            ->default(array_key_first($options))
            ->selectablePlaceholder(false)
            ->native(false)
            ->live();
    }

    /** @param  list<Component>  $fields */
    private function list(string $path, string $word, string $addWord, array $fields, string $titleField, int $most = 50): Repeater
    {
        return Repeater::make($path)
            ->label($this->word($word))
            ->schema($fields)
            ->addActionLabel($this->word($addWord))
            ->defaultItems(0)
            ->maxItems($this->limit($most))
            ->reorderable()
            ->collapsed()
            ->itemLabel(static fn (array $state): ?string => is_string($state[$titleField] ?? null) && $state[$titleField] !== '' ? $state[$titleField] : null);
    }

    /** A limit that a stored value may pass, or a stored list may already be past. */
    private function limit(int $limit): Closure
    {
        return static fn (Field $component): ?int => match (true) {
            $component instanceof Repeater => max($limit, StoredContent::rows($component)),
            default => self::isChanged($component) ? $limit : null,
        };
    }

    private function word(string $key): string
    {
        return (string) __('capell-theme-knowledge::widget_form.' . $key);
    }
}
