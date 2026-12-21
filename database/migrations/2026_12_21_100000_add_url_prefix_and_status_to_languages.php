<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Diller panelden yönetilir: adres öneki (Almanca için canlı sitedeki "/ger"), Open Graph yerel adı,
 * yayın durumu ve sıra. Temel dilin öneki yoktur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('languages', function (Blueprint $table) {
            $table->string('prefix', 20)->nullable()->after('language_code');
            $table->string('locale', 20)->nullable()->after('prefix');
            $table->string('flag', 10)->nullable()->after('title');
            $table->boolean('is_active')->default(true)->after('base');
            $table->unsignedInteger('order')->default(0)->after('is_active');
            $table->unique('language_code');
        });

        DB::table('languages')->whereNull('prefix')->update(['prefix' => DB::raw('language_code')]);
    }

    public function down(): void
    {
        Schema::table('languages', function (Blueprint $table) {
            $table->dropUnique(['language_code']);
            $table->dropColumn(['prefix', 'locale', 'flag', 'is_active', 'order']);
        });
    }
};
