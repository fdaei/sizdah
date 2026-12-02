<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Seo\SectionSeoAnalyzer;
use App\Support\WebDesignContent;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;

final class WebDesignForm
{
    public static function initialFormState(string $locale): array
    {
        $content = WebDesignContent::resolve(null, $locale, WebDesignContent::sharedCta($locale));

        // A live layout change injects raw form state. Simple repeaters normally
        // wrap each saved scalar when the form hydrates.
        foreach ($content['overview']['entries'] as &$entry) {
            $entry['paragraphs'] = array_map(fn (string $text): array => ['paragraph' => $text], $entry['paragraphs']);
        }
        unset($entry);

        $content['overview']['feature_paragraphs'] = array_map(
            fn (string $text): array => ['paragraph' => $text], $content['overview']['feature_paragraphs'],
        );
        foreach ($content['offerings']['items'] as &$card) {
            $card['items'] = array_map(fn (string $text): array => ['item' => $text], $card['items']);
        }
        unset($card);

        return $content;
    }

    public static function fields(string $locale): array
    {
        $prefix = "translations.{$locale}.detail_content";

        return [
            self::section($prefix, $locale, 'hero', 'معرفی و دکمه‌های اصلی', [
                self::text('eyebrow', 'برچسب بالای عنوان'),
                self::link('consultation', 'درخواست مشاوره'),
                self::link('projects', 'مشاهدهٔ نمونه‌کارها'),
            ]),
            self::section($prefix, $locale, 'audio', 'معرفی صوتی', [
                self::text('title', 'عنوان بخش'),
                FileUpload::make('file_path')->label('فایل صوتی')->disk('public')->directory('services/audio')
                    ->acceptedFileTypes(['audio/mpeg', 'audio/mp4', 'audio/ogg', 'audio/wav', 'audio/x-wav', 'audio/webm', 'audio/aac']),
                TextInput::make('url')->label('نشانی مستقیم فایل صوتی')->url()->maxLength(500)
                    ->helperText('اگر فایل بارگذاری شده باشد، همان فایل پخش می‌شود.'),
            ]),
            self::section($prefix, $locale, 'overview', 'متن معرفی و تصویر', [
                self::list('entries', 'بخش‌های متنی', 'title', [
                    self::text('title', 'عنوان')->required(),
                    self::paragraphs('paragraphs'),
                ]),
                self::text('feature_title', 'عنوان بخش تصویری'),
                self::paragraphs('feature_paragraphs'),
                Grid::make(2)->schema([self::image('image_path', 'تصویر همراه متن'), self::text('image_alt', 'متن جایگزین تصویر')]),
                self::link('link', 'دکمهٔ ادامه'),
            ]),
            self::section($prefix, $locale, 'packages', 'پکیج‌ها و جدول مقایسه', [
                ...self::heading(),
                self::text('tag', 'برچسب پکیج‌ها'),
                Grid::make(2)->schema([self::text('starting_price', 'توضیح قیمت'), self::text('price_unit', 'واحد قیمت')]),
                self::link('contact', 'دکمهٔ مشاورهٔ پکیج‌ها'),
                self::list('columns', 'سه ستون جدول', 'name', [
                    self::text('name', 'نام پکیج')->required(),
                    self::text('price', 'قیمت', 60)->required(),
                    Textarea::make('description')->label('توضیح پکیج')->rows(2),
                    Toggle::make('featured')->label('برجسته کردن دکمهٔ این پکیج'),
                ])->minItems(3)->maxItems(3)->addable(false)->deletable(false)->reorderable(false),
                self::list('comparison', 'گروه‌های مقایسه', 'name', [
                    self::text('name', 'عنوان گروه')->required(),
                    self::list('rows', 'ردیف‌ها', 'label', [
                        self::text('label', 'عنوان ویژگی')->required(),
                        Grid::make(3)->schema(array_map(fn (int $number) => self::text("column_{$number}", "ستون {$number}", 50)
                            ->placeholder('✓، — یا مقدار دلخواه'), range(1, 3))),
                    ]),
                ]),
            ]),
            self::section($prefix, $locale, 'projects', 'نمونه‌کارها', [
                ...self::heading(),
                self::list('items', 'تصاویر نمونه‌کار', 'alt', [
                    Select::make('asset')->label('تصویر پیش‌فرض طرح')->options(WebDesignContent::PROJECT_ART)->native(false),
                    self::image('image_path', 'تصویر نمونه‌کار'),
                    self::text('alt', 'نام و متن جایگزین تصویر')->required(),
                    self::url('url', 'پیوند نمونه‌کار'),
                ]),
                self::link('link', 'دکمهٔ نمونه‌کارهای بیشتر'),
            ]),
            self::section($prefix, $locale, 'offerings', 'خدمات و هویت بصری', [
                ...self::heading(),
                self::list('items', 'کارت‌های خدمات', 'title', [
                    self::text('title', 'عنوان کارت')->required(),
                    Textarea::make('description')->label('توضیح کارت')->rows(2),
                    Repeater::make('items')->label('ویژگی‌های کارت')->simple(self::text('item', 'ویژگی')->required())->defaultItems(0),
                ]),
            ]),
            self::section($prefix, $locale, 'faq', 'پرسش‌های متداول', [
                ...self::heading(),
                self::list('items', 'پرسش و پاسخ', 'question', [
                    self::text('question', 'پرسش')->required(),
                    Textarea::make('answer')->label('پاسخ')->required()->rows(3),
                ]),
            ]),
            self::section($prefix, $locale, 'reviews', 'نظرهای مشتریان و فرم ثبت نظر', [
                ...self::heading(),
                self::text('form_title', 'عنوان فرم'),
                Textarea::make('form_description')->label('توضیح فرم')->rows(2),
                Grid::make(2)->schema([
                    self::text('rating_label', 'برچسب امتیاز'),
                    self::text('name_label', 'برچسب نام'),
                    self::text('brand_label', 'برچسب نام برند'),
                    self::text('message_label', 'برچسب پیام'),
                    self::text('submit_label', 'متن دکمهٔ ثبت نظر'),
                    self::text('more_label', 'متن مشاهدهٔ نظرهای بیشتر'),
                    self::text('moderation', 'پیام بررسی پیش از انتشار'),
                    self::text('empty_label', 'پیام حالت بدون نظر'),
                ]),
            ])->description('تأیید و انتشار نظرهای ثبت‌شده از بخش «امتیاز خدمات» انجام می‌شود.'),
            self::section($prefix, $locale, 'final_cta', 'دعوت به همکاری', [
                ...self::heading(),
                self::text('subtitle', 'متن زیر دکمه‌ها'),
                self::link('button', 'دکمهٔ اصلی'),
                self::link('secondary', 'دکمهٔ دوم'),
                Grid::make(2)->schema([self::image('image_path', 'تصویر دعوت به همکاری'), self::text('image_alt', 'متن جایگزین تصویر')]),
            ]),
        ];
    }

