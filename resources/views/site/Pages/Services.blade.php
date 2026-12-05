{{-- Figma 1306:4174 --}}
@php(require resource_path('views/site/models/Pages/Services.php'))

<div{!! \App\View\Site::attributes(['class' => 'services-overview section-first pb-24 lg:pb-[224px]'], $attributes, 'data-v-06b00045', 'Pages/Services') !!}>
    <div class="container-sizdah relative isolate">
        <header class="mx-auto flex w-fit max-w-full flex-col items-center gap-10 text-center max-md:gap-6" data-reveal>
            @if ($input['heading']['eyebrow'])
                {!! \App\View\Site::render('Components/Eyebrow', ['text' => $input['heading']['eyebrow']], $page) !!}
            @endif
            <div class="flex flex-col items-center gap-6 max-md:gap-5">
                <h1 class="max-w-[638px] text-display-lg text-ink-50 max-md:text-[26px] max-md:leading-[36px]">{{ $input['heading']['title'] }}</h1>
                @if ($input['heading']['description'])
                    <p class="text-title-lg text-ink-200 max-md:text-[16px] max-md:leading-[22px]">{{ $input['heading']['description'] }}</p>
                @endif
            </div>
        </header>

        <div class="mt-16 flex flex-col gap-24 lg:mt-[140px] lg:gap-[200px]">
            @foreach ($input['services'] as $service)
                @php($even = $loop->index % 2 === 0)
                @php($detailUrl = $service['slug'] && ($service['detailPublished'] ?? true)
                    ? route('services.show', ['service' => $service['slug']], absolute: false) : null)
                <section class="services-overview-entry relative flex flex-col items-center gap-8 lg:flex-row lg:justify-between" data-reveal>
                    <div class="relative w-full lg:min-w-0 lg:basis-[604px] {{ $even ? 'lg:order-last' : 'lg:order-first' }}">
                        <div class="overflow-hidden rounded-sm">
                            @if ($service['image'])
                                <img src="{{ $service['image']['src'] }}" alt="{{ $service['image']['alt'] }}"
                                     width="{{ $service['image']['width'] }}" height="{{ $service['image']['height'] }}"
                                     loading="{{ $loop->first ? 'eager' : 'lazy' }}" class="aspect-square w-full object-cover">
                            @else
                                <div class="aspect-square w-full bg-ink-900" aria-hidden="true"></div>
                            @endif
                        </div>
                        <img src="{{ $v['sparkUrl'] }}" alt="" aria-hidden="true"
                             class="pointer-events-none absolute bottom-full w-[20px] max-w-none {{ $even ? 'inline-start-[-17px] flip-ltr' : 'inline-end-[-17px] flip-rtl' }} {{ $loop->first ? 'h-[29.04px]' : 'h-[23.75px]' }}">
                    </div>

                    <div class="services-overview-copy w-full lg:min-w-0 lg:basis-[505.313px]">
                        <div @class(['services-overview-number', 'services-overview-figma-number' => $loop->iteration <= 4])
                             @if ($loop->iteration <= 4) style="--number-offset: {{ $loop->index * 100 / 3 }}%" @endif aria-hidden="true">
                            @if ($loop->iteration > 4)
                                <img src="{{ $v['ringUrl'] }}" alt="" width="163" height="109">
                                <span dir="ltr" class="font-display latin-nums">{{ $loop->iteration }}</span>
                            @endif
                        </div>
                        <div class="w-fit">
                            <h2 class="text-display-sm font-bold text-paper max-md:text-[24px] max-md:leading-[30px]">
                                @if ($detailUrl)
                                    <a href="{{ $detailUrl }}" class="transition-colors hover:text-brand focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand">{{ $service['title'] }}</a>
                                @else
                                    {{ $service['title'] }}
                                @endif
                            </h2>
                            <span class="relative block h-[2px] w-full">
                                <img src="{{ $v['underlineUrl'] }}" alt="" aria-hidden="true" class="absolute inset-x-0 -top-[1.7px] h-[4.71px] w-full max-w-none">
                            </span>
                        </div>
                        <p class="text-title-md text-ink-200 max-md:text-[16px] max-md:leading-[22px]">{{ $service['description'] }}</p>
                        @if ($service['features'])
                            <ul class="flex flex-col gap-4">
                                @foreach ($service['features'] as $feature)
                                    {!! \App\View\Site::render('Components/Eyebrow', ['as' => 'li', 'size' => 'lg', 'text' => $feature, 'class' => 'max-md:text-[18px] max-md:leading-[25px]'], $page) !!}
                                @endforeach
                            </ul>
                        @endif
                        @if ($detailUrl)
                            {!! \App\View\Site::render('Components/CtaButton', [
                                'href' => $detailUrl,
                                'label' => __('web_design.service_details'),
                                'aria-label' => __('web_design.service_details').' – '.$service['title'],
                                'withArrow' => true,
                                'class' => 'services-overview-cta',
                            ], $page) !!}
                        @elseif ($service['slug'])
                            {{-- Detail page saved as a draft: keep the button, disabled. --}}
                            {!! \App\View\Site::render('Components/CtaButton', [
                                'label' => __('web_design.service_details'),
                                'disabled' => true,
                                'title' => __('web_design.details_soon'),
                                'aria-label' => __('web_design.service_details').' – '.$service['title'].' ('.__('web_design.details_soon').')',
                                'withArrow' => true,
                                'class' => 'services-overview-cta',
                            ], $page) !!}
                        @endif
                    </div>
                </section>
            @endforeach
        </div>

        @if ($v['finalCta'])
            {!! \App\View\Site::render('Components/StartTogetherCard', ['section' => $v['finalCta'], 'class' => 'mt-24 lg:mt-[224px]', 'data-reveal' => ''], $page) !!}
        @endif
    </div>
</div>
