<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Support\MediaProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Blok editöründeki medya seçicinin JSON uçları: kütüphane listesi / arama, alt metin ve başlık güncelleme,
 * alan değerlerinden (kütüphane kimliği ya da adres) medya bilgisi bulma.
 */
class AdminMediaPickerController extends Controller
{
    /** Alan türü → mime filtresi. */
    protected const KINDS = [
        'image' => ['image/%'],
        'video' => ['video/%'],
        'audio' => ['audio/%'],
        'file' => ['application/pdf'],
    ];

    public function index(Request $request): JsonResponse
    {
        $kind = array_key_exists($request->query('kind'), self::KINDS) ? $request->query('kind') : 'image';
        $perPage = max(12, min(60, (int) $request->query('per_page', 36)));
        $q = trim((string) $request->query('q', ''));

        $query = Media::query()->where(function ($query) use ($kind) {
            foreach (self::KINDS[$kind] as $i => $like) {
                $query->{$i ? 'orWhere' : 'where'}('mime', 'like', $like);
            }
            // Boyut bilgisi henüz doldurulmamış eski kayıtlar görseldir.
            if ($kind === 'image') {
                $query->orWhereNull('mime');
            }
        });

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('alttext', 'like', $like)->orWhere('caption', 'like', $like)->orWhere('image', 'like', $like));
        }

        match ($request->query('sort')) {
            'old' => $query->orderBy('created_at')->orderBy('id'),
            'name' => $query->orderBy('title'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $page = $query->paginate($perPage);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Media $media) => MediaProcessor::summary($media))->values(),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ]);
    }

    /** Başlık, alt metin ve alt yazıyı günceller (kütüphane düzeyinde: görsel her kullanıldığı yerde aynı alt metni taşır). */
    public function update(Request $request, Media $media): JsonResponse
    {
        $data = $request->validate([
            'title' => 'sometimes|nullable|string|max:190',
            'alt' => 'sometimes|nullable|string|max:300',
            'caption' => 'sometimes|nullable|string|max:300',
        ]);

        if (array_key_exists('title', $data)) {
            $media->title = (string) $data['title'];
        }
        if (array_key_exists('alt', $data)) {
            $media->alttext = (string) $data['alt'];
        }
        if (array_key_exists('caption', $data)) {
            $media->caption = (string) $data['caption'];
        }
        $media->save();
        \App\Support\Site::forgetMediaMeta();

        return response()->json(MediaProcessor::summary($media));
    }

    /** Alanlarda saklanan kimlikleri ve adresleri ("/storage/uploads/…") kütüphane kayıtlarıyla eşler: { değer: özet }. */
    public function lookup(Request $request): JsonResponse
    {
        $urls = array_slice(array_filter((array) $request->input('urls', []), 'is_string'), 0, 200);
        $ids = array_filter($urls, 'ctype_digit');
        $byPath = [];
        foreach (array_diff($urls, $ids) as $url) {
            $byPath['public/'.MediaProcessor::relative($url)][] = $url;
        }

        $out = $ids ? Media::query()->whereIn('id', $ids)->get()->mapWithKeys(fn (Media $media) => [$media->id => MediaProcessor::summary($media)])->all() : [];
        if ($byPath) {
            Media::query()->whereIn('image', array_keys($byPath))->get()->each(function (Media $media) use ($byPath, &$out) {
                foreach ($byPath[$media->image] ?? [] as $url) {
                    $out[$url] = MediaProcessor::summary($media);
                }
            });
        }

        return response()->json((object) $out);
    }
}