    private static function section(string $prefix, string $locale, string $key, string $label, array $fields): Section
    {
        $path = "{$prefix}.{$key}";

        return Section::make($label)->collapsible()->collapsed()->schema([
            ...($key === 'hero' ? [] : [
                Toggle::make("{$path}.enabled")->label('نمایش در سایت')->default($key !== 'final_cta')->live(),
            ]),
            Grid::make(1)->statePath($path)->schema([
                ...$fields,
                self::text('focus_keyword', 'عبارت کلیدی بخش', 160)
                    ->helperText('برای بررسی عنوان، متن و تصویر همین بخش استفاده می‌شود.')
                    ->live(onBlur: true),
            ]),
            Placeholder::make("{$locale}_{$key}_seo_feedback")
                ->label('بررسی سئوی بخش')
                ->content(function (Get $get) use ($path, $locale, $key): string {
                    $section = $get($path) ?? [];
                    $translation = $get("translations.{$locale}") ?? [];
                    [$heading, $items, $image] = WebDesignContent::seoInput($key, $section, $locale, $translation);
                    $result = SectionSeoAnalyzer::analyze($heading, $items, $locale, $image, $get("seo.{$locale}.focus_keyword"));

                    return $result['score'].' از ۱۰۰ · '.implode(' ', array_column(array_slice($result['checks'], 0, 3), 'text'));
                }),
        ]);
    }

    private static function heading(): array
    {
        return [
            self::text('eyebrow', 'برچسب بالای عنوان'),
            self::text('title', 'عنوان بخش'),
            Textarea::make('description')->label('توضیح بخش')->rows(2),
        ];
    }

    private static function text(string $name, string $label, int $length = 300): TextInput
    {
        return TextInput::make($name)->label($label)->maxLength($length);
    }

    private static function url(string $name, string $label): TextInput
    {
        return self::text($name, $label, 500)
            ->rule('regex:~^(?:https?://[^\s]+|/(?!/)[^\s]*|#[^\s]*)$~iu')
            ->helperText('نشانی کامل، مسیر داخلی با / یا شناسهٔ بخش با #.');
    }

    private static function link(string $key, string $label): Grid
    {
        return Grid::make(2)->schema([
            self::text($key.'_label', 'متن '.$label, 100),
            self::url($key.'_url', 'پیوند '.$label),
        ]);
    }

    private static function list(string $name, string $label, string $title, array $schema): Repeater
    {
        return Repeater::make($name)->label($label)->schema($schema)->defaultItems(0)
            ->itemLabel(fn (array $state): ?string => $state[$title] ?? null)->reorderableWithButtons();
    }

    private static function paragraphs(string $name): Repeater
    {
        return Repeater::make($name)->label('بندهای متن')->defaultItems(0)
            ->simple(Textarea::make('paragraph')->label('یک بند')->rows(3)->required());
    }

    private static function image(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)->label($label)->image()->imageEditor()
            ->disk('public')->directory('services/detail');
    }
}
