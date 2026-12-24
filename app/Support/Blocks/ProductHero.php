<?php

namespace App\Support\Blocks;

use Illuminate\Support\Str;

/** Ürün üst alanı bloğunun verisi: tasarım verisinden (seed) ve eski ürün sütunlarından bloğa çeviri. */
class ProductHero
{
    public const TYPE = 'product-hero';

    /** @param  array  $row  eyebrow, summary, gallery, video_id, video_image, video_title, specs, badges, brochure, brochure_label, note */
    public static function block(array $row): array
    {
        $rows = fn (string $key, array $fields) => array_values(array_map(
            fn ($item) => array_map(fn ($v) => (string) $v, array_replace(array_fill_keys($fields, ''), array_intersect_key((array) $item, array_flip($fields)))),
            (array) ($row[$key] ?? [])
        ));

        return ['id' => 'b_'.Str::lower(Str::random(10)), 'type' => self::TYPE, 'data' => [
            'eyebrow' => (string) ($row['eyebrow'] ?? ''),
            'text' => (string) ($row['summary'] ?? ''),
            'gallery' => array_values(array_map(fn ($g) => [
                'image' => $g['image'] ?? '', 'alt' => (string) ($g['alt'] ?? ''), 'photo' => ! empty($g['photo']),
            ], (array) ($row['gallery'] ?? []))),
            'video' => ($row['video_id'] ?? '') ? 'https://youtu.be/'.$row['video_id'] : '',
            'video_title' => (string) ($row['video_title'] ?? ''),
            'video_image' => $row['video_image'] ?? '' ?: '',
            'specs' => $rows('specs', ['label', 'value', 'unit']),
            'badges' => $rows('badges', ['icon', 'label']),
            'brochure' => (string) ($row['brochure'] ?? ''),
            'brochure_label' => (string) ($row['brochure_label'] ?? ''),
            'note' => (string) ($row['note'] ?? ''),
        ]];
    }

    /** Ürünün seçili benzerlerini "Ürün kartları" bölümlerine yazar. */
    public static function withRelated(array $blocks, array $related): array
    {
        $ids = array_values(array_filter(array_map('intval', $related)));

        return $ids ? array_map(function ($block) use ($ids) {
            if (($block['type'] ?? '') === 'product-cards') {
                $block['data']['products'] = $ids;
            }

            return $block;
        }, $blocks) : $blocks;
    }
}
