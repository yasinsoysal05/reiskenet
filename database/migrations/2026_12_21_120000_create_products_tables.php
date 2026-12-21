<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ürünler modülü: kategoriler ve ürünler. Her dil ayrı satırdır; aynı içeriğin dil sürümleri
 * language_connection_id ile bağlanır (temel dildeki kaydın id'si), sayfa ve blog yazılarıyla aynı düzen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->string('language_code', 20);
            $table->unsignedBigInteger('language_connection_id')->nullable();
            $table->string('title');
            $table->string('menu_title')->nullable();
            $table->string('slug');
            $table->text('summary')->nullable();
            $table->string('cover_image')->nullable();
            $table->json('blocks')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->longText('schema')->nullable();
            $table->string('status', 20)->default('active');
            $table->unsignedInteger('order')->default(0);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['language_code', 'slug']);
            $table->index('language_connection_id');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('language_code', 20);
            $table->unsignedBigInteger('language_connection_id')->nullable();
            $table->foreignId('product_category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->string('title');
            $table->string('short_title')->nullable();
            $table->string('slug');
            $table->string('eyebrow')->nullable();
            $table->text('summary')->nullable();
            $table->text('card_text')->nullable();
            $table->string('menu_note')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('cover_alt')->nullable();
            $table->boolean('card_photo')->default(false); // kart görseli fotoğraf (dekupe değil): kutuyu doldurur
            $table->json('gallery')->nullable();
            $table->string('video_id', 40)->nullable();
            $table->string('video_image')->nullable();
            $table->string('video_title')->nullable();
            $table->json('specs')->nullable();
            $table->json('badges')->nullable();
            $table->string('brochure')->nullable();
            $table->string('brochure_label')->nullable();
            $table->text('note')->nullable();
            $table->json('blocks')->nullable();
            $table->json('related')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->longText('schema')->nullable();
            $table->string('status', 20)->default('active');
            $table->boolean('show_in_menu')->default(true);
            $table->unsignedInteger('order')->default(0);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['language_code', 'slug']);
            $table->index(['language_code', 'status', 'order']);
            $table->index('language_connection_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('product_categories');
    }
};
