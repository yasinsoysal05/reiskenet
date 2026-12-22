<?php

namespace App\Support\Blocks;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Symfony\Component\CssSelector\CssSelectorConverter;

/** HtmlBlockConverter için küçük DOM sarmalayıcısı: CSS seçiciyle arama, metin ve öznitelik okuma. */
class HtmlNode
{
    private static ?CssSelectorConverter $css = null;

    private function __construct(public readonly DOMElement $el, private readonly DOMXPath $xpath) {}

    /** HTML'in tek kök öğesi; birden çok kök varsa ya da HTML boşsa null. */
    public static function parse(string $html): ?self
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $body = $dom->getElementsByTagName('body')->item(0);
        $root = null;
        foreach ($body?->childNodes ?? [] as $node) {
            if ($node instanceof DOMElement && ! $root) {
                $root = $node;
            } elseif ($node instanceof DOMElement || trim($node->textContent) !== '') {
                return null;
            }
        }

        return $root ? new self($root, new DOMXPath($dom)) : null;
    }

    /** @return list<self> */
    public function all(string $selector): array
    {
        self::$css ??= new CssSelectorConverter;
        // "> li" → yalnızca doğrudan çocuklar.
        $prefix = 'descendant::';
        if (str_starts_with($selector, '>')) {
            [$selector, $prefix] = [ltrim(substr($selector, 1)), 'child::'];
        }
        $out = [];
        foreach ($this->xpath->query(self::$css->toXPath($selector, $prefix), $this->el) ?: [] as $node) {
            $out[] = new self($node, $this->xpath);
        }

        return $out;
    }

    public function one(string $selector): ?self
    {
        return $this->all($selector)[0] ?? null;
    }

    public function has(string $selector): bool
    {
        return $this->one($selector) !== null;
    }

    public function is(string $class): bool
    {
        return in_array($class, preg_split('/\s+/', $this->attr('class')), true);
    }

    public function attr(string $name): string
    {
        return $this->el->getAttribute($name);
    }

    /** Öğenin ya da seçicinin düz metni (<br> → satır sonu, boşluklar sadeleştirilir). */
    public function text(?string $selector = null): string
    {
        $node = $selector === null ? $this : $this->one($selector);

        return $node ? self::clean(self::raw($node->el)) : '';
    }

    /** Yalnızca öğenin kendi metni: alt öğelerin (birim, not, ikon) metni alınmaz. */
    public function own(?string $selector = null): string
    {
        $node = $selector === null ? $this : $this->one($selector);
        $text = '';
        foreach ($node?->el->childNodes ?? [] as $child) {
            $text .= $child->nodeType === XML_TEXT_NODE ? $child->nodeValue : '';
        }

        return self::clean($text);
    }

    public function html(): string
    {
        return trim($this->el->ownerDocument->saveHTML($this->el));
    }

    private static function raw(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            $out .= match (true) {
                $child->nodeType === XML_TEXT_NODE => preg_replace('/[ \t\r\n]+/', ' ', $child->nodeValue),
                $child instanceof DOMElement && $child->tagName === 'br' => "\n",
                default => self::raw($child),
            };
        }

        return $out;
    }

    private static function clean(string $text): string
    {
        return trim(preg_replace('/ *\n */', "\n", preg_replace('/[ \t]+/', ' ', $text)), " \t\r\n");
    }
}
