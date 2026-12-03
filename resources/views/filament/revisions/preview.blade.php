{{-- Read-only preview of a revision snapshot (inline styles: no theme utilities needed). --}}
<div style="display:flex; flex-direction:column; gap:12px">
    @foreach (['title' => 'Title', 'subtitle' => 'Subtitle', 'excerpt' => 'Excerpt', 'description' => 'Description'] as $key => $label)
        @if (filled($revision->data[$key] ?? null))
            <div><b>{{ $label }}:</b> <span dir="auto">{{ $revision->data[$key] }}</span></div>
        @endif
    @endforeach
    <div dir="auto" style="border:1px solid rgba(156,163,175,.35); border-radius:10px; padding:16px; max-height:60vh; overflow:auto; line-height:1.9">
        {{-- Admin-authored HTML from this site's own editor, shown to admins only. --}}
        {!! $revision->data['content'] ?? '<i>No content</i>' !!}
    </div>
</div>
