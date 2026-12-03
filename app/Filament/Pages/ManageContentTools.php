<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\ContentTools;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

/** Global switches for the article pipeline: table of contents + auto internal links. */
final class ManageContentTools extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-list-bullet';

    protected static ?int $navigationSort = 90;

    protected static string $view = 'filament.pages.manage-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.groups.Content');
    }

    public static function getNavigationLabel(): string
    {
        return 'Table of contents and linking';
    }

    public function getTitle(): string
    {
        return 'Table of contents and internal linking';
    }

    public function mount(): void
    {
        $this->form->fill(collect(ContentTools::DEFAULTS)->map(fn (mixed $d, string $k): mixed => ContentTools::get($k))->all());
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Section::make('Table of Contents')->columns(2)->schema([
                Toggle::make('toc_enabled')->label('Generate a table of contents for articles')
                    ->helperText('Override this setting in the article editor.'),
                Toggle::make('toc_collapsed')->label('Collapse by default'),
                TextInput::make('toc_min_headings')->label('Minimum headings required')->numeric()->minValue(1)->maxValue(20)->required(),
                CheckboxList::make('toc_levels')->label('Heading levels')->options(['h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4'])->columns(3)->required(),
            ]),
            Section::make('Automatic internal linking')->columns(2)->schema([
                Toggle::make('autolink_enabled')->label('Active')
                    ->helperText('Manage keywords under SEO → Automatic internal linking.'),
                TextInput::make('autolink_max_total')->label('Maximum automatic links per article')->numeric()->minValue(0)->maxValue(50)->required(),
            ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        DB::transaction(function () use ($state): void {
            foreach (ContentTools::DEFAULTS as $key => $default) {
                $value = $state[$key] ?? $default;
                if (in_array($key, ['toc_min_headings', 'autolink_max_total'], true)) {
                    $value = (int) $value;
                }
                Setting::query()->updateOrCreate(
                    ['key' => $key],
                    ['group' => 'content_tools', 'is_translatable' => false, 'value' => ['value' => $value]],
                );
            }
        });

        Notification::make()->title('Saved')->success()->send();
    }
}
