{{-- Figma 1369:4526 --}}
@php
    [
        'service' => $service,
        'content' => $content,
        'audioUrl' => $audioUrl,
        'portfolio' => $portfolio,
        'reviews' => $reviews,
        'testimonials' => $testimonials,
        'finalCta' => $finalCta,
    ] = $input;
    $copy = __('web_design');
    ['hero' => $hero, 'audio' => $audio, 'overview' => $overview, 'packages' => $packages,
        'projects' => $projects, 'offerings' => $offerings, 'faq' => $faq, 'reviews' => $reviewContent] = $content;
    $assets = \App\Support\WebDesignContent::ASSETS;
    $arrow = '/site/images/sizdah/shared/cta-arrow-cca5b7936f.svg';
    $button = fn (array $props) => \App\View\Site::render('Components/CtaButton', $props, $page);
    $eyebrow = fn (?string $text) => filled($text) ? \App\View\Site::render('Components/Eyebrow', [
        'as' => 'p', 'text' => $text, 'class' => 'font-display',
    ], $page) : '';
@endphp

<article class="web-design">
    <svg class="sr-only" aria-hidden="true" focusable="false">
        <symbol id="web-design-check" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="11" fill="none" stroke="currentColor"/>
            <path d="m7 12 3.3 3.3L17 8.6" fill="none" stroke="currentColor" stroke-width="1.5"/>
        </symbol>
        <symbol id="web-design-cross" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="11" fill="none" stroke="currentColor"/>
            <path d="m8.5 8.5 7 7m0-7-7 7" fill="none" stroke="currentColor" stroke-width="1.5"/>
        </symbol>
    </svg>

    <header class="web-design-hero container-sizdah">
        <div class="web-design-hero-copy">
            @if ($hero['eyebrow']) {!! $eyebrow($hero['eyebrow']) !!} @endif
            <h1>{{ $service['title'] }}</h1>
            <p>{{ $service['description'] }}</p>
            <div class="web-design-hero-actions">
                @if ($hero['consultation_label'] && $hero['consultation_url'])
                    {!! $button(['href' => $hero['consultation_url'], 'label' => $hero['consultation_label'], 'withArrow' => true]) !!}
                @endif
                @if ($hero['projects_label'] && $hero['projects_url'] && ($projects['enabled'] || $hero['projects_url'] !== '#web-design-projects'))
                    {!! $button(['href' => $hero['projects_url'], 'label' => $hero['projects_label'], 'variant' => 'light']) !!}
                @endif
            </div>
        </div>
        @if ($service['image'])
            <img class="web-design-hero-image" src="{{ $service['image']['src'] }}" alt="{{ $service['image']['alt'] }}"
                 width="{{ $service['image']['width'] }}" height="{{ $service['image']['height'] }}" fetchpriority="high">
        @endif
    </header>

    @if ($audio['enabled'])
    <section class="web-design-audio" aria-labelledby="web-design-audio-title">
        <h2 id="web-design-audio-title">{{ $audio['title'] }}</h2>
        <div class="web-design-player" data-web-audio>
            @if ($audioUrl)
                <audio src="{{ $audioUrl }}" controls preload="metadata"></audio>
            @endif
            <button type="button" aria-label="{{ $copy['play'] }}" data-web-audio-toggle
                    data-play-label="{{ $copy['play'] }}" data-pause-label="{{ $copy['pause'] }}"
                    @if ($audioUrl) hidden @else disabled aria-description="{{ $copy['audio_unavailable'] }}" title="{{ $copy['audio_unavailable'] }}" @endif>
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path data-audio-play d="M7 3.8a1 1 0 0 1 1.5-.8l13 8.2a1 1 0 0 1 0 1.6l-13 8.2a1 1 0 0 1-1.5-.8z"/>
                    <path data-audio-pause d="M6 4h4v16H6zm8 0h4v16h-4z" hidden/>
                </svg>
            </button>
            <div class="web-design-wave" aria-hidden="true"></div>
            <span class="web-design-audio-time" data-web-audio-time dir="ltr">—:—</span>
            @if ($audioUrl)
                <p class="web-design-audio-error" data-web-audio-error role="status" hidden>{{ $copy['audio_error'] }}</p>
            @endif
        </div>
    </section>
    @endif

    @if ($overview['enabled'])
    <div class="web-design-overview container-sizdah">
        {{-- Admin-authored rich text (Tiptap: headings, links, images, video embeds); rendered like article bodies. --}}
        @foreach ($overview['entries'] as $entry)
            <section>
                @if (filled($entry['title'] ?? null))<h2>{{ $entry['title'] }}</h2>@endif
                <div class="web-design-rich rich-prose">{!! \App\Support\RichContent::render($entry['body'] ?? '') !!}</div>
            </section>
        @endforeach
        <section class="web-design-overview-feature">
            <div>
                @if (filled($overview['feature_title']))<h2>{{ $overview['feature_title'] }}</h2>@endif
                <div class="web-design-rich rich-prose">{!! \App\Support\RichContent::render($overview['feature_body'] ?? '') !!}</div>
            </div>
            <img src="{{ $overview['image_path'] ? \App\Services\MediaTransformer::url($overview['image_path']) : $assets.'workshop.webp' }}"
                 width="506" height="506" loading="lazy" alt="{{ $overview['image_alt'] }}">
        </section>
        @if (\App\Support\WebDesignContent::hasRichText($overview['more_body'] ?? null))
            {{-- "See more" expands the extra text in place, below the overview. --}}
            <details class="web-design-more-text">
                <summary class="web-design-more">
                    <span class="web-design-more-closed">{{ $overview['link_label'] ?: $copy['view_more'] }}</span>
                    <span class="web-design-more-open">{{ $copy['view_less'] }}</span>
                    <img src="{{ $arrow }}" alt="" width="24" height="24">
                </summary>
                <div class="web-design-rich rich-prose">{!! \App\Support\RichContent::render($overview['more_body']) !!}</div>
            </details>
        @elseif ($overview['link_label'] && $overview['link_url'] && ($packages['enabled'] || $overview['link_url'] !== '#web-design-packages'))
            @include('site.Pages.Services.WebDesignLink', ['link' => $overview])
        @endif
    </div>
    @endif

    @if ($packages['enabled'] || $projects['enabled'])
    <div class="web-design-portfolio">
        @if ($packages['enabled'])
        @php($packageCount = max(1, count($packages['columns'])))
        <section @class(['web-design-packages container-sizdah', 'is-compact' => $packageCount >= 4, 'is-dense' => $packageCount >= 5])
                 id="web-design-packages" style="--package-count: {{ $packageCount }}">
            <header class="web-design-section-heading">
                {!! $eyebrow($packages['eyebrow']) !!}
                <h2>{{ $packages['title'] }}</h2>
                <p>{{ $packages['description'] }}</p>
            </header>
            <div class="web-design-table-scroll" tabindex="0" role="region" aria-label="{{ $packages['title'] }}">
                <div class="web-design-package-cards">
                    @foreach ($packages['columns'] as $package)
                        <article @class(['web-design-package-card', 'is-featured' => $package['featured']])>
                            <h3 dir="auto">{{ $package['name'] }}</h3>
                            <p>{{ $package['description'] }}</p>
                            <p class="web-design-package-price">
                                {{ $packages['starting_price'] }}<br>
                                <strong>{{ $package['price'] }}</strong> {{ $packages['price_unit'] }}
                            </p>
                            @if ($packages['contact_label'] && $packages['contact_url'])
                                {!! $button([
                                    'href' => $packages['contact_url'], 'label' => $packages['contact_label'],
                                    'variant' => $package['featured'] ? 'solid' : 'brand-outline',
                                    'aria-label' => $packages['contact_label'].' – '.$package['name'],
                                ]) !!}
                            @endif
                        </article>
                    @endforeach
                </div>
                <table>
                    <colgroup><col class="web-design-table-label"><col span="{{ $packageCount }}"></colgroup>
                    <thead class="sr-only">
                        <tr>
                            <td></td>
                            @foreach ($packages['columns'] as $package)
                                <th scope="col">{{ $package['name'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    @foreach ($packages['comparison'] as $category)
                        <tbody>
                            @if (filled($category['name']))
                                <tr class="web-design-table-category"><th colspan="{{ $packageCount + 1 }}" scope="rowgroup">{{ $category['name'] }}</th></tr>
                            @endif
                            @foreach ($category['rows'] as $row)
                                <tr @class(['web-design-table-stripe' => $loop->even])>
                                    <th scope="row">{{ $row['label'] }}</th>
                                    @foreach (range(0, $packageCount - 1) as $column)
                                        @php($cell = $row['cells'][$column] ?? ['type' => 'dash', 'value' => null])
                                        <td>
                                            @switch($cell['type'])
                                                @case('check')
                                                    <svg class="web-design-table-check" aria-hidden="true"><use href="#web-design-check"/></svg>
                                                    <span class="sr-only">{{ filled($cell['value']) ? $cell['value'] : $copy['included'] }}</span>
                                                    @break
                                                @case('cross')
                                                    <svg class="web-design-table-check is-cross" aria-hidden="true"><use href="#web-design-cross"/></svg>
                                                    <span class="sr-only">{{ filled($cell['value']) ? $cell['value'] : $copy['not_applicable'] }}</span>
                                                    @break
                                                @case('dash')
                                                    <span class="web-design-table-dash" aria-hidden="true"></span>
                                                    <span class="sr-only">{{ filled($cell['value']) ? $cell['value'] : $copy['excluded'] }}</span>
                                                    @break
                                                @default
                                                    {{ $cell['value'] }}
                                            @endswitch
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>
        </section>
        @endif

        @if ($projects['enabled'])
        <section class="web-design-projects container-sizdah" id="web-design-projects">
            <header class="web-design-section-heading">
                {!! $eyebrow($projects['eyebrow']) !!}
                <h2>{{ $projects['title'] }}</h2>
                <p>{{ $projects['description'] }}</p>
            </header>
            @include('site.Pages.Services.WebDesignProjects', ['items' => $portfolio['featured'] ?: $portfolio['additional']])
            @if ($portfolio['featured'] && $portfolio['additional'])
                <details class="web-design-more-projects">
                    {{-- Closed: below the first row. Open: moved under the extra projects (CSS) so it never sits between rows. --}}
                    <summary class="web-design-more">
                        <span class="web-design-more-closed">{{ $projects['link_label'] ?: $copy['view_more'] }}</span>
                        <span class="web-design-more-open">{{ $copy['view_less'] }}</span>
                        <img src="{{ $arrow }}" alt="" width="24" height="24">
                    </summary>
                    @include('site.Pages.Services.WebDesignProjects', ['items' => $portfolio['additional']])
                </details>
            @endif
        </section>
        @endif
    </div>
    @endif

    @if ($offerings['enabled'])
    <section class="web-design-offerings container-sizdah">
        <header class="web-design-section-heading">
            {!! $eyebrow($offerings['eyebrow']) !!}
            <h2>{{ $offerings['title'] }}</h2>
            @if ($offerings['description'])<p>{{ $offerings['description'] }}</p>@endif
        </header>
        <div class="web-design-offering-grid">
            @foreach ($offerings['items'] as $offering)
                <article class="web-design-offering sketch-frame">
                    <h3>{{ $offering['title'] }}</h3>
                    <p>{{ $offering['description'] }}</p>
                    <ul>
                        @foreach ($offering['items'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    </section>
    @endif

    @if ($faq['enabled'] && $faq['items'])
        <section class="web-design-faq container-sizdah" id="faq">
            <header class="web-design-section-heading">
                {!! $eyebrow($faq['eyebrow']) !!}
                <h2>{{ $faq['title'] }}</h2>
                <p>{{ $faq['description'] }}</p>
            </header>
            <div class="web-design-faq-items">
                @foreach ($faq['items'] as $qa)
                    <details name="web-design-faq" @if ($loop->first) open @endif>
                        <summary>{{ $qa['question'] }}</summary>
                        <p>{{ $qa['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    @if ($reviewContent['enabled'])
        @include('site.Pages.Services.WebDesignReviews', [
            'labels' => $reviewContent,
            'action' => route('services.rate', ['service' => $service['slug']]),
            'reviews' => $reviews,
            'testimonials' => $testimonials,
            'sectionId' => 'web-design-reviews',
        ])
    @endif

    @if ($finalCta)
        <div class="web-design-cta container-sizdah">
            {!! \App\View\Site::render('Components/StartTogetherCard', ['section' => $finalCta], $page) !!}
        </div>
    @endif
</article>
