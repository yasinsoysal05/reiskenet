<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menü öğesi bir ürüne ya da ürün kategorisine bağlanabilir (type = product / product_category, item_id = kayıt):
 * ad, adres ve görsel kayıttan gelir. auto_children: mega menüde kategorinin ürünleri elle seçilmedi, otomatik listelenir.
 * Mevcut menü satırları değişmez.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->unsignedBigInteger('item_id')->nullable()->after('type');
            $table->boolean('auto_children')->default(false)->after('item_id');
        });
    }

    public function down(): void
    {
        // Kayda bağlı öğeler sütun olmadan anlamsızdır (adları boş olabilir): menüde boş satır kalmasın.
        DB::table('menus')->whereIn('type', ['product', 'product_category'])->delete();
        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn(['item_id', 'auto_children']);
        });
    }
};
