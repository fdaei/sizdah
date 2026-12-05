{{--
    Rated Q&A: visitors rate (required) and ask/comment; support replies from
    the admin (Questions & reviews). Shared by service detail pages and every
    article. Expects: $labels (section copy), $action (form URL), $reviews
    (approved ServiceRating rows), optional $testimonials and $sectionId.
--}}
@php
    $testimonials ??= [];
    $sectionId ??= 'web-design-reviews';
    $containerClass ??= 'container-sizdah';
    $visible = 2;
    $arrow = '/site/images/sizdah/shared/cta-arrow-cca5b7936f.svg';
    $eyebrow = filled($labels['eyebrow'] ?? null) ? \App\View\Site::render('Components/Eyebrow', [
        'as' => 'p', 'text' => $labels['eyebrow'], 'class' => 'font-display',
    ], $page) : '';
@endphp
<section class="web-design-reviews {{ $containerClass }}" id="{{ $sectionId }}">
    <svg class="sr-only" aria-hidden="true" focusable="false">
        <symbol id="{{ $sectionId }}-star" viewBox="0 0 24 24">
            <path d="m12 2.5 2.9 5.9 6.5 1-4.7 4.6 1.1 6.5-5.8-3.1-5.8 3.1 1.1-6.5-4.7-4.6 6.5-1z" stroke="currentColor" stroke-width="1.25" stroke-linejoin="round"/>
        </symbol>
    </svg>
    <header class="web-design-section-heading">
        {!! $eyebrow !!}
        <h2>{{ $labels['title'] }}</h2>
        @if (filled($labels['description'] ?? null))<p>{{ $labels['description'] }}</p>@endif
    </header>
    <div class="web-design-review-grid">
        <form method="post" action="{{ $action }}" class="web-design-review-form">
            @csrf
            <h3>{{ $labels['form_title'] }}</h3>
            @if (filled($labels['form_description'] ?? null))<p>{{ $labels['form_description'] }}</p>@endif
            <fieldset>
                <legend>{{ $labels['rating_label'] }}</legend>
                <div class="web-design-stars" dir="ltr">
                    @foreach (range(1, 5) as $star)
                        <label>
                            <input class="sr-only" type="radio" name="rating" value="{{ $star }}"
                                   @checked((int) old('rating') === $star) required
                                   aria-label="{{ __('web_design.rating_option', ['value' => $star]) }}">
                            <svg aria-hidden="true"><use href="#{{ $sectionId }}-star"/></svg>
                        </label>
                    @endforeach
                </div>
                @error('rating')<p class="web-design-error" role="alert">{{ $message }}</p>@enderror
            </fieldset>
            <label>{{ $labels['name_label'] }}
                <input class="web-design-field-name" name="name" autocomplete="name" value="{{ old('name') }}" required maxlength="120"
                       placeholder="{{ __('forms.contact.name_placeholder') }}">
                @error('name')<span class="web-design-error" role="alert">{{ $message }}</span>@enderror
            </label>
            <label>{{ $labels['brand_label'] }}
                <input class="web-design-field-brand" name="brand_name" autocomplete="organization" value="{{ old('brand_name') }}" maxlength="120"
                       placeholder="{{ __('forms.contact.brand_placeholder') }}">
                @error('brand_name')<span class="web-design-error" role="alert">{{ $message }}</span>@enderror
            </label>
            <label>{{ $labels['message_label'] }}
                <textarea name="message" rows="3" required maxlength="2000"
                          placeholder="{{ __('forms.contact.message_placeholder') }}">{{ old('message') }}</textarea>
                @error('message')<span class="web-design-error" role="alert">{{ $message }}</span>@enderror
            </label>
            <button type="submit">{{ $labels['submit_label'] }}</button>
            <p>{{ $labels['moderation'] }}</p>
        </form>
        <div class="web-design-review-list">
            @foreach ($reviews->take($visible) as $review)
                @include('site.Pages.Services.WebDesignReview', ['review' => $review, 'starId' => $sectionId.'-star'])
            @endforeach
            @if ($reviews->count() > $visible)
                {{-- Closed: a "see more" button. Open: the remaining items in a scrollable list. --}}
                <details class="web-design-extra-reviews">
                    <summary class="web-design-more">
                        <span class="web-design-more-closed">{{ $labels['more_label'] ?: __('web_design.view_more') }}</span>
                        <span class="web-design-more-open">{{ __('web_design.view_less') }}</span>
                        <img src="{{ $arrow }}" alt="" width="24" height="24">
                    </summary>
                    <div class="web-design-review-scroller" tabindex="0" role="region" aria-label="{{ $labels['title'] }}">
                        @foreach ($reviews->skip($visible) as $review)
                            @include('site.Pages.Services.WebDesignReview', ['review' => $review, 'starId' => $sectionId.'-star'])
                        @endforeach
                    </div>
                </details>
            @endif
            @foreach ($testimonials as $testimonial)
                <article class="web-design-review sketch-frame">
                    <h3>{{ $testimonial['name'] }}</h3>
                    <p>{{ $testimonial['role'] }}</p>
                    <blockquote>{{ $testimonial['quote'] }}</blockquote>
                </article>
            @endforeach
            @if ($reviews->isEmpty() && ! $testimonials)
                <p class="web-design-review sketch-frame">{{ $labels['empty_label'] }}</p>
            @endif
        </div>
    </div>
</section>
