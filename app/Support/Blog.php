<?php

namespace App\Support;

/** Blog yardımcıları: okuma süresi, kısaltma, başlık kimliği ve içindekiler listesi (yapı betiğindeki mantığın aynısı). */
class Blog
{
    public static function minutes(string $html): int
    {
        $text = preg_replace('/<[^>]+>/u', ' ', $html);
        $words = preg_split('/\s+/u', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY);
        return max(1, (int) ceil(count($words) / 200));
    }

    public static function cut(string $text, int $n): string
    {
        if (mb_strlen($text) <= $n) {
            return $text;
        }
        $s = mb_substr($text, 0, $n - 3);
        $pos = mb_strrpos($s, ' ');
        if ($pos !== false) {
            $s = mb_substr($s, 0, $pos);
        }
        return $s . '…';
    }

    public static function slug(string $title, array &$used): string
    {
        $s = mb_strtolower(strip_tags($title));
        $s = strtr($s, ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i']);
        $s = trim((string) preg_replace('/[^a-z0-9]+/', '-', $s), '-');
        $s = substr($s, 0, 48);
        if ($s === '') {
            $s = 'bolum';
        }
        $name = $s;
        $c = 2;
        while (isset($used[$name])) {
            $name = $s . '-' . $c;
            $c++;
        }
        $used[$name] = true;
        return $name;
    }

    /**
     * Yazı gövdesindeki her <h2>'ye kimlik verir (yoksa) ve içindekiler listesi çıkarır.
     * @return array{0:string,1:array<int,array{0:string,1:string}>}
     */
    public static function prepare(string $html): array
    {
        $used = [];
        $toc = [];
        $body = preg_replace_callback('/<h2([^>]*)>(.*?)<\/h2>/su', function ($m) use (&$used, &$toc) {
            $attrs = $m[1];
            $inner = $m[2];
            if (preg_match('/\sid="([^"]+)"/', $attrs, $im)) {
                $id = $im[1];
                $used[$id] = true;
            } else {
                $id = self::slug($inner, $used);
                $attrs .= ' id="' . $id . '"';
            }
            $toc[] = [$id, trim(html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5, 'UTF-8'))];
            return '<h2' . $attrs . '>' . $inner . '</h2>';
        }, $html);

        return [$body ?? $html, $toc];
    }
}
