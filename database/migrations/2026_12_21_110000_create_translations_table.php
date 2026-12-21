<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arayüz metinleri (menü etiketleri, buton yazıları, form metinleri…) panelden düzenlenir.
 * Anahtar, şablonlarda __('...') ile kullanılan Türkçe metindir; her dil için bir satır tutulur.
 * Kayıt yoksa lang/{dil}.json dosyasındaki karşılık, o da yoksa anahtarın kendisi gösterilir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('group', 60)->default('site')->index();
            // Büyük / küçük harf ayrı anahtardır ('Bilgi Alın' ≠ 'Bilgi alın'): ikili karşılaştırma.
            $table->string('key', 500)->collation('utf8mb4_bin');
            $table->string('language_code', 20);
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['key', 'language_code'], 'translations_key_lang_unique');
            $table->index('language_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
