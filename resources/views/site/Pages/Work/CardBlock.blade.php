@if ($block['items'])
    <section class="case-study-card-block flex flex-col gap-10 {{ $block['lead'] }}">
        <h2 class="text-section-line text-brand-50">{{ $block['title'] }}</h2>
        @if ($block['description'])
            <p class="text-title-sm text-ink-200">{{ $block['description'] }}</p>
        @endif
        <ul class="grid {{ $block['columns'] }}" data-reveal-group>
            @foreach ($block['items'] as $item)
                <li class="surface-case-card sketch-frame flex min-h-[296px] flex-col items-start justify-center gap-10 rounded-3xl px-6 py-12">
                    <span class="case-study-card-order text-display-sm font-semibold text-brand" aria-hidden="true">
                        {{ sprintf('%02d', $block['key'] === 'deliverables' ? $loop->index % 3 + 1 : $loop->iteration) }}
                    </span>
                    <div class="flex w-full flex-col gap-6">
                        <h3 class="text-heading-sm text-brand-50">{{ $item['title'] }}</h3>
                        @if ($item['description'])
                            <p class="text-title-sm text-ink-200">{{ $item['description'] }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
