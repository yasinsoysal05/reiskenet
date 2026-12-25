<?php

namespace App\Support;

use App\Models\Meta;
use App\Models\Post;
use App\Models\Postslug;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tasarım paketi hazırlandıktan sonra eski sitede (reiskenet.com.tr) yayımlanan yazılar: aynı adresle ve gerçek yayın tarihiyle
 * Türkçe blogun başına eklenir. O adreste bir yazı varsa (Çöp Kutusu'ndakiler de) dokunulmaz.
 *
 * Seed'de ve 2026_12_25_120000 migration'ında çalışır. Veri: seeders/data/reiskenet/old-posts.json (yeniden eskiye).
 */
class OldSitePosts
{
    private const LANG = 'tr';

    /** @return int eklenen yazı sayısı */
    public static function run(): int
    {
        $rows = json_decode((string) file_get_contents(database_path('seeders/data/reiskenet/old-posts.json')), true, 512, JSON_THROW_ON_ERROR);
        $used = Postslug::query()->where('lang', self::LANG)->whereIn('url', array_column($rows, 'slug'))->pluck('url')->all();
        $rows = array_values(array_filter($rows, fn ($row) => ! in_array($row['slug'], $used, true)));
        if ($rows === []) {
            return 0;
        }

        DB::transaction(function () use ($rows) {
            $userId = (int) DB::table('users')->min('id');
            DB::table('posts')->where('language_code', self::LANG)->increment('order', count($rows));
            foreach ($rows as $i => $row) {
                $meta = new Meta;
                $meta->forceFill(['title' => $row['meta_title'], 'description' => $row['meta_description'], 'keywords' => '', 'user_id' => $userId])->save();
                $slug = new Postslug;
                $slug->forceFill(['url' => $row['slug'], 'type' => 'post', 'lang' => self::LANG])->save();
                $image = MediaLibrary::idFor($row['image'], $row['title'], $userId);
                $post = new Post;
                $post->forceFill([
                    'language_code' => self::LANG,
                    'title' => $row['title'],
                    'summary' => $row['summary'],
                    'tag' => $row['tag'],
                    'show_in_list' => true,
                    'blocks' => [['id' => 'b_'.Str::lower(Str::random(10)), 'type' => 'rich-text', 'data' => ['title' => '', 'content' => $row['html']]]],
                    'type' => 'post',
                    'status' => 'active',
                    'order' => $i,
                    'user_id' => $userId,
                    'meta_id' => $meta->id,
                    'cover_image_id' => $image,
                    'banner_image_id' => $image,
                    'postslug_id' => $slug->id,
                    'published_at' => $row['published_at'],
                    'created_at' => $row['published_at'],
                ])->saveQuietly();
                $slug->forceFill(['item_id' => $post->id])->save();
            }
        });
        PageCache::flush();

        return count($rows);
    }
}
