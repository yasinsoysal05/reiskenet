<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Panel › Sayfa Durumları: yayındaki adreslerin son kontrol sonuçları. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('all_pages')) {
            return;
        }
        Schema::create('all_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('url');
            $table->string('status_code');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('all_pages');
    }
};
