<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blog yazısı alanları:
 * - tag: karttaki etiket ("Rehber", "Ürün", "Bakım"…)
 * - body_lang: yazı sitenin dilinden farklı bir dilde yazılmışsa o dil (fr, ru…; <article lang="..">, üstte "Blog · FR")
 * - show_in_list: blog listesinde ve önceki / sonraki gezinmesinde görünür (kapalıysa yalnızca adresiyle açılır)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('tag', 60)->nullable()->after('summary');
            $table->string('body_lang', 10)->nullable()->after('tag');
            $table->boolean('show_in_list')->default(true)->after('body_lang');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['tag', 'body_lang', 'show_in_list']);
        });
    }
};
