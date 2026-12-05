<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Translations\ServiceTranslation;
use App\Support\Preview;
use App\Traits\HasSeo;
use App\Traits\HasTranslations;
use App\Traits\OptimizesImages;
use App\Traits\Publishable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A service offering.
 *
 * Figma: Services page 1323:7189 renders these as alternating full-width
 * sections; the Home services cloud 1419:9279 renders the `show_on_home`
 * subset as chips.
 *
 * The slug identifies the public detail route and the in-page anchor.
 * Services remain independently manageable: sortable, publishable,
 * translatable, soft-deletable, and attachable to Projects.
 */
final class Service extends Model
{
    use HasFactory;
    use HasSeo;
    use HasTranslations;
    use Publishable;
    use SoftDeletes;
    use OptimizesImages;

    public const WEB_DESIGN_SLUG = 'طراحی-و-توسعه-وب-سایت';

    public const WEB_DESIGN_LAYOUT = 'web-design';

    public const WEB_DESIGN_HERO = '/site/images/sizdah/services/web-design/hero.webp';

    /** @var list<string> Image columns that get responsive variants. */
    protected array $optimizedImages = ['image_path'];

    protected $fillable = [
        'status',
        'published_at',
        'sort_order',
        'show_on_home',
        'icon',
        'image_path',
        'detail_layout',
        'detail_status',
    ];

    /** @var array<int, string> */
    protected array $translatable = [
        'title',
        'slug',
        'description',
        'features',
        'image_alt',
        'detail_content',
    ];

    protected function casts(): array
    {
        return [
            'status' => PublicationStatus::class,
            'detail_status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'show_on_home' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function translationModel(): string
    {
        return ServiceTranslation::class;
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(ServiceRating::class);
    }

    /**
     * Whether the public detail page is live. A draft detail page keeps the
     * service listed on /services (with a disabled button) but answers 404,
     * except for the admin preview link of this exact record.
     */
    public function hasPublishedDetail(): bool
    {
        return $this->detail_status !== PublicationStatus::Draft
            || (string) Preview::allowedKey(self::class) === (string) $this->getKey();
    }

    /** Services whose detail page is live (or unlocked by an admin preview link). */
    public function scopeWithPublishedDetail(Builder $query): Builder
    {
        $previewKey = Preview::allowedKey(self::class);

        return $query->where(function (Builder $q) use ($previewKey): void {
            $q->where('detail_status', '!=', PublicationStatus::Draft->value);
            if ($previewKey !== null) {
                $q->orWhere($this->getQualifiedKeyName(), $previewKey);
            }
        });
    }

    public function usesWebDesignLayout(): bool
    {
        return $this->detail_layout === self::WEB_DESIGN_LAYOUT;
    }

    /**
     * Published services in display order, translations preloaded.
     */
    public function scopeForDisplay(Builder $query): Builder
    {
        return $query
            ->published()
            ->withTranslations()
            ->orderBy('sort_order');
    }

    public function scopeOnHome(Builder $query): Builder
    {
        return $query->where('show_on_home', true);
    }

    /**
     * In-page anchor target used by the Services page and Home chips.
     */
    public function anchor(?string $locale = null): string
    {
        return (string) $this->getTranslation('slug', $locale);
    }

    public function url(?string $locale = null, bool $absolute = true): string
    {
        $locale ??= app()->getLocale();

        return route('services.show', ['service' => $this->getTranslation('slug', $locale)], $absolute);
    }
}
