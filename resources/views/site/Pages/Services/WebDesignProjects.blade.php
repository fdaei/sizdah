@if ($items)
    <ul class="web-design-project-grid">
        @foreach ($items as $item)
            <li @class(['web-design-project-art' => $item['asset'] && $item['image']])>
                @if ($item['url'])
                    <a href="{{ $item['url'] }}" aria-label="{{ $item['title'] }}">
                @endif
                @if ($item['image'])
                    <img src="{{ $item['image'] }}" alt="{{ $item['alt'] ?: $item['title'] }}" width="400" height="400" loading="lazy">
                @else
                    <span class="web-design-project-name">{{ $item['title'] }}</span>
                @endif
                @if ($item['url'])
                    </a>
                @endif
            </li>
        @endforeach
    </ul>
@endif
