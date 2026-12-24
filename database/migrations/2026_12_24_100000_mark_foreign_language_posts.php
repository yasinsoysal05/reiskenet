<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * İngilizce blogdaki Rusça, Fransızca, Almanca ve Hırvatça yazıların dili işaretlenmemişti: listede İngilizce yazılarla
 * karışıyorlardı. Türkçe blogdaki yabancı dilli yazılar gibi "Yazının dili" girilir ve blog listesinden çıkarılır
 * (adresleri açık kalır). Etiketi ya da dili panelden değiştirilmiş yazıya dokunulmaz.
 */
return new class extends Migration
{
    /** adres => [etiket, dil] */
    protected const POSTS = [
        'davayte-poznakomimsya-s-tekhnologiey-stoyachego-faltsevogo-shva-reis' => ['Русский', 'ru'],
        'dcouvrons-les-techniques-de-joint-debout-reis' => ['Français', 'fr'],
        'lernen-wir-die-reis-stehfalz-technologien-kennen' => ['Deutsch', 'de'],
        'upoznajmo-reis-tehnologije-avova' => ['Hrvatski', 'hr'],
    ];

    public function up(): void
    {
        foreach (self::POSTS as $slug => [$tag, $lang]) {
            $this->posts($slug, $tag)->whereNull('body_lang')->update(['body_lang' => $lang, 'show_in_list' => false]);
        }
    }

    public function down(): void
    {
        foreach (self::POSTS as $slug => [$tag, $lang]) {
            $this->posts($slug, $tag)->where('body_lang', $lang)->update(['body_lang' => null, 'show_in_list' => true]);
        }
    }

    protected function posts(string $slug, string $tag)
    {
        $ids = DB::table('postslugs')->where('lang', 'en')->where('url', $slug)->pluck('id');

        return DB::table('posts')->where('language_code', 'en')->where('tag', $tag)->whereIn('postslug_id', $ids);
    }
};
