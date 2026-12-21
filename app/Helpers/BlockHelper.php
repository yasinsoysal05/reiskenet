<?php

namespace App\Helpers;

use App\Services\BlockService;

class BlockHelper
{
    protected static ?BlockService $blockService = null;

    protected static function service(): BlockService
    {
        return self::$blockService ??= new BlockService();
    }

    /**
     * @param  array  $ctx  Bloklara geçirilecek bağlam (ör. ['page' => $page])
     */
    public static function renderBlocks($blocks, $context = 'frontend', array $ctx = []): string
    {
        if (empty($blocks)) {
            return '';
        }

        return self::service()->renderBlocks($blocks, $context, $ctx);
    }

    public static function renderBlock($block, $context = 'frontend', array $ctx = []): string
    {
        return self::service()->renderBlock($block, $context, $ctx);
    }

    /**
     * JSON metni ya da dizi olarak gelen blokları güvenle diziye çevirir.
     */
    public static function safeDecodeBlocks($blocks): array
    {
        if (is_array($blocks)) {
            return $blocks;
        }

        if (is_string($blocks) && $blocks !== '') {
            $decoded = json_decode($blocks, true);
            // Bazı eski kayıtlarda dizi, JSON metni olarak iki kez kodlanmış.
            if (is_string($decoded)) {
                $decoded = json_decode($decoded, true);
            }

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    /** İçerikteki belirli tipte ilk bloğun verisi (alan varsayılanlarıyla birleşmiş). */
    public static function data($blocks, string $type): array
    {
        return self::service()->firstData($blocks, $type);
    }
}
