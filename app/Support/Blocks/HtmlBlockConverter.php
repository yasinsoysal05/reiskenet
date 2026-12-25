<?php

namespace App\Support\Blocks;

use App\Support\ImageVariants;
use App\Services\BlockService;
use App\Support\Locales;
use App\Support\Site;
use DOMElement;
use DOMNode;

/**
 * "HTML bölümü" bloklarını alanlı bloklara (DesignBlocks) çevirir.
 *
 * Bölüm sınıflarından tanınır, metin / görsel / bağlantıları alanlara okunur, sonra yeni blok çizilip özgün HTML'le karşılaştırılır.
 * İkisi aynı değilse (panelde elle eklenmiş bir öğe, tanınmayan yapı) blok HTML olarak kalır: içerik hiçbir durumda kaybolmaz.
 */
class HtmlBlockConverter
{
    /** Son çevrilemeyen blok için neden (rapor ve hata ayıklama). */
    public string $reason = '';

    public function __construct(private readonly BlockService $service) {}

    /**
     * @return array{blocks: array, converted: int, kept: list<string>}
     */
    public function convertAll(array $blocks, string $lang): array
    {
        $previous = app()->getLocale();
        Locales::activate($lang);
        $converted = 0;
        $kept = [];
        try {
            foreach ($blocks as $i => $block) {
                if (($block['type'] ?? '') !== 'html') {
                    continue;
                }
                if ($new = $this->convert($block)) {
                    $blocks[$i] = $new;
                    $converted++;
                } else {
                    $kept[] = $this->reason;
                }
            }
        } finally {
            app()->setLocale($previous);
            \Carbon\Carbon::setLocale($previous);
        }

        return ['blocks' => $blocks, 'converted' => $converted, 'kept' => $kept];
    }

    /** Alanlı blok; HTML tanınmıyorsa ya da birebir çizilemiyorsa null. */
    public function convert(array $block): ?array
    {
        $html = (string) ($block['data']['html'] ?? '');
        $root = HtmlNode::parse($html);
        $match = $root ? $this->read($root) : null;
        if (! $match) {
            $this->reason = 'tanınmayan yapı: '.mb_substr(trim(preg_replace('/\s+/', ' ', $html)), 0, 90);

            return null;
        }
        [$type, $data] = $match;
        $new = ['id' => $block['id'] ?? $this->service->createBlock($type)['id'], 'type' => $type, 'data' => array_replace($this->service->defaultData($type), $data)];
        if (! empty($block['hidden'])) {
            $new['hidden'] = true;
        }

        ImageVariants::$responsive = false;
        try {
            $difference = $this->difference($root, HtmlNode::parse($this->service->renderBlock($new)));
        } finally {
            ImageVariants::$responsive = true;
        }
        if ($difference !== null) {
            $this->reason = $type.': '.$difference;

            return null;
        }

        return $new;
    }

    // ------------------------------------------------------------------ karşılaştırma

    /** İki HTML'in görünen farkı (ilk farklı satır) ya da null. */
    private function difference(HtmlNode $old, ?HtmlNode $new): ?string
    {
        if (! $new) {
            return 'çizilemedi';
        }
        // Başlığı kimliksiz bölümlerde yeni şablon kimlik ekler; içerik farkı sayılmaz.
        $ids = $old->has('h1[id], h2[id], p[id]');
        $a = $this->canonical($old->el, $ids);
        $b = $this->canonical($new->el, $ids);
        foreach ($a as $i => $line) {
            if ($line !== ($b[$i] ?? null)) {
                return mb_substr($line, 0, 120).' ≠ '.mb_substr($b[$i] ?? '(yok)', 0, 120);
            }
        }

        return count($b) > count($a) ? '(yok) ≠ '.mb_substr($b[count($a)], 0, 120) : null;
    }

