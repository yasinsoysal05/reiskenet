<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\BlockService;
use App\Support\Blocks\Ui;
use Illuminate\Database\Eloquent\Model;

/**
 * Sayfanın yapılandırılmış verisi (schema.org, JSON-LD). Firma, konum yolu, ürün, kategori, blog yazısı ve SSS kaydın güncel
 * hâlinden üretilir; panelden içerik değişince kendiliğinden güncellenir.
 *
 * Paneldeki "Yapılandırılmış veri" alanı ektir: oraya yazılan düğüm eklenir, üretilenlerle aynı tipteyse (ör. fiyatlı Product)
 * üretilenin yerine geçer. Videoların süre ve yayın tarihi kayıtlarda olmadığından VideoObject düğümleri bu alanda durur;
 * videosu sayfadan kaldırılan düğüm yazılmaz.
 */
class StructuredData
{
    /** Tasarımdan gelen hazır verinin (elle yazılmış, sabit) artık üretilen tipleri. */
    private const GENERATED = ['Organization', 'WebSite', 'BreadcrumbList', 'Product', 'CollectionPage', 'FAQPage', 'Blog', 'AboutPage', 'ContactPage', 'WebPage'];

    /** Hazır verinin firma düğümü: https://reiskenet.com.tr/#organization, dil sürümlerinde /en#organization, /ger#organization. */
    private const DESIGN_ORGANIZATION = '~^https://reiskenet\.com\.tr(/|/en/?|/ger/?)#organization$~';

    /** Sayfaya basılacak JSON; $meta: SiteController::meta(). */
    public static function json(Model $item, array $meta): string
    {
        $blocks = app(BlockService::class)->visible($item->blocks ?? []);
        $url = self::absolute($meta['canonical']);
        $nodes = array_filter([
            self::organization(),
            self::website(),
            self::breadcrumb($item, $blocks),
            self::main($item, $blocks, $meta, $url),
            self::faq($blocks, $url),
        ]);

        $custom = self::customNodes((string) $item->schema, $blocks);
        $types = array_merge(...array_map(fn ($node) => (array) ($node['@type'] ?? []), $custom ?: [[]]));
        $nodes = array_filter($nodes, fn ($node) => ! in_array($node['@type'], $types, true));

        return self::encode([...array_values($nodes), ...$custom]);
    }

