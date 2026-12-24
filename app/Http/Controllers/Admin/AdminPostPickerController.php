<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Support\Locales;
use App\Support\MediaProcessor;
use App\Support\PostKind;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Blok editöründeki blog yazısı seçicisinin JSON uçları ("Son blog yazıları" bloğu, alan türü `posts`):
 * aranabilir liste (dil + tür + kategori süzgeci, sayfalı) ve seçili kimliklerin özeti (seçim sırası korunur).
 */
class AdminPostPickerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $kind = PostKind::normalize($request->query('kind'));
        $lang = $this->language($request);
        $q = trim((string) $request->query('q', ''));
        $perPage = max(12, min(60, (int) $request->query('per_page', 30)));

        $page = Post::query()
            ->where('type', $kind)
            ->where('language_code', $lang)
            ->inOwnLanguage()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('summary', 'like', $like));
            })
            ->with('postslug')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'data' => $this->summaries($page->getCollection()),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
            'categories' => [], // blog yazılarında kategori yoktur
        ]);
    }

    /** Seçili kimliklerin özeti: gelen sırayla; silinmiş kayıtlar `missing` olarak döner. */
    public function lookup(Request $request): JsonResponse
    {
        $ids = collect((array) $request->input('ids', []))->map(fn ($id) => (int) $id)->filter()->unique()->take(500)->values();
        $posts = Post::query()->whereIn('id', $ids)->with('postslug')->get()->keyBy('id');
        $summaries = collect($this->summaries($posts->values()))->keyBy('id');

        return response()->json([
            'data' => $ids->map(fn ($id) => $summaries[$id] ?? ['id' => $id, 'missing' => true, 'title' => '#'.$id.' (silinmiş)'])->values(),
        ]);
    }

    protected function language(Request $request): string
    {
        $lang = (string) $request->query('lang', '');

        return in_array($lang, Locales::all(), true) ? $lang : Locales::base();
    }

    /** @param  Collection<int, Post>  $posts */
    protected function summaries(Collection $posts): array
    {
        $media = Media::query()->whereIn('id', $posts->pluck('cover_image_id')->filter()->unique())->get()->keyBy('id');

        return $posts->map(fn (Post $post) => [
            'id' => $post->id,
            'title' => (string) $post->title,
            'date' => $post->created_at?->format('d.m.Y'),
            'kind' => $post->type,
            'draft' => $post->status !== 'active',
            'thumb' => ($m = $media->get($post->cover_image_id)) ? MediaProcessor::summary($m)['thumb'] : null,
            'url' => $post->postslug ? url($post->link()) : null,
        ])->values()->all();
    }
}