    /** @return list<string> öğeler ve metinler; içerik olmayan farklar (boşluk, öznitelik sırası, görsel ölçüsü, erişilebilirlik etiketi) atılır */
    private function canonical(DOMElement $el, bool $ids): array
    {
        $class = preg_split('/\s+/', trim($el->getAttribute('class')), -1, PREG_SPLIT_NO_EMPTY);
        $only = $this->onlyChild($el);
        // <div class="container"><div class="overview"> ile <div class="container overview"> aynı düzendir.
        if ($only && $class === ['container'] && in_array($only->getAttribute('class'), ['overview', 'faq-wrap'], true)) {
            $class[] = $only->getAttribute('class');
        } else {
            $only = null;
        }
        sort($class);

        $attributes = [];
        foreach ($el->attributes as $attribute) {
            $name = $attribute->name;
            if (in_array($name, ['class', 'width', 'height', 'decoding', 'aria-label', 'aria-labelledby'], true)
                || ($name === 'title' && $el->tagName === 'iframe')
                || ($name === 'id' && (! $ids || $el->parentNode->nodeName === 'aside') && preg_match('/^(h[1-3]|p)$/', $el->tagName))) {
                continue;
            }
            $value = $name === 'style' ? $this->style($attribute->value) : trim($attribute->value);
            if ($name === 'style' && $value === '') {
                continue;
            }
            $attributes[] = $name.'="'.(in_array($name, ['open', 'loop', 'muted', 'playsinline'], true) ? '' : $value).'"';
        }
        sort($attributes);
        $out = [rtrim('<'.$el->tagName.($class ? ' .'.implode('.', $class) : '').' '.implode(' ', $attributes))];

        // "Ana Sayfa" bağlantısı Dil Metinleri'nden gelir.
        if ($el->tagName === 'ol' && $el->parentNode instanceof DOMElement && $el->parentNode->getAttribute('class') === 'breadcrumb') {
            foreach (array_slice(iterator_to_array($el->getElementsByTagName('li')), 1) as $li) {
                $out = array_merge($out, $this->canonical($li, $ids));
            }

            return $out;
        }

        $inner = $only ?? $el;
        foreach ($inner->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $out = array_merge($out, $this->canonical($child, $ids));
            } elseif ($child->nodeType === XML_TEXT_NODE && ($text = $this->normalText($child)) !== '') {
                $out[] = $text;
            }
        }
        $out[] = '</'.$el->tagName;