    /**
     * Tasarımın hazır verisinden artık üretilen düğümleri ayıklar; kalan (video) düğümleri döner, yoksa null.
     * Elle yazılmış başka bir veri ve panelden fiyat / puan eklenmiş ürün düğümü olduğu gibi kalır.
     */
    public static function withoutGenerated(?string $schema): ?string
    {
        $schema = trim((string) $schema);
        $nodes = self::parse($schema);
        if (! preg_grep(self::DESIGN_ORGANIZATION, array_filter(array_column($nodes, '@id'), 'is_string'))) {
            return $schema === '' ? null : $schema;
        }
        $keep = array_values(array_filter($nodes, fn ($node) => ! in_array($node['@type'] ?? '', self::GENERATED, true)
            || isset($node['offers']) || isset($node['review']) || isset($node['aggregateRating'])));

        return $keep === [] ? null : json_encode(['@context' => 'https://schema.org', '@graph' => $keep], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    // ------------------------------------------------------------------ paneldeki alan

    /** @return list<array> */
    private static function customNodes(string $schema, array $blocks): array
    {
        $content = json_encode($blocks, JSON_UNESCAPED_SLASHES);

        return array_values(array_filter(self::parse($schema), function (array $node) use ($content) {
            if (($node['@type'] ?? '') !== 'VideoObject') {
                return true;
            }
            $id = VideoEmbed::parse((string) ($node['contentUrl'] ?? $node['embedUrl'] ?? ''))['id'] ?? null;

            return ! $id || str_contains($content, $id);
        }));
    }

    /** JSON-LD metnindeki düğümler (<script> etiketiyle yapıştırılmış olabilir); geçersiz JSON'da boş. @return list<array> */
    private static function parse(string $schema): array
    {
        $data = json_decode(trim(preg_replace('#</?script[^>]*>#i', '', $schema)), true);
        if (! is_array($data)) {
            return [];
        }
        $nodes = isset($data['@graph']) ? $data['@graph'] : (array_is_list($data) ? $data : [$data]);

        return array_values(array_map(fn ($node) => array_diff_key($node, ['@context' => 1]), array_filter((array) $nodes, 'is_array')));
    }

    // ------------------------------------------------------------------ site

    private static function organization(): array
    {
        $contact = Site::contact();
        $phone = $contact['phone'] === '' ? null : substr($contact['phone_href'], strlen('tel:'));

        return self::node('Organization', [
            '@id' => self::id('organization'),
            'name' => Site::name(),
            'url' => self::absolute('/'),
            'logo' => self::absolute(Site::logo()),
            'description' => Site::localized('site_desc'),
            'address' => $contact['address'] === '' ? null : self::node('PostalAddress', [
                'streetAddress' => trim(preg_replace('/\s+/', ' ', $contact['address'])), 'addressCountry' => 'TR',
            ]),
            'telephone' => $phone,
            'email' => $contact['email'],
            'contactPoint' => $phone === null ? null : self::node('ContactPoint', [
                'telephone' => $phone, 'email' => $contact['email'], 'contactType' => 'sales', 'availableLanguage' => Locales::published(),
            ]),
            'sameAs' => array_column(Site::socials(), 'href'),
        ]);
    }

    private static function website(): array
    {
        return self::node('WebSite', [
            '@id' => self::id('website'), 'url' => self::absolute('/'), 'name' => Site::name(), 'publisher' => ['@id' => self::id('organization')],
        ]);
    }

    private static function breadcrumb(Model $item, array $blocks): ?array
    {
        $lang = $item->language_code;
        if ($item instanceof Page && $item->type === 'home') {
            return null;
        }
        $trail = Locales::hasHome($lang) ? [[__('Ana Sayfa'), Locales::home($lang)]] : [];
        if ($item instanceof Product || $item instanceof ProductCategory) {
            $trail[] = [__('Ürünler'), SiteNavigation::productsUrl($lang)];
            if ($item instanceof Product && $item->category) {
                $trail[] = [$item->category->title, $item->category->url()];
            }
        } elseif ($item instanceof Post) {
            $trail[] = [__('Blog'), Site::blogUrl($lang)];
        } else {
            $header = collect($blocks)->firstWhere('type', 'page-header')['data'] ?? [];
            foreach (Ui::items($header['parents'] ?? [], 'label') as $parent) {
                $trail[] = [$parent['label'], $parent['url'] ?? ''];
            }
        }
        $trail[] = [$item instanceof Product ? $item->name() : ((($header['crumb'] ?? '') ?: ($header['title'] ?? '')) ?: $item->title), Locales::url($item)];

        $list = [];
        foreach (array_filter($trail, fn ($row) => $row[1] !== '') as [$name, $url]) {
            $list[] = self::node('ListItem', ['position' => count($list) + 1, 'name' => self::plain($name), 'item' => self::absolute($url)]);
        }

        return count($list) > 1 ? self::node('BreadcrumbList', ['itemListElement' => $list]) : null;
    }

    // ------------------------------------------------------------------ sayfanın konusu

    private static function main(Model $item, array $blocks, array $meta, string $url): array
    {
        $types = array_column($blocks, 'type');

        return match (true) {
            $item instanceof Product => self::product($item, $blocks, $meta, $url),
            $item instanceof Post => self::post($item, $meta, $url),
            $item instanceof ProductCategory => self::collection($item, $meta, $url, $item->activeProducts()->with('category')->get()),
            $item->type === 'product_list' => self::collection($item, $meta, $url, SiteNavigation::products($item->language_code)->flatMap->activeProducts),
            $item->type === 'post_list' => self::page('Blog', $item, $meta, $url),
            in_array('contact-cards', $types, true) => self::page('ContactPage', $item, $meta, $url),
            in_array('story', $types, true) => self::page('AboutPage', $item, $meta, $url),
            default => self::page('WebPage', $item, $meta, $url),
        };
    }

    private static function page(string $type, Model $item, array $meta, string $url): array
    {
        return self::node($type, [
            '@id' => $url.'#webpage', 'url' => $url, 'name' => $item->type === 'home' ? $meta['title'] : $item->title, 'description' => $meta['description'],
            'inLanguage' => $item->language_code, 'isPartOf' => ['@id' => self::id('website')],
        ]);
    }

    private static function collection(Model $item, array $meta, string $url, iterable $products): array
    {
        $list = [];
        foreach ($products as $product) {
            $list[] = self::node('ListItem', ['position' => count($list) + 1, 'url' => self::absolute($product->url()), 'name' => $product->title]);
        }

        return self::page('CollectionPage', $item, $meta, $url) + ($list ? ['mainEntity' => self::node('ItemList', ['itemListElement' => $list])] : []);
    }

    private static function product(Product $product, array $blocks, array $meta, string $url): array
    {
        $hero = $product->hero();
        $images = array_filter(array_map(fn ($g) => Site::media($g['image']), Ui::items($hero['gallery'], 'image'))) ?: array_filter([$product->coverUrl()]);

        $table = collect($blocks)->firstWhere('type', 'tech-specs')['data'] ?? [];
        $specs = array_map(fn ($row) => [$row['label'], trim((string) ($row['value'] ?? '')), ''], Ui::items($table['rows'] ?? [], 'label'))
            ?: array_map(fn ($row) => [$row['label'], trim((string) ($row['value'] ?? '')), $row['unit'] ?? ''], Ui::items($hero['specs'], 'label'));
        foreach (Ui::items($table['ranges'] ?? [], 'label') as $row) {
            $specs[] = [$row['label'], trim(($row['min'] ?? '').'–'.($row['max'] ?? ''), '–'), $table['unit'] ?? ''];
        }

        return self::node('Product', [
            '@id' => $url.'#product',
            'name' => $product->title,
            'description' => self::plain($product->summary) ?: $meta['description'],
            'url' => $url,
            'image' => array_values(array_map([self::class, 'absolute'], $images)),
            'model' => $product->name(),
            'category' => $product->category?->title,
            'brand' => self::node('Brand', ['name' => Site::name()]),
            'manufacturer' => ['@id' => self::id('organization')],
            'additionalProperty' => array_map(fn ($row) => self::node('PropertyValue', ['name' => $row[0], 'value' => $row[1], 'unitText' => $row[2]]),
                array_values(array_filter($specs, fn ($row) => $row[1] !== ''))),
        ]);
    }

    /** Tarih yalnızca panelden girilmişse yazılır: tasarımla gelen yazıların gerçek yayın tarihi bilinmiyor. */
    private static function post(Post $post, array $meta, string $url): array
    {
        $published = $post->published_at;

        return self::node('BlogPosting', [
            '@id' => $url.'#article',
            'headline' => $post->title,
            'description' => $meta['description'],
            'url' => $url,
            'mainEntityOfPage' => $url,
            'image' => array_values(array_unique(array_filter([self::absolute($post->heroUrl()), self::absolute($post->coverUrl())]))),
            'datePublished' => $published?->toAtomString(),
            'dateModified' => $published ? $published->max($post->updated_at)->toAtomString() : null,
            'inLanguage' => $post->otherLanguage() ?? $post->language_code,
            'author' => ['@type' => 'Organization', '@id' => self::id('organization'), 'name' => Site::name(), 'url' => self::absolute('/')],
            'publisher' => ['@id' => self::id('organization')],
        ]);
    }

    private static function faq(array $blocks, string $url): ?array
    {
        $questions = [];
        foreach ($blocks as $block) {
            foreach ($block['type'] === 'faq' ? Ui::items($block['data']['items'] ?? [], 'question') : [] as $row) {
                $answer = self::plain($row['answer'] ?? '');
                if ($answer !== '') {
                    $questions[] = self::node('Question', ['name' => self::plain($row['question']), 'acceptedAnswer' => self::node('Answer', ['text' => $answer])]);
                }
            }
        }

        return $questions ? self::node('FAQPage', ['@id' => $url.'#faq', 'mainEntity' => $questions]) : null;
    }

    // ------------------------------------------------------------------ yardımcılar

    private static function node(string $type, array $data): array
    {
        return ['@type' => $type] + array_filter($data, fn ($value) => $value !== null && $value !== '' && $value !== []);
    }

    private static function id(string $name): string
    {
        return self::absolute('/').'#'.$name;
    }

    private static function absolute(string $url): string
    {
        return $url === '' || preg_match('#^https?://#', $url) ? $url : rtrim(config('app.url'), '/').'/'.ltrim($url, '/');
    }

    private static function plain(?string $html): string
    {
        $text = html_entity_decode(strip_tags(preg_replace('#<(br|/p|/li|/h\d)[^>]*>#i', ' ', (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', str_replace('*', '', $text)));
    }

    private static function encode(array $nodes): string
    {
        return json_encode(['@context' => 'https://schema.org', '@graph' => $nodes], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }
}
