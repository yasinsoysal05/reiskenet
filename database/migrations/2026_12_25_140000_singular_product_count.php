<?php

use App\Support\DatabaseTranslationLoader;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Tek ürünlü kategoride menü "1 products" yazıyordu. Panelden değiştirilmiş çeviriye dokunulmaz. */
return new class extends Migration
{
    private const TEXTS = [
        'en' => [':count products', ':count product|:count products'],
        'de' => [':count Produkte', ':count Produkt|:count Produkte'],
        'fr' => [':count produits', ':count produit|:count produits'],
    ];

    public function up(): void
    {
        foreach (self::TEXTS as $lang => [$old, $new]) {
            $this->replace($lang, $old, $new);
        }
        DatabaseTranslationLoader::flush();
    }

    public function down(): void
    {
        foreach (self::TEXTS as $lang => [$old, $new]) {
            $this->replace($lang, $new, $old);
        }
        DatabaseTranslationLoader::flush();
    }

    private function replace(string $lang, string $from, string $to): void
    {
        DB::table('translations')->where('language_code', $lang)->where('key', ':count ürün')->where('value', $from)->update(['value' => $to]);
    }
};