        return $out;
    }

    private function onlyChild(DOMElement $el): ?DOMElement
    {
        $found = null;
        foreach ($el->childNodes as $child) {
            if ($child instanceof DOMElement) {
                if ($found) {
                    return null;
                }
                $found = $child;
            } elseif (trim($child->textContent) !== '') {
                return null;
            }
        }

        return $found;
    }

    private function normalText(DOMNode $node): string
    {
        $text = preg_replace('/[ \t\r\n]+/', ' ', $node->nodeValue);
        $inline = fn (?DOMNode $n) => $n instanceof DOMElement && in_array($n->tagName, ['a', 'b', 'em', 'i', 'small', 'span', 'strong', 'sub', 'sup', 'u'], true);
        if (trim($text, ' ') === '') {
            // Buton satırı ve video kapağı esnek / konumlu kutulardır: aradaki boşluk çizilmez.
            $ignored = preg_match('/(^|\s)(btn-row|lite-yt)(\s|$)/', $node->parentNode->getAttribute('class'));

            return ! $ignored && $text !== '' && $inline($node->previousSibling) && $inline($node->nextSibling) ? ' ' : '';
        }
        if (! $inline($node->previousSibling)) {
            $text = ltrim($text, ' ');
        }

        return $inline($node->nextSibling) ? $text : rtrim($text, ' ');
    }

    private function style(string $style): string
    {
        $out = [];
        foreach (array_filter(array_map('trim', explode(';', $style))) as $rule) {
            [$name, $value] = array_map('trim', explode(':', $rule, 2) + [1 => '']);
            if ($name === '--d') {
                $value = (string) (float) $value;
                if ($value === '0') {
                    continue;
                }
            }
            $out[] = $name.':'.$value;
        }
        sort($out);

        return implode(';', $out);
    }

    // ------------------------------------------------------------------ okuma

    /** @return array{0: string, 1: array}|null */
    private function read(HtmlNode $r): ?array
    {
        $type = match (true) {
            $r->is('hero') => 'home-hero',
            $r->is('ph') => 'page-header',
            $r->is('page-head') => 'category-header',
            $r->is('subnav') => 'page-nav',
            $r->is('mq') => 'marquee',
            $r->is('series') => 'model-showcase',
            $r->is('series__cta'), $r->is('cta2') => 'cta-band',
            $r->is('why') => 'feature-cards',
            $r->is('rev'), $r->has('ul.quotes') => 'testimonials',
            ! $r->is('section') => null,
            $r->has('.cats') => 'category-cards',
            $r->has('ul.panels') => 'image-panels',
            $r->has('.acc'), $r->has('.faq') => 'faq',
            $r->has('ul.dcs') => 'documents',
            $r->has('.prose--narrow') => 'legal-text',
            $r->has('ol.tl2') => 'timeline',
            $r->has('ul.cx') => 'contact-cards',
            $r->has('.mapwrap') => 'map-card',
            $r->has('ul.svc') => 'service-cards',
            $r->has('ol.proc') => 'process-steps',
            $r->has('.story') => 'story',
            $r->has('.seo') => 'info-cards',
            $r->has('.article__main') => 'article-aside',
            $r->has('.overview__text') => 'overview',
            $r->has('ul.equip') => 'equipment',
            $r->has('ol.steps') => 'photo-steps',
            $r->has('table.spec-table') => 'tech-specs',
            $r->has('table.compare'), $r->has('table.cmp') => 'compare-table',
            $r->has('.bars--wide') => 'material-ranges',
            $r->has('ul.trust-grid') => 'trust-cards',
            $r->has('.vcard') => 'video-card',
            $r->has('ul.guide') => 'guide-cards',
            $r->has('.grid-3 > a.card') => 'link-cards',
            default => null,
        };
        if (! $type) {
            return null;
        }
        $data = $this->{lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $type))))}($r);

        return [$type, $data];
    }

    /** Üst başlık, başlık, açıklama ve bölüm ayarları. */
    private function head(HtmlNode $r, ?string $scope = null): array
    {
        $box = $scope ? $r->one($scope) : ($r->one('.shead') ?? $r->one('.sec-title') ?? $r->one('.sec-head'));
        $h = $box?->one('h1, h2');
        $text = '';
        foreach ($box?->all('p') ?? [] as $p) {
            if (! $p->is('eyebrow')) {
                $text = $p->text();
                break;
            }
        }

        return [
            'eyebrow' => $box?->text('p.eyebrow') ?? '',
            'title' => $h?->text() ?? '',
            'text' => $text,
            'heading_id' => $h?->attr('id') ?: '',
            'head_style' => match (true) { $r->has('.shead') => 'split', $r->has('.sec-title') => 'title', default => 'simple' },
        ] + $this->settings($r);
    }

    private function settings(HtmlNode $r): array
    {
        return [
            'background' => $r->is('dk') ? 'dark' : ($r->is('is-white') ? 'white' : 'light'),
            'anchor' => $r->attr('id'),
        ];
    }

    /** @return list<array> seçicideki her öğe için $read */
    private function each(HtmlNode $r, string $selector, callable $read): array
    {
        return array_map($read, $r->all($selector));
    }

    private function icon(?HtmlNode $r, string $selector = 'svg use'): string
    {
        return str_replace('#i-', '', $r?->one($selector)?->attr('href') ?? '');
    }

    private function image(?HtmlNode $img, string $key = 'image'): array
    {
        return [$key => $img?->attr('src') ?? '', $key.'_alt' => $img?->attr('alt') ?? ''];
    }

    private function rich(array $nodes): string
    {
        return implode("\n", array_map(fn (HtmlNode $n) => preg_replace('/^<p class="reveal">/', '<p>', $n->html()), $nodes));
    }

    /** İlk düz paragraf (üst başlık, giriş gibi sınıflılar hariç). */
    private function paragraph(HtmlNode $r): string
    {
        foreach ($r->all('p') as $p) {
            if ($p->attr('class') === '') {
                return $p->text();
            }
        }

        return '';
    }

    private function strings(HtmlNode $r, string $selector): array
    {
        return $this->each($r, $selector, fn (HtmlNode $n) => $n->text());
    }

    /** WhatsApp bağlantısının hazır mesajı; Ayarlar'daki numaraya gitmiyorsa null, genel mesajsa ''. */
    private function whatsappMessage(string $url): ?string
    {
        if ($url === Site::whatsapp()) {
            return '';
        }
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $message = (string) ($query['text'] ?? '');

        return $message !== '' && $url === Site::whatsapp($message) ? $message : null;
    }

    private function buttons(?HtmlNode $box): array
    {
        $contact = Site::contact();

        return $box ? $this->each($box, 'a.btn', function (HtmlNode $a) use ($contact) {
            $url = $a->attr('href');
            $button = ['label' => $a->text(), 'action' => 'link', 'url' => $url, 'message' => '', 'style' => $a->is('btn--ghost') ? 'ghost' : 'primary', 'icon' => $this->icon($a)];
            $message = $a->is('btn--wa') ? $this->whatsappMessage($url) : null;

            return match (true) {
                $message !== null => ['action' => 'whatsapp', 'url' => '', 'message' => $message, 'icon' => ''] + $button,
                $url === $contact['phone_href'] => ['action' => 'phone', 'url' => ''] + $button,
                $url === 'mailto:'.$contact['email'] => ['action' => 'mail', 'url' => ''] + $button,
                default => $button,
            };
        }) : [];
    }

    private function crumbs(HtmlNode $r): array
    {
        $items = $r->all('.breadcrumb li');
        $current = $r->text('.breadcrumb [aria-current]');

        return [
            'crumb' => $current === $r->text('h1') ? '' : $current,
            'parents' => array_map(fn (HtmlNode $li) => ['label' => $li->text(), 'url' => $li->one('a')?->attr('href') ?? ''], array_slice($items, 1, -1)),
        ];
    }

    private function stats(HtmlNode $r, string $selector): array
    {
        return $this->each($r, $selector, function (HtmlNode $li) {
            $suffix = $li->text('b sup');

            return ['value' => $li->text('b span') ?: $li->own('b'), 'suffix' => $suffix, 'label' => $li->text('> span')];
        });
    }

    private function specs(HtmlNode $r, string $selector): array
    {
        return $this->each($r, $selector, fn (HtmlNode $n) => ['label' => $n->text('dt'), 'value' => $n->own('dd'), 'unit' => $n->text('dd small')]);
    }

    private function ranges(HtmlNode $r): array
    {
        $unit = 'mm';
        $rows = $this->each($r, '.bar', function (HtmlNode $n) use (&$unit) {
            preg_match('/^(\S+?)–(\S+)\s+(.+)$/u', $n->text('.bar__val'), $m);
            $unit = $m[3] ?? $unit;

            return ['label' => $n->text('.bar__name'), 'min' => $m[1] ?? '', 'max' => $m[2] ?? ''];
        });
        $axis = $this->strings($r, '.bars__axis span');

        return ['ranges' => $rows, 'unit' => $unit, 'axis_min' => $axis[0] ?? '', 'axis_max' => end($axis) ?: ''];
    }

    private function cards(HtmlNode $r, string $selector, string $heading = 'h3'): array
    {
        return $this->each($r, $selector, fn (HtmlNode $n) => [
            'icon' => $this->icon($n), 'title' => $n->text($heading), 'text' => $this->paragraph($n),
        ]);
    }

    // ------------------------------------------------------------------ bölüm tipleri

    private function homeHero(HtmlNode $r): array
    {
        return [
            'eyebrow' => $r->text('.hero__copy p.eyebrow'),
            'title' => implode("\n", $this->each($r, 'h1 .hl', fn (HtmlNode $n) => trim(html_entity_decode(strip_tags(preg_replace('~</?em>~', '*', $n->html())), ENT_QUOTES | ENT_HTML5)))),
            'heading_id' => $r->one('h1')?->attr('id') ?? '',
            'anchor' => $r->attr('id'),
            'buttons' => $this->buttons($r->one('.btn-row')),
            'scroll_label' => $r->text('.hero__scroll span'),
            'scroll_url' => $r->one('.hero__scroll')?->attr('href') ?? '',
            'image' => $r->one('.hero__media img')?->attr('src') ?? '',
            'video' => $r->one('video')?->attr('data-src') ?? '',
            'stats' => $this->stats($r, '.stats li'),
        ];
    }

    private function pageHeader(HtmlNode $r): array
    {
        return [
            'eyebrow' => $r->text('p.eyebrow'),
            'title' => $r->text('h1'),
            'text' => $r->text('p.lead'),
            'heading_id' => $r->one('h1')?->attr('id') ?? '',
            'anchor' => $r->attr('id'),
            'size' => $r->is('ph--t') ? 'tall' : 'small',
            'ghost' => $r->text('.ph__ghost'),
            'image' => $r->one('.ph__bg img')?->attr('src') ?? '',
            'products' => $this->each($r, '.ph__prods img', fn (HtmlNode $n) => ['image' => $n->attr('src')]),
            'buttons' => $this->buttons($r->one('.qa') ?? $r->one('.btn-row')),
            'tabs' => $this->each($r, '.tabs a', fn (HtmlNode $a) => ['label' => $a->text(), 'url' => $a->attr('href'), 'icon' => $this->icon($a), 'active' => $a->attr('aria-current') !== '']),
            'stats' => $this->stats($r, '.ph__stats li'),
        ] + $this->crumbs($r);
    }

    private function categoryHeader(HtmlNode $r): array
    {
        $image = $r->one('.page-head__media img');

        return [
            'eyebrow' => $r->text('p.eyebrow'),
            'title' => $r->text('h1'),
            'text' => $r->text('p.lead'),
            'heading_id' => $r->one('h1')?->attr('id') ?? '',
            'anchor' => $r->attr('id'),
            'ghost' => $r->text('.ph__ghost'),
            'background_image' => $r->one('.ph__bg img')?->attr('src') ?? '',
            'specs' => $this->specs($r, '.page-specs > div'),
            'natural' => (bool) $image?->is('nat'),
            'dimension' => $r->text('.dim'),
        ] + $this->image($image) + $this->crumbs($r);
    }

    private function pageNav(HtmlNode $r): array
    {
        return ['items' => $this->each($r, 'li a', fn (HtmlNode $a) => ['label' => $a->text(), 'url' => $a->attr('href')])];
    }

    private function marquee(HtmlNode $r): array
    {
        return ['items' => $this->strings($r, '.mq__track > span')];
    }

    private function categoryCards(HtmlNode $r): array
    {
        return $this->head($r) + ['items' => $this->each($r, 'article.cat', fn (HtmlNode $n) => [
            'number' => $n->text('.cat__no'), 'tag' => $n->text('.cat__tag'), 'title' => $n->text('h3'), 'subtitle' => $n->text('p.sub'),
            'text' => $this->paragraph($n), 'chips' => $this->strings($n, '.cchips li'), 'link_label' => $n->text('a.go'), 'url' => $n->one('a.go')?->attr('href') ?? '',
        ] + $this->image($n->one('.cat__img img')))];
    }

    private function modelShowcase(HtmlNode $r): array
    {
        return $this->head($r, '.series__head') + ['items' => $this->each($r, 'article.mdl', fn (HtmlNode $n) => [
            'kicker' => $n->text('p.mdl__k'), 'title' => $n->text('h3'), 'text' => $this->paragraph($n),
            'specs' => $this->specs($n, 'dl.spec > div'), 'buttons' => $this->buttons($n->one('.btn-row')),
        ] + $this->image($n->one('img')))];
    }

    private function featureCards(HtmlNode $r): array
    {
        return $this->head($r) + [
            'layout' => $r->has('.why__list--4') ? 'four' : 'mixed',
            'items' => $this->each($r, 'li.why__c', fn (HtmlNode $n) => [
                'icon' => $this->icon($n), 'title' => $n->text('h3'), 'text' => $this->paragraph($n),
                'big_value' => $n->text('.why__big b'), 'big_unit' => $n->text('.why__big small'),
            ]),
        ];
    }

    private function ctaBand(HtmlNode $r): array
    {
        return [
            'title' => $r->text('h2'),
            'text' => $r->text('p'),
            'heading_id' => $r->one('h2')?->attr('id') ?? '',
            'anchor' => $r->attr('id'),
            'buttons' => $this->buttons($r->one('.btn-row')),
            'style' => $r->is('cta2') ? 'closing' : ($r->has('.container > div.reveal') ? 'product' : 'band'),
        ];
    }

    private function imagePanels(HtmlNode $r): array
    {
        $list = $r->one('.mats');

        return $this->head($r) + [
            'items' => $this->each($r, 'li.pn', fn (HtmlNode $n) => ['title' => $n->text('h3'), 'text' => $n->text('p')] + $this->image($n->one('img'))),
            'list_title' => $list?->text('h3') ?? '',
            'list_text' => $list?->text('p') ?? '',
            'list' => $list ? $this->each($list, 'li', fn (HtmlNode $n) => ['label' => $n->own(), 'value' => $n->text('span')]) : [],
        ];
    }

    private function testimonials(HtmlNode $r): array
    {
        $slider = $r->is('rev');

        return $this->head($r) + [
            'layout' => $slider ? 'slider' : 'grid',
            'hint' => $r->text('.rev__hint'),
            'items' => $this->each($r, $slider ? '.rev__row figure' : '.quotes > li', fn (HtmlNode $n) => [
                'text' => $n->text('blockquote'), 'name' => $n->own('figcaption'), 'role' => $n->text('figcaption small'),
            ]),
        ];
    }

    private function faq(HtmlNode $r): array
    {
        $layout = $r->has('.faq-side') ? 'side' : ($r->has('.faq__side') ? 'home' : 'stack');
        $side = $r->one('.faq-side') ?? $r->one('.faq__side');
        $image = $side?->one('img');
        $link = $side?->one('a');

        return $this->head($r, ['side' => '.faq-side', 'home' => '.faq__side', 'stack' => null][$layout]) + [
            'layout' => $layout,
            'items' => $this->each($r, 'details', fn (HtmlNode $n) => ['question' => $n->text('summary'), 'answer' => $this->rich(($n->one('.faq__a') ?? $n->one('.acc__b'))?->all('> *') ?? [])]),
            'link_label' => $link?->text() ?? '',
            'link_url' => $link?->attr('href') ?? '',
            'contain' => str_contains($image?->attr('style') ?? '', 'contain'),
        ] + $this->image($image);
    }

    private function documents(HtmlNode $r): array
    {
        return $this->head($r) + [
            'button_label' => $r->text('li.dc a.btn'),
            'items' => $this->each($r, 'li.dc', fn (HtmlNode $n) => [
                'title' => $n->text('h3'), 'tag' => $n->text('.dc__tag'), 'text' => $this->paragraph($n), 'file' => $n->one('a.btn')?->attr('href') ?? '',
            ] + $this->image($n->one('img'))),
        ];
    }

    private function legalText(HtmlNode $r): array
    {
        return [
            'content' => $this->rich(array_values(array_filter($r->all('.prose > *'), fn (HtmlNode $n) => ! $n->is('legal-note')))),
            'note' => $r->text('.legal-note'),
        ] + $this->settings($r);
    }

    private function timeline(HtmlNode $r): array
    {
        return $this->head($r) + ['items' => $this->each($r, 'li.tl2__y', fn (HtmlNode $n) => [
            'year' => $n->text('.tl2__year'),
            'events' => $this->each($n, '.tl2__ev > li', fn (HtmlNode $e) => ['title' => $e->text('b'), 'place' => $e->text('span')]),
        ])];
    }

    private function contactCards(HtmlNode $r): array
    {
        $contact = Site::contact();

        return ['items' => $this->each($r, 'ul.cx > li', function (HtmlNode $n) use ($contact) {
            $url = $n->one('a.link')?->attr('href') ?? '';
            $value = $n->text('.cx__v');
            $message = str_contains($url, 'wa.me') ? $this->whatsappMessage($url) : null;
            $card = ['kind' => 'link', 'title' => $n->text('h3'), 'value' => $value, 'link_label' => $n->text('a.link'), 'message' => '', 'url' => $url, 'icon' => $this->icon($n, '.cx__i use')];

            return match (true) {
                $message !== null => ['kind' => 'whatsapp', 'message' => $message, 'url' => '', 'icon' => ''] + $card,
                $url === $contact['phone_href'] => ['kind' => 'phone', 'value' => $value === $contact['phone'] ? '' : $value, 'url' => '', 'icon' => ''] + $card,
                $url === 'mailto:'.$contact['email'] => ['kind' => 'mail', 'value' => $value === $contact['email'] ? '' : $value, 'url' => '', 'icon' => ''] + $card,
                default => $card,
            };
        })] + $this->settings($r);
    }

    private function mapCard(HtmlNode $r): array
    {
        parse_str((string) parse_url($r->one('iframe')?->attr('src') ?? '', PHP_URL_QUERY), $query);

        return $this->head($r) + [
            'query' => (string) ($query['q'] ?? ''),
            'tag' => $r->text('.mapcard .tag'),
            'card_title' => $r->text('.mapcard h3'),
            'address' => $r->text('.mapcard p'),
            'link_label' => $r->text('.mapcard a.link'),
        ];
    }

    private function serviceCards(HtmlNode $r): array
    {
        return $this->head($r) + ['items' => $this->cards($r, 'ul.svc > li')];
    }

    private function processSteps(HtmlNode $r): array
    {
        return $this->head($r) + ['items' => $this->each($r, 'ol.proc > li', fn (HtmlNode $n) => ['title' => $n->text('h3'), 'text' => $n->text('p')])];
    }

    private function story(HtmlNode $r): array
    {
        $title = $r->one('.story__big');

        return [
            'eyebrow' => $r->text('p.eyebrow'),
            'title' => $title?->text() ?? '',
            'heading_id' => $title?->attr('id') ?? '',
            'content' => $this->rich(array_values(array_filter($r->all('.story__txt > *'), fn (HtmlNode $n) => ! $n->is('eyebrow') && ! $n->is('story__big') && ! $n->is('btn-row')))),
            'buttons' => $this->buttons($r->one('.btn-row')),
            'tag_value' => $r->text('.story__tag b'),
            'tag_label' => $r->text('.story__tag span'),
        ] + $this->image($r->one('.story__fig img')) + $this->settings($r);
    }

    private function infoCards(HtmlNode $r): array
    {
        return $this->head($r, '.seo__lead') + ['items' => $this->each($r, 'article.seo__c', fn (HtmlNode $n) => [
            'title' => $n->text('h3'),
            'content' => $this->rich(array_values(array_filter($n->all('> *'), fn (HtmlNode $c) => ! $c->is('seo__n') && $c->el->tagName !== 'h3'))),
        ])];
    }

    private function articleAside(HtmlNode $r): array
    {
        return ['lead' => $r->text('p.lead')] + $this->head($r, '.article__main') + [
            'sections' => $this->each($r, '.article__main > div', fn (HtmlNode $n) => [
                'title' => $n->text('h3'), 'content' => $this->rich(array_values(array_filter($n->all('> *'), fn (HtmlNode $c) => $c->el->tagName !== 'h3'))),
            ]),
            'aside_title' => $r->text('aside h3'),
            'items' => $this->each($r, 'ul.adv > li', fn (HtmlNode $n) => ['title' => $n->text('h4'), 'text' => $n->text('p'), 'green' => $n->is('adv--green')]),
        ];
    }

    private function linkCards(HtmlNode $r): array
    {
        return $this->head($r) + ['items' => $this->each($r, '.grid-3 > a.card', fn (HtmlNode $n) => [
            'count' => $n->text('.row__count'), 'title' => $n->text('h3'), 'text' => $n->text('p'), 'link_label' => $n->text('.link'), 'url' => $n->attr('href'),
            'icon' => $this->icon($n, '.card__body > svg use'),
        ] + $this->image($n->one('img')))];
    }

    private function overview(HtmlNode $r): array
    {
        $image = $r->one('.overview__fig img');

        return ['lead' => $r->text('p.lead')] + $this->head($r, '.overview__text') + [
            'content' => $this->rich(array_values(array_filter($r->all('.overview__text > *'), fn (HtmlNode $n) => ! in_array($n->el->tagName, ['h2'], true) && ! $n->is('eyebrow') && ! $n->is('lead') && ! $n->is('ticks')))),
            'ticks' => $this->strings($r, 'ul.ticks > li'),
            'side' => $image ? 'image' : 'numbers',
            'numbers' => $this->each($r, '.bignums > div', fn (HtmlNode $n) => ['value' => $n->text('.sp > span'), 'unit' => $n->text('.sp small'), 'label' => $n->text('p')]),
        ] + $this->image($image);
    }

    private function equipment(HtmlNode $r): array
    {
        return $this->head($r) + [
            'items' => $this->each($r, 'ul.equip > li', fn (HtmlNode $n) => [
                'title' => $n->text('h3'), 'text' => $n->text('p'), 'fit' => $n->has('.media--pad') ? 'pad' : 'cover', 'icon' => $this->icon($n),
            ] + $this->image($n->one('img'))),
            'extras' => $this->each($r, '.extras > .extra', fn (HtmlNode $n) => [
                'tag' => $n->text('small'), 'title' => $n->text('h3'), 'text' => $n->text('p'), 'contain' => (bool) $n->one('img')?->is('contain'),
            ] + $this->image($n->one('img'))),
        ];
    }

    private function photoSteps(HtmlNode $r): array
    {
        return $this->head($r) + ['items' => $this->each($r, 'ol.steps > li', fn (HtmlNode $n) => [
            'tag' => preg_replace('/^\d+(\s*·\s*)?/u', '', $n->text('.step__no')), 'title' => $n->text('h3'), 'text' => $n->text('p'), 'icon' => $this->icon($n),
        ] + $this->image($n->one('img')))];
    }

    private function techSpecs(HtmlNode $r): array
    {
        $side = match (true) { $r->has('.bars') => 'ranges', $r->has('.tech__hl') => 'highlights', default => 'none' };

        return $this->head($r) + [
            'caption' => $r->text('caption'),
            'rows' => $this->each($r, '.spec-table tbody tr', fn (HtmlNode $n) => ['label' => $n->text('th'), 'value' => $n->own('td'), 'note' => $n->text('td small')]),
            'side' => $side,
            'side_title' => $side === 'ranges' ? $r->text('.bars h3') : $r->text('.tech__hl p.eyebrow'),
            'highlights' => $this->each($r, '.tech__stats > li', fn (HtmlNode $n) => ['value' => $n->own('b'), 'note' => $n->text('b small'), 'label' => $n->text('> span')]),
            'ticks' => $this->strings($r, '.tech__ticks > li'),
            'buttons' => $this->buttons($r->one('.tech__btns')),
            'drawing_layout' => $r->has('.drawing__cols') ? 'split' : 'full',
            'forms' => $this->each($r, 'ul.forms > li', fn (HtmlNode $n) => ['label' => $n->text('b'), 'text' => $n->own()]),
        ] + ($side === 'ranges' ? $this->ranges($r) : []) + $this->image($r->one('.drawing img'), 'drawing');
    }

    private function compareTable(HtmlNode $r): array
    {
        $list = $r->has('table.cmp');
        $link = $r->one('.table-hint a');
        $cell = function (HtmlNode $n) {
            $style = match (true) { $n->is('no') => 'no', $n->has('.yes') => 'yes', $n->has('b') => 'bold', $n->has('.cmp__n') => 'number', default => '' };

            return ['text' => $style === 'number' ? $n->text('.cmp__n').' '.$n->text('small') : $n->text(), 'style' => $style, 'url' => $n->one('a')?->attr('href') ?? ''];
        };

        return $this->head($r) + [
            'style' => $list ? 'list' : ($r->has('.compare--s') ? 'small' : 'wide'),
            'caption' => $r->text('caption'),
            'table' => [
                'columns' => $this->each($r, 'thead th', fn (HtmlNode $n) => ['text' => $n->text(), 'url' => $n->one('a')?->attr('href') ?? '']),
                'rows' => $this->each($r, 'tbody tr', fn (HtmlNode $n) => ['cells' => array_map($cell, $n->all('> *'))]),
            ],
            'hint' => $r->own('.table-hint'),
            'link_label' => $link?->text() ?? '',
            'link_url' => $link?->attr('href') ?? '',
        ];
    }

    private function materialRanges(HtmlNode $r): array
    {
        return $this->head($r) + $this->ranges($r);
    }

    private function trustCards(HtmlNode $r): array
    {
        return $this->head($r) + ['compact' => $r->has('.trust-grid--3'), 'items' => $this->cards($r, 'ul.trust-grid > li')];
    }

    private function videoCard(HtmlNode $r): array
    {
        return $this->head($r, '.vcard__info') + [
            'youtube' => $r->one('button')?->attr('data-yt') ?? '',
            'video_title' => $r->text('.vcard__info h3'),
            'duration' => $r->text('.lite-yt__time'),
            'image' => $r->one('button img')?->attr('src') ?? '',
        ];
    }

    private function guideCards(HtmlNode $r): array
    {
        return $this->head($r) + ['items' => $this->each($r, 'ul.guide > li', fn (HtmlNode $n) => [
            'question' => $n->text('.guide__q'), 'answer' => $n->text('.guide__a'), 'text' => $this->paragraph($n),
            'link_label' => $n->text('a.link'), 'url' => $n->one('a.link')?->attr('href') ?? '',
        ])];
    }
}
