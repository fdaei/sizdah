@php($starId ??= 'web-design-reviews-star')
<article class="web-design-review sketch-frame">
    <header>
        <div>
            <h3>{{ $review->name }}</h3>
            @if ($review->brand_name)<p>{{ $review->brand_name }}</p>@endif
        </div>
        <span class="web-design-review-stars" dir="ltr" role="img"
              aria-label="{{ __('web_design.rating_option', ['value' => $review->rating]) }}">
            @foreach (range(1, 5) as $star)
                <svg aria-hidden="true" @class(['is-filled' => $star <= $review->rating])><use href="#{{ $starId }}"/></svg>
            @endforeach
        </span>
    </header>
    <blockquote>{{ $review->message }}</blockquote>
    <time datetime="{{ $review->created_at->toDateString() }}">
        <img src="/site/images/sizdah/shared/calendar-e284538365.svg" width="24" height="24" alt="">
        {{ \App\Support\JalaliDate::format($review->created_at) }}
    </time>
    @if ($review->hasReply())
        <div class="web-design-review-reply">
            <p class="web-design-review-reply-label">{{ __('web_design.support_reply') }}</p>
            <p>{!! nl2br(e($review->reply)) !!}</p>
        </div>
    @endif
</article>
