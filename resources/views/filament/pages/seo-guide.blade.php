{{-- In-panel SEO handbook. Inline styles: Filament's precompiled CSS has no custom utilities. --}}
@php
    $card = 'border:1px solid rgba(156,163,175,.35); border-radius:12px; padding:20px; margin-bottom:16px';
    $h = 'font-size:17px; font-weight:700; margin:0 0 10px';
    $p = 'margin:0 0 8px; line-height:1.9';
    $tag = 'display:inline-block; border-radius:6px; padding:1px 8px; font-size:12px; background:rgba(156,163,175,.18); margin-inline-end:4px';
    $dot = fn ($c) => "display:inline-block; width:10px; height:10px; border-radius:50%; background:$c; margin-inline-end:6px";
@endphp
<x-filament-panels::page>
<div style="max-width:900px; font-size:14px">

    <div style="{{ $card }}; background:rgba(37,99,235,.06)">
        <p style="{{ $p }}">Open the <b>Yoast SEO</b> section when editing a page, article, service, project, category, or tag. Team members appear on the About page, which carries their structured data.</p>
        <p style="{{ $p }}">Scores and suggestions update while you edit. Save the record to update the scores in the list.</p>
    </div>

    <div style="{{ $card }}">
        <h2 style="{{ $h }}">Score colors</h2>
        <p style="{{ $p }}"><span style="{{ $dot('#16a34a') }}"></span><b>Green (70 and above)</b> · Most checks passed.</p>
        <p style="{{ $p }}"><span style="{{ $dot('#ea580c') }}"></span><b>Orange (40–69)</b> · Review the suggestions.</p>
        <p style="{{ $p }}"><span style="{{ $dot('#dc2626') }}"></span><b>Red (below 40)</b> · Start with the items under Problems.</p>
        <p style="{{ $p }}">Use scores to guide edits that help readers.</p>
    </div>

    <div style="{{ $card }}">
        <h2 style="{{ $h }}">SEO tab</h2>
        <p style="{{ $p }}"><b>Google preview</b> shows how a result might look on desktop and mobile. The bars estimate the displayed width of the title and description.</p>
        <p style="{{ $p }}"><b>SEO title</b> uses <span style="{{ $tag }}">%title% %sep% %sitename%</span> by default. Available variables include
            <span style="{{ $tag }}">%title%</span> content title,
            <span style="{{ $tag }}">%sep%</span> separator,
            <span style="{{ $tag }}">%sitename%</span> site name,
            <span style="{{ $tag }}">%tagline%</span> tagline, and
            <span style="{{ $tag }}">%page%</span> page number.</p>
        <p style="{{ $p }}"><b>Slug</b> is the final part of the URL. It accepts Persian letters, converts spaces to hyphens, and checks for duplicates. With automatic redirects enabled, changing a published slug redirects the old URL.</p>
        <p style="{{ $p }}"><b>Meta description</b> summarizes the content. Leave it blank to use the previous SEO description, the content summary, or the site default in that order.</p>
        <p style="{{ $p }}"><b>Focus keyphrase</b> is the main phrase the page targets. Add it to enable phrase-specific checks and avoid using the same phrase on multiple pages with overlapping content.</p>
        <p style="{{ $p }}"><b>Related keyphrases</b> include synonyms and secondary phrases. Type each phrase and press Enter.</p>
        <p style="{{ $p }}"><b>Cornerstone content</b> marks the site's most comprehensive resources and raises the recommended word count from 300 to 900.</p>
    </div>

    <div style="{{ $card }}">
        <h2 style="{{ $h }}">SEO analysis</h2>
        <p style="{{ $p }}">Checks cover the keyphrase in the title, opening paragraph, description, slug, subheadings, and image alt text. They also assess keyphrase density (0.5%–3%), reuse, content length, links, alt text, and title and description length.</p>
        <p style="{{ $p }}">For Persian content, the analyzer treats Arabic and Persian variants of Yeh and Kaf as equivalent, ignores diacritics, and handles half-spaces.</p>
    </div>

    <div style="{{ $card }}">
        <h2 style="{{ $h }}">Readability tab</h2>
        <p style="{{ $p }}">Aim for no more than 25% of sentences over 20 words, paragraphs of up to 150 words, and a subheading about every 300 words. The analyzer also checks Persian transition words and repeated sentence openings.</p>
    </div>

    <div style="{{ $card }}">
        <h2 style="{{ $h }}">Social tab</h2>
        <p style="{{ $p }}">Preview links on Facebook, LinkedIn, Telegram, WhatsApp, and X. Social titles and descriptions fall back to the SEO fields. The X title uses the Facebook title when available. Use a 1200 × 630 image or leave it blank to use the featured image or site default.</p>
    </div>

    <div style="{{ $card }}">
        <h2 style="{{ $h }}">Schema tab</h2>
        <p style="{{ $p }}">Structured data uses the appropriate type by default, such as BlogPosting for articles, Service for services, and CreativeWork for projects.</p>
        <p style="{{ $p }}"><b>Custom JSON-LD</b> accepts JSON without a <span style="{{ $tag }}">&lt;script&gt;</span> tag. Invalid JSON triggers a validation error. Check the published page with the <a href="https://search.google.com/test/rich-results" target="_blank" rel="noopener" style="text-decoration:underline">Rich Results Test</a>.</p>
    </div>

    <div style="{{ $card }}">
        <h2 style="{{ $h }}">Advanced tab</h2>
        <p style="{{ $p }}"><b>Search visibility</b> can exclude a page from search results. Use noindex for pages such as confirmation pages that should stay out of search.</p>
        <p style="{{ $p }}"><b>Follow links</b> controls whether crawlers should follow links on this page. The default is follow.</p>
        <p style="{{ $p }}"><b>Advanced robots settings</b> control archiving, snippets, image indexing, and preview limits.</p>
        <p style="{{ $p }}"><b>Canonical URL</b> defaults to the current page. For duplicate content, enter the full URL of the preferred page. Tracking parameters such as <span style="{{ $tag }}">utm_*</span> are removed automatically.</p>
        <p style="{{ $p }}"><b>Breadcrumbs title</b> sets a shorter label for the breadcrumb trail.</p>
        <p style="{{ $p }}"><b>Sitemap</b> lets you exclude this page or specify its priority and change frequency. Leave values blank for automatic settings.</p>
    </div>

    <div style="{{ $card }}">
        <h2 style="{{ $h }}">Find content to review</h2>
        <p style="{{ $p }}">Use the SEO and Readability columns in content lists. If the columns are hidden, enable them with the column picker. Use the score filters to find items that need work or have yet to be analyzed.</p>
    </div>

    <div style="{{ $card }}">
        <h2 style="{{ $h }}">Site-wide SEO</h2>
        <ul style="list-style:disc; padding-inline-start:1.5rem; line-height:1.9">
            <li>Article categories and tags, project categories, and services each have a public page with their own SEO settings. Service slugs also identify the matching section anchors.</li>
            <li><b>SEO settings</b> controls title templates, the default image, organization or person details, verification codes, index settings, breadcrumbs, robots.txt, and custom code.</li>
            <li><b>Redirections</b> supports 301, 302, 303, 307, 308, 410, and 451, with exact or regex matching, hit counts, and CSV import and export. The panel detects loops and shortens chains.</li>
            <li><b>404 monitor</b> shows missing URLs, hit counts, and referrers. Create redirects from the log when there is a relevant destination. Entries without hits in 90 days are removed.</li>
            <li><b>Sitemap</b> controls which content types and images appear in <span style="{{ $tag }}">/sitemap.xml</span>. Drafts, excluded or noindex pages, and pages with a different canonical URL are omitted.</li>
            <li><b>IndexNow</b> submits changed article, project, and service URLs after saving in production. Submit existing URLs from the sitemap page and check delivery with the search engine.</li>
            <li><b>Automatic schema</b> covers site and business information, breadcrumbs, pages, articles, services, projects, home page FAQs, team members, and supported article videos. Enable testimonial schema in SEO settings if needed.</li>
        </ul>
    </div>

    <div style="{{ $card }}; background:rgba(22,163,74,.06)">
        <h2 style="{{ $h }}">Before publishing</h2>
        <ul style="list-style:disc; padding-inline-start:1.5rem; line-height:1.9">
            <li>Choose a distinct focus keyphrase and check its placement in the title, opening paragraph, slug, and description.</li>
            <li>Review title and description widths in the Google preview.</li>
            <li>Include a relevant internal link and add alt text to images.</li>
            <li>Review the SEO and readability scores and confirm the intended search visibility.</li>
        </ul>
    </div>
</div>
</x-filament-panels::page>
