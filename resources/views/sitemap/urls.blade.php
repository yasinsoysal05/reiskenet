<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>

<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">
    @foreach ($sitemap_items as $item)
        <url>
            <loc>{{ $item->sitemap_loc ?? url('/' . ltrim($item->link(), '/')) }}</loc>
            <lastmod>{{ $item->updated_at->toAtomString() }}</lastmod>
            <changefreq>monthly</changefreq>
            <priority>{{ $item->priority }}</priority>
            @foreach ($item->sitemap_alternates ?? [] as $code => $href)
                <xhtml:link rel="alternate" hreflang="{{ $code }}" href="{{ $href }}" />
            @endforeach
        </url>
    @endforeach
</urlset>
