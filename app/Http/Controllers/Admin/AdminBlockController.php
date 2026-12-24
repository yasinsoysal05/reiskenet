<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\App\SiteController;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\BlockService;
use App\Support\Locales;
use App\Support\MediaProcessor;
use App\Traits\AdminMediaTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Blok editörünün yardımcı uçları: dosya yükleme ve kaydetmeden önizleme.
 */
class AdminBlockController extends Controller
{
    use AdminMediaTrait;

    /**
     * Görsel, video (mp4/webm), ses (mp3/m4a/ogg) veya PDF yükler. Hepsi medya kütüphanesine eklenir;
     * görseller küçültülür, yönü düzeltilir ve editör için küçük resmi üretilir. Yanıt: kütüphane kaydı özeti.
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:51200|mimes:jpg,jpeg,png,webp,gif,svg,mp4,webm,pdf,mp3,m4a,ogg,wav',
        ], [], ['file' => 'Dosya']);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true)) {
            $media = $this->storeMedia($file);
        } else {
            $media = new Media;
            $media->title = MediaProcessor::titleFrom($file->getClientOriginalName());
            $media->image = $file->storeAs('public/uploads/'.date('Y/m'), $this->mediaToSlug($file->getClientOriginalName()), ['directory_visibility' => 'public']);
            $media->mime = $file->getMimeType();
            $media->size = $file->getSize();
            $media->user_id = auth()->id();
            $media->save();
        }

        return response()->json(MediaProcessor::summary($media->refresh()) + ['media_id' => $media->id]);
    }

    /**
     * Kaydedilmemiş içeriği sitenin kendi şablonuyla gösterir (editördeki "Önizle" penceresi).
     * Editör, düzenleme formunun tüm alanlarını + blokları gönderir; kayıt yapılmaz.
     */
    public function preview(Request $request, BlockService $blocks)
    {
        $module = (string) $request->input('module', 'pages');
        $id = (int) $request->input('id', 0);
        $json = $request->input('blocks_json', '[]');
        $site = app(SiteController::class);
        app()->instance('blocks.preview', true);

        // Önizleme içeriğin dilinde çizilir (kayıtlıysa kaydın dili, yeni içerikte paneldeki içerik dili).
        $class = ['posts' => Post::class, 'pages' => Page::class, 'products' => Product::class, 'product_categories' => ProductCategory::class][$module] ?? Page::class;
        $lang = ($id ? $class::query()->whereKey($id)->value('language_code') : null) ?: Locales::admin();
        Locales::activate($lang);
        $model = $id ? $class::findOrFail($id) : (new $class)->forceFill(['language_code' => $lang]);
        $model->blocks = $blocks->sanitizeForModule($json, $module);
        foreach (['title', 'short_title', 'summary', 'eyebrow'] as $field) {
            if ($request->filled($field)) {
                $model->setAttribute($field, $request->input($field));
            }
        }

        $response = match ($module) {
            'posts' => $site->post($model->forceFill(['created_at' => $model->created_at ?? now()])),
            'products' => $site->product($model),
            'product_categories' => $site->category($model),
            default => $site->page($model->forceFill(['type' => $model->type ?: ($request->input('page_type') ?: 'page')]), $model->type === 'home'),
        };

        return $response->header('X-Robots-Tag', 'noindex');
    }
}
