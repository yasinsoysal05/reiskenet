<?php

namespace App\Support;

use App\Models\Menu;
use App\Models\Page;
use App\Models\Redirect;

/**
 * Menü öğesi bağlantısının sitedeki durumu (panelde Düzenler › Menüler).
 *
 * Sitede taslak sayfaya giden menü bağlantısı gizlenir (SiteNavigation::isUnpublished). Panel bunu öğenin yanında gösterir:
 *  - page      yayındaki sayfa (sitede görünür)
 *  - draft     taslak sayfa → sitede menüde GİZLİ (yayınlanınca kendiliğinden görünür)
 *  - redirect  eski adres: sitede yeni adrese yönlenir (yeni adres önerilir)
 *  - none      bağlantısız başlık ("#" / boş)
 *  - external  dış site, e-posta, telefon, sayfa içi bölüm (#…)
 *  - other     sitenin başka bir adresi (blog yazısı, ürün, liste…); denetlenmez
 */
class MenuLinkStatus
{
    /** @var array<string, Page>|null adres ("/sirket", "/en/…") => sayfa (tüm diller, taslaklar dahil) */
    protected ?array $pages = null;

    /** @return array{state: string, page?: array{id: int, title: string, edit: string}, target?: string} */
    public function for(?string $url): array
    {
        $url = SiteNavigation::url($url);
        if ($url === '#') {
            return ['state' => 'none'];
        }
        if (preg_match('#^([a-z][a-z0-9+.-]*:|//|\#)#i', $url)) {
            return ['state' => 'external'];
        }

        $path = self::path($url);
        if ($page = $this->pages()[$path] ?? null) {
            return [
                'state' => $page->status === 'active' ? 'page' : 'draft',
                'page' => ['id' => (int) $page->id, 'title' => (string) $page->title, 'edit' => route('pages.edit', $page->id)],
            ];
        }

        $target = Redirect::query()->whereIn('url', array_unique([$path, $path.'/']))->value('redirect_url');
        if ($target !== null && self::path((string) $target) !== $path) {
            return ['state' => 'redirect', 'target' => (string) $target];
        }

        return ['state' => 'other'];
    }

    /**
     * Bu sayfaya giden menü öğeleri (sayfanın dilinde, tüm konumlar). Sayfa taslağa alınınca panel bunları uyarır:
     * sitede bu bağlantılar menüden gizlenir. @return list<string> öğe başlıkları
     */
    public static function menuItemsFor(Page $page): array
    {
        try {
            $path = self::path($page->type === 'home' ? Locales::home($page->language_code) : (string) $page->link());
        } catch (\Throwable) {
            return [];
        }

        return Menu::query()->where('language_code', $page->language_code)
            ->whereNotIn('location', Menu::FOOTER_LOCATIONS)->orderBy('location')->orderBy('position')->get(['title', 'url'])
            ->toBase()->merge(array_map(fn ($link) => (object) $link, FooterLayout::plainLinks(FooterLayout::get($page->language_code))))
            ->filter(function ($menu) use ($path) {
                $url = SiteNavigation::url($menu->url);

                return $url !== '#' && ! preg_match('#^([a-z][a-z0-9+.-]*:|//|\#)#i', $url) && self::path($url) === $path;
            })
            ->pluck('title')->map(fn ($title) => (string) $title)->unique()->values()->all();
    }

    /** Karşılaştırma için yol: sorgu / bölüm / sondaki eğik çizgi atılır, kodlanmış harfler çözülür. */
    public static function path(string $url): string
    {
        return '/'.trim(rawurldecode((string) parse_url($url, PHP_URL_PATH)), '/');
    }

    /** Sayfa adresleri tek sorguda; üst sayfa zinciri bellekten bağlanır (her sayfa için ayrı sorgu olmasın). @return array<string, Page> */
    protected function pages(): array
    {
        if ($this->pages !== null) {
            return $this->pages;
        }
        $rows = Page::query()->with('pageslug')->get()->keyBy('id');
        $rows->each(fn (Page $page) => $page->setRelation('parent', $page->parent_id ? $rows->get($page->parent_id) : null));

        $this->pages = [];
        foreach ($rows as $page) {
            if ($page->type === 'home') {
                $link = Locales::home($page->language_code);
            } else {
                try {
                    $link = (string) $page->link();
                } catch (\Throwable) {
                    continue; // adresi çıkarılamayan sayfa (üst sayfası silinmiş)
                }
            }
            // Aynı adreste birden çok kayıt varsa taslak olan geçerlidir: site de o adresi taslak sayar (SiteNavigation::isUnpublished).
            $key = self::path($link);
            if (! isset($this->pages[$key]) || $page->status !== 'active') {
                $this->pages[$key] = $page;
            }
        }

        return $this->pages;
    }
}
