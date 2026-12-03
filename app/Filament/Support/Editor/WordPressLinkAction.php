<?php

declare(strict_types=1);

namespace App\Filament\Support\Editor;

use App\Models\Post;
use App\Models\Project;
use Filament\Forms\ComponentContainer;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Set;
use FilamentTiptapEditor\TiptapEditor;
use Illuminate\Support\HtmlString;

/**
 * WordPress-style link dialog for the Tiptap editor (replaces the plugin's
 * free-text `rel` box): URL, internal-content search, "open in new tab",
 * and nofollow / sponsored / ugc checkboxes. Registered via
 * config/filament-tiptap-editor.php `link_action`.
 *
 * Writes the same `insertFromAction` event as the stock action, so the
 * editor JS is unchanged.
 */
final class WordPressLinkAction extends Action
{
    private const REL_FLAGS = ['sponsored', 'ugc'];

    public static function getDefaultName(): ?string
    {
        return 'filament_tiptap_link';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->modalWidth('lg')
            ->arguments([
                'href' => '', 'id' => '', 'hreflang' => '', 'target' => '', 'rel' => '',
                'referrerpolicy' => '', 'as_button' => false, 'button_theme' => '',
            ])
            ->mountUsing(function (ComponentContainer $form, array $arguments): void {
                $rel = array_filter(explode(' ', (string) ($arguments['rel'] ?? '')));
                $form->fill([
                    'href' => $arguments['href'] ?? '',
                    'id' => $arguments['id'] ?? '',
                    'new_tab' => ($arguments['target'] ?? '') === '_blank',
                    'follow' => in_array('nofollow', $rel, true) ? 'nofollow' : 'follow',
                    'rel_flags' => array_values(array_intersect($rel, self::REL_FLAGS)),
                ]);
            })
            ->modalHeading(fn (array $arguments): string => blank($arguments['href'] ?? '') ? 'Insert link' : 'Edit link')
            ->form([
                Grid::make(1)->schema([
                    Select::make('internal')
                        ->label('Link to existing content')
                        ->placeholder('Search by article, project, or page title…')
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => self::search($search))
                        ->live()
                        ->afterStateUpdated(fn (?string $state, Set $set) => $state ? $set('href', $state) : null)
                        ->dehydrated(false),

                    TextInput::make('href')
                        ->label('URL')
                        ->extraInputAttributes(['dir' => 'ltr'])
                        ->requiredWithout('id')
                        ->validationAttribute('URL'),

                    Toggle::make('new_tab')
                        ->label('Open in new tab'),

                    Radio::make('follow')
                        ->label('follow / nofollow')
                        ->options([
                            'follow' => 'Follow',
                            'nofollow' => 'Nofollow',
                        ])
                        ->default('follow')
                        ->inline()
                        ->required(),

                    CheckboxList::make('rel_flags')
                        ->label('Other rel attributes')
                        ->options([
                            'sponsored' => 'Sponsored (paid placement)',
                            'ugc' => 'UGC (user-generated content)',
                        ])
                        ->helperText('Internal links usually need neither attribute.'),

                    TextInput::make('id')
                        ->label('Anchor ID')
                        ->extraInputAttributes(['dir' => 'ltr'])
                        ->helperText('Optional. Links to a section of the current page.'),
                ]),
            ])
            ->action(function (TiptapEditor $component, array $data, array $arguments): void {
                $rel = array_values(array_intersect((array) ($data['rel_flags'] ?? []), self::REL_FLAGS));
                // "follow" is the HTML default, so only nofollow is written out.
                if (($data['follow'] ?? 'follow') === 'nofollow') {
                    array_unshift($rel, 'nofollow');
                }
                if ($data['new_tab'] ?? false) {
                    $rel = [...$rel, 'noopener', 'noreferrer'];
                }

                $component->getLivewire()->dispatch(
                    event: 'insertFromAction',
                    type: 'link',
                    statePath: $component->getStatePath(),
                    href: (string) ($data['href'] ?? ''),
                    id: (string) ($data['id'] ?? ''),
                    hreflang: '',
                    target: ($data['new_tab'] ?? false) ? '_blank' : '',
                    rel: implode(' ', array_unique($rel)),
                    referrerpolicy: '',
                    as_button: false,
                    button_theme: '',
                    coordinates: $arguments['coordinates'] ?? [],
                );

                $component->state($component->getState());
            })
            ->extraModalFooterActions(fn (Action $action): array => ($action->getArguments()['href'] ?? '') !== '' ? [
                $action->makeModalSubmitAction('remove_link', [])
                    ->label('Remove link')
                    ->color('danger')
                    ->extraAttributes(fn (): array => [
                        'x-on:click' => new HtmlString("\$dispatch('unset-link', {'statePath': '{$action->getComponent()->getStatePath()}'}); close()"),
                        'style' => 'margin-inline-start: auto;',
                    ]),
            ] : []);
    }

    /**
     * Relative URLs so links survive a domain change and count as internal.
     *
     * @return array<string, string> url => label
     */
    private static function search(string $term): array
    {
        $term = trim($term);
        $results = [];

        $pages = [
            'home' => 'Home', 'about' => 'About', 'services' => 'Services', 'work.index' => 'Projects',
            'insights.index' => 'Articles', 'contact' => 'Contact',
        ];
        foreach ($pages as $route => $label) {
            if ($term === '' || stripos($label, $term) !== false) {
                $results[route($route, absolute: false)] = "Page: {$label}";
            }
        }

        $byTitle = fn ($q) => $q->where('title', 'like', "%{$term}%");

        Post::query()->with('translations')->whereHas('translations', $byTitle)->limit(10)->get()
            ->each(function (Post $p) use (&$results): void {
                $results[$p->url(config('locales.default'), false)] = 'Article: '.$p->getTranslation('title');
            });

        Project::query()->with('translations')->whereHas('translations', $byTitle)->limit(10)->get()
            ->each(function (Project $p) use (&$results): void {
                $results[$p->url(config('locales.default'), false)] = 'Project: '.$p->getTranslation('title');
            });

        return array_slice($results, 0, 25, true);
    }
}
