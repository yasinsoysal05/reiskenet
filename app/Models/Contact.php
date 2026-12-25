<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Contact extends Model
{
    use HasFactory;

    public $multiVariable = 'contacts';

    public $singleVariable = 'contact';

    protected $fillable = [
        'form_source',
        'full_name',
        'company',
        'country',
        'language_code',
        'email',
        'phone_number',
        'subject',
        'message',
        'url',
        'ip',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'read_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Başvuru silinince ekleri de silinir (kişisel veri diskte kalmasın).
        static::deleted(function (self $contact) {
            foreach ($contact->attachments() as $file) {
                if (str_starts_with($file['path'], 'form-uploads/')) {
                    \Illuminate\Support\Facades\Storage::disk('local')->delete($file['path']);
                }
            }
        });
    }

    /** Panelde henüz açılmamış başvurular. */
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    /** Panelde "Ek veriler" etiketleri */
    public const META_LABELS = [
        'products' => 'İlgilenilen ürün(ler)',
        'city' => 'Şehir',
        'serial' => 'Makine seri no',
        'kvkk' => 'KVKK onayı',
        'language' => 'Site dili',
        'referrer' => 'Geldiği sayfa',
    ];

    /** Formun geldiği yer (Gelen Formlar listesinde görünen ad). */
    public function getFormSourceLabelAttribute(): string
    {
        return match ((string) $this->form_source) {
            '', 'contact' => 'Bilgi formu',
            'service' => 'Servis talebi',
            default => (string) $this->form_source,
        };
    }

    /** Servis talebindeki dosya ekleri: [alan => [path, name]]. */
    public function attachments(): array
    {
        return array_filter((array) ($this->meta['files'] ?? []), fn ($f) => is_array($f) && ! empty($f['path']));
    }
}
