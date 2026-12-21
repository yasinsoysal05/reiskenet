<?php

namespace App\Support;

/**
 * YouTube / Vimeo bağlantısını gömülebilir oynatıcı adresine çevirir (galeri bölümü).
 * Yüklenen MP4/WebM dosyaları için null döner; onlar <video> ile oynatılır.
 */
class VideoEmbed
{
    /** @return array{provider: string, id: string, embed: string, thumb: string}|null */
    public static function parse(?string $url): ?array
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return [
                'provider' => 'youtube',
                'id' => $m[1],
                // Çerezsiz alan adı; ilgili videolar kanal dışından önerilmez.
                'embed' => 'https://www.youtube-nocookie.com/embed/'.$m[1].'?autoplay=1&rel=0&modestbranding=1&playsinline=1',
                'thumb' => 'https://i.ytimg.com/vi/'.$m[1].'/hqdefault.jpg',
            ];
        }

        if (preg_match('~vimeo\.com/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d{6,})~', $url, $m)) {
            return [
                'provider' => 'vimeo',
                'id' => $m[1],
                'embed' => 'https://player.vimeo.com/video/'.$m[1].'?autoplay=1&dnt=1',
                'thumb' => '', // Vimeo kapak görseli panelden seçilir.
            ];
        }

        return null;
    }
}
