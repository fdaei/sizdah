@php
    require resource_path('views/site/models/Components/WhyUsGrid.php');
    $section = $input['section'];
    $claims = $v['claims'];
    $hasQuadrants = count($claims) === count($v['DESKTOP_POSITIONS']);
@endphp

<section {!! \App\View\Site::attributes(['class' => 'section max-md:-mt-[47px]'], $attributes, component: 'Components/WhyUsGrid') !!}>
    <div class="container-sizdah">
        <div class="grid gap-12 max-md:gap-[58px] xl:grid-cols-[401px_680px] xl:justify-between xl:gap-0">
            {!! \App\View\Site::render('Components/SectionHeading', [
                'data-reveal' => '',
                'eyebrow' => $section['eyebrow'],
                'title' => $section['title'],
                'subtitle' => ($section['subtitle'] ?? '') ?: ($section['description'] ?? ''),
                'colors' => $v['headingColors']($section),
                'layout' => 'stacked',
            ], $page) !!}

            <div @class([
                'relative grid gap-x-10 gap-y-12 max-md:gap-y-4 sm:grid-cols-2',
                'xl:mt-[51px] xl:h-[400px] xl:w-[680px] xl:block' => $hasQuadrants,
            ]) data-reveal-group>
                @if ($hasQuadrants)
                    <img src="{{ $v['ruleVerticalUrl'] }}" alt="" width="4" height="400"
                         class="pointer-events-none absolute top-0 hidden h-[400px] w-1 xl:left-[330px] xl:block">
                    <img src="{{ $v['ruleTopUrl'] }}" alt="" width="320" height="4"
                         class="pointer-events-none absolute hidden h-1 w-[320px] xl:left-[344px] xl:top-[190px] xl:block">
                    <img src="{{ $v['ruleBottomUrl'] }}" alt="" width="320" height="4"
                         class="pointer-events-none absolute hidden h-1 w-[320px] xl:left-[-26px] xl:top-[246px] xl:block">
                @endif
                @foreach ($claims as $claim)
                    <div @class([
                        'relative flex items-start gap-4 max-md:min-h-[64px]',
                        'sm:pe-10' => $loop->odd,
                        'xl:absolute xl:gap-0 xl:pe-0' => $hasQuadrants,
                        $hasQuadrants ? $v['DESKTOP_POSITIONS'][$loop->index] : '',
                    ])>
                        <img src="{{ $v['GLYPHS'][$loop->index % count($v['GLYPHS'])] }}" alt=""
                             width="40" height="40" class="size-10 shrink-0 max-md:size-8">
                        <div class="flex w-[212px] max-w-full flex-col gap-2 text-start max-md:w-auto max-md:flex-1 max-md:gap-1">
                            <h3 class="text-heading-sm text-ink-50 max-md:text-[18px] max-md:leading-[25px]">{{ $claim['title'] }}</h3>
                            @if ($claim['description'])
                                <p class="text-title-sm text-ink-300 max-md:text-[12px] max-md:leading-[17px]">{{ $claim['description'] }}</p>
                            @endif
                        </div>
                    </div>
                    @unless ($loop->last)
                        <img src="{{ $v['ruleTopUrl'] }}" alt="" width="320" height="4"
                             class="col-span-full h-1 w-full sm:hidden">
                    @endunless
                @endforeach
            </div>
        </div>
    </div>
</section>
