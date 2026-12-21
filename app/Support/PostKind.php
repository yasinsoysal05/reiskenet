<?php

namespace App\Support;

/**
 * Yazı türleri. Reiskenet'te tek tür vardır: Blog yazısı (`post`), adresi /blog/{yazı}
 * (öneki Ayarlar › Kalıcı Bağlantılar'dan, dil başına). Liste sayfası tipi `post_list`.
 *
 * Tür altyapısı (posts.type) korunur: ileride ayrı bir yazı modülü gerekirse KINDS'e eklenir.
 */
final class PostKind
{
    public const NEWS = 'post';

    /** tür => [liste sayfası tipi, tekil ad, çoğul ad, panel rota öneki] */
    public const KINDS = [
        self::NEWS => ['post_list', 'Blog yazısı', 'Blog', 'posts'],
    ];

    /** Ek yol kayıtları: tip => [path_type_id, tr, de, en] (PathsTableSeeder da bunu kullanır). */
    public const PATHS = [];

    public static function normalize(?string $kind): string
    {
        return isset(self::KINDS[$kind]) ? $kind : self::NEWS;
    }

    public static function listType(?string $kind): string
    {
        return self::KINDS[self::normalize($kind)][0];
    }

    public static function singular(?string $kind): string
    {
        return self::KINDS[self::normalize($kind)][1];
    }

    public static function plural(?string $kind): string
    {
        return self::KINDS[self::normalize($kind)][2];
    }

    /** Panel rota öneki: posts */
    public static function routePrefix(?string $kind): string
    {
        return self::KINDS[self::normalize($kind)][3];
    }
}
