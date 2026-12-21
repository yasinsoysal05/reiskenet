<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reiskenet formları: iletişim / teklif (ürün çoklu seçimi) ve servis talebi (dosya ekli).
 * Ürünler ve ek dosya yolları meta JSON'unda; firma ve ülke ayrı sütunlarda (listede gösterilir).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('company', 160)->nullable()->after('full_name');
            $table->string('country', 80)->nullable()->after('company');
            $table->string('language_code', 20)->nullable()->after('country');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['company', 'country', 'language_code']);
        });
    }
};
