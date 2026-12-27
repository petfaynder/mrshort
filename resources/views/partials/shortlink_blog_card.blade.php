@if(!empty($shortlinkBlogPost))
    <div style="margin-top:1.5rem;background:var(--card-bg-info, rgba(30,41,59,0.82));border:1px solid var(--border-color, rgba(148,163,184,0.22));border-radius:12px;padding:1.5rem;backdrop-filter:blur(8px);">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;margin-bottom:0.75rem;">
            <span style="display:inline-flex;align-items:center;padding:0.2rem 0.65rem;border-radius:999px;font-size:0.7rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;background:rgba(99,102,241,0.16);color:var(--accent, #818cf8);">
                Featured Guide
            </span>
            <span style="font-size:0.75rem;color:var(--subtle-text, #94a3b8);">
                {{ $shortlinkBlogPost->reading_time ?? 4 }} min read
            </span>
        </div>
        <h3 style="font-size:1.125rem;font-weight:700;line-height:1.4;margin:0 0 0.5rem 0;color:var(--text, #f8fafc);">
            <a href="{{ $shortlinkBlogPost->url }}" target="_blank" rel="noopener" style="color:inherit;text-decoration:none;">
                {{ $shortlinkBlogPost->title }}
            </a>
        </h3>
        <p style="font-size:0.875rem;line-height:1.65;margin:0 0 1rem 0;color:var(--subtle-text, #94a3b8);">
            {{ \Illuminate\Support\Str::limit(strip_tags((string) ($shortlinkBlogPost->excerpt ?: $shortlinkBlogPost->content)), 210) }}
        </p>
        <a href="{{ $shortlinkBlogPost->url }}" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:0.4rem;font-size:0.85rem;font-weight:600;color:var(--accent, #818cf8);text-decoration:none;">
            <span>Read Full Article</span>
            <span>→</span>
        </a>
    </div>
@endif
