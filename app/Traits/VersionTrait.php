<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

trait VersionTrait
{
    /**
     * Versiyonlar ilişkisi
     */
    public function versions(): HasMany
    {
        $versionModel = $this->getVersionModel();
        $foreignKey = $this->getVersionForeignKey();
        
        return $this->hasMany($versionModel, $foreignKey);
    }

    /**
     * Versiyon modelini al
     */
    protected function getVersionModel(): string
    {
        $modelName = class_basename($this);
        return "App\\Models\\{$modelName}Version";
    }

    /**
     * Versiyon foreign key'ini al
     */
    protected function getVersionForeignKey(): string
    {
        $modelName = strtolower(class_basename($this));
        return $modelName . '_id';
    }

    /**
     * Yeni versiyon oluştur
     */
    public function createVersion(string $description = 'Otomatik yedek'): mixed
    {
        $versionModel = $this->getVersionModel();
        $foreignKey = $this->getVersionForeignKey();

        // Son versiyon numarasını al
        $lastVersion = $this->versions()->max('version_number') ?? 0;
        $newVersionNumber = $lastVersion + 1;

        // Mevcut aktif versiyonu deaktif et
        $this->versions()->where('is_active', true)->update(['is_active' => false]);

        // Meta data'yı hazırla
        $metaData = $this->getMetaDataForVersion();

        // Yeni versiyon oluştur
        $version = new $versionModel([
            $foreignKey => $this->id,
            'version_number' => $newVersionNumber,
            'description' => $description,
            'blocks' => $this->blocks,
            'content' => $this->content,
            'meta_data' => $metaData,
            'is_active' => true,
            'created_by' => auth()->id()
        ]);

        $version->save();

        return $version;
    }

    /**
     * Versiyonu geri yükle
     */
    public function restoreVersion(int $versionId): bool
    {
        $version = $this->versions()->find($versionId);
        
        if (!$version) {
            return false;
        }

        DB::transaction(function () use ($version) {
            // Mevcut aktif versiyonu deaktif et
            $this->versions()->where('is_active', true)->update(['is_active' => false]);

            // Versiyon verilerini geri yükle
            $this->blocks = $version->blocks;
            $this->content = $version->content;
            
            // Meta data'dan alanları geri yükle
            $this->restoreMetaDataFromVersion($version->meta_data);
            
            $this->save();

            // Bu versiyonu aktif et
            $version->update(['is_active' => true]);
        });

        return true;
    }

    /**
     * Versiyon için meta data hazırla
     */
    protected function getMetaDataForVersion(): array
    {
        $metaData = [
            'title' => $this->title ?? null,
            'status' => $this->status ?? null,
            'type' => $this->type ?? null,
            'schema' => $this->schema ?? null,
            'cover_image_id' => $this->cover_image_id ?? null,
            'detail_image_id' => $this->detail_image_id ?? null,
            'banner_image_id' => $this->banner_image_id ?? null,
        ];

        // Model'e özel alanları ekle
        if (method_exists($this, 'getCustomMetaDataForVersion')) {
            $metaData = array_merge($metaData, $this->getCustomMetaDataForVersion());
        }

        return $metaData;
    }

    /**
     * Versiyondan meta data'yı geri yükle
     */
    protected function restoreMetaDataFromVersion(array $metaData): void
    {
        // DİKKAT: Alanları koşulsuz atama. Bu trait dört modelde birden
        // kullanılıyor ve şemaları aynı değil — `products` tablosunda
        // `schema` kolonu yok. Koşulsuz atama yüzünden ürün versiyonu geri
        // yüklenirken "Unknown column 'schema'" hatası alınıyordu.
        $alanlar = ['title', 'status', 'type', 'schema', 'cover_image_id', 'detail_image_id', 'banner_image_id'];

        foreach ($alanlar as $alan) {
            if (! array_key_exists($alan, $metaData)) {
                continue;
            }
            if (! $this->versiyonKolonuVar($alan)) {
                continue;
            }

            $this->{$alan} = $metaData[$alan];
        }

        // Model'e özel alanları geri yükle
        if (method_exists($this, 'restoreCustomMetaDataFromVersion')) {
            $this->restoreCustomMetaDataFromVersion($metaData);
        }
    }

    /** Kolon listesi tablo başına bir kez okunur. */
    protected function versiyonKolonuVar(string $kolon): bool
    {
        static $kolonlar = [];

        $tablo = $this->getTable();

        if (! isset($kolonlar[$tablo])) {
            $kolonlar[$tablo] = \Illuminate\Support\Facades\Schema::getColumnListing($tablo);
        }

        return in_array($kolon, $kolonlar[$tablo], true);
    }

    /**
     * Aktif versiyonu al
     */
    public function getActiveVersion(): mixed
    {
        return $this->versions()->where('is_active', true)->first();
    }

    /**
     * Son versiyonu al
     */
    public function getLatestVersion(): mixed
    {
        return $this->versions()->orderBy('version_number', 'desc')->first();
    }

    /**
     * Versiyon sayısını al
     */
    public function getVersionCount(): int
    {
        return $this->versions()->count();
    }

    /**
     * Model güncellendiğinde otomatik versiyon oluştur
     */
    public static function bootVersionTrait()
    {
        static::updated(function ($model) {
            // Eğer blocks veya content değiştiyse otomatik versiyon oluştur
            if ($model->wasChanged(['blocks', 'content'])) {
                $model->createVersion('Otomatik yedek - ' . now()->format('Y-m-d H:i:s'));
            }
        });
    }
}
