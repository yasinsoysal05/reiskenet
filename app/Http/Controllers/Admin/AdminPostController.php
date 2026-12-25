<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Redirect;
use App\Services\BlockService;
use App\Support\PostKind;
use App\Traits\SavesContent;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Blog yazıları (/blog/{yazı}; önek Ayarlar › Kalıcı Bağlantılar'dan). Kart görseli `cover_image_id`, yazı sayfasının
 * üst görseli `banner_image_id`, kart etiketi `tag` ("Rehber", "Ürün"…). Gövde blok editöründen gelir. Bkz. App\Support\PostKind.
 */
class AdminPostController extends Controller
{
    use SavesContent;

    /** Bu istekte yönetilen tür (tek tür: blog yazısı). */
    protected function kind(): string
    {
        return PostKind::NEWS;
    }

    /** "Yazı oluşturuldu." gibi bildirim. */
    protected function message(string $action): string
    {
        if ($this->kind() === PostKind::NEWS) {
            return __(['created' => 'admin.PostCreated', 'updated' => 'admin.PostUpdated', 'deleted' => 'admin.PostDeleted'][$action]);
        }

        return PostKind::singular($this->kind()).' '.['created' => 'oluşturuldu.', 'updated' => 'güncellendi.', 'deleted' => 'silindi.'][$action];
    }

    protected function home(): string
    {
        return route(PostKind::routePrefix($this->kind()).'.index');
    }

    /** Başka türdeki yazı bu rotadan açılmaz. */
    protected function ensureKind(Post $post): void
    {
        abort_unless(PostKind::normalize($post->type) === $this->kind(), 404);
    }

    public function index(Request $request)
    {
        $this->authorize('view', Post::class);

        $base = Post::query()
            ->where('type', $this->kind())
            ->where('language_code', $this->contentLanguage());

        // Başka dilde yazılmış yazılar listeye karışmaz; "Yazı dili" süzgecinden açılır.
        $total = (clone $base)->count();
        $other = (clone $base)->inOtherLanguage()->count();
        $written = in_array($request->input('written'), ['other', 'all'], true) ? $request->input('written') : 'own';

        $posts = $base
            ->when($written === 'own', fn ($q) => $q->inOwnLanguage())
            ->when($written === 'other', fn ($q) => $q->inOtherLanguage())
            ->when($request->input('search'), fn ($q, $term) => $q->where('title', 'like', '%'.$term.'%'))
                        ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->with(['postslug', 'user', 'meta'])
            ->orderByDesc('created_at')
            ->paginate(match ($request->input('per_page', '20')) { 'all' => 9999, '100' => 100, '50' => 50, default => 20 })
            ->withQueryString();

        return view('admin.posts.list', [
            'posts' => $posts,
            'kind' => $this->kind(),
            'lang' => $this->contentLanguage(),
            'written' => $written,
            'counts' => ['own' => $total - $other, 'other' => $other, 'all' => $total],
        ]);
    }

    public function create()
    {
        $this->authorize('create', Post::class);

        return view('admin.posts.create', ['kind' => $this->kind()]);
    }

    public function store(Request $request, BlockService $blocks)
    {
        $this->authorize('create', Post::class);
        $this->validatePost($request);

        $post = new Post;
        $this->fill($post, $request, $blocks);
        $post->language_code = $this->contentLanguage();
        $post->type = $this->kind();
        $post->user_id = auth()->id();
        $post->order = 1;
        $post->meta_id = $this->saveMetaFor($post, $request);
        $post->postslug_id = $this->createSlugFor('Postslug', $post, $this->kind(), $request->input('permalink'));
        $post->saveQuietly();
        static::assignToSlug('Postslug', $post->postslug_id, $post->id);
        Redirect::release($post->url());

        return redirect($this->home())->with('success', $this->message('created'));
    }

    public function edit(Post $post)
    {
        $this->authorize('update', $post);
        $this->ensureKind($post);
        $this->rememberContentLanguage($post);

        return view('admin.posts.edit', ['post' => $post, 'kind' => $this->kind()]);
    }

    public function update(Request $request, Post $post, BlockService $blocks)
    {
        $this->authorize('update', $post);
        $this->ensureKind($post);
        $this->validatePost($request);

        $before = $post->status === 'active' && $post->postslug ? $post->url() : null;
        $this->fill($post, $request, $blocks);
        $post->meta_id = $this->saveMetaFor($post, $request);
        $this->changeSlugFor('Postslug', $post, $this->kind(), $post->postslug_id, $request->input('permalink'));
        $post->save();
        if ($before !== null) {
            Redirect::moved($before, $post->unsetRelation('postslug')->url());
        }

        return redirect($this->home())->with('success', $this->message('updated'));
    }

    public function destroy(Post $post)
    {
        $this->authorize('archive', $post);
        $this->ensureKind($post);
        $post->delete();

        return redirect($this->home())->with('success', $this->message('deleted'));
    }

    protected function validatePost(Request $request): void
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string|max:1000',
            'tag' => 'nullable|string|max:60',
            'body_lang' => 'nullable|regex:/^[a-z]{2}$/',
            'status' => 'nullable|in:active,draft',
            'published_at' => 'nullable|date',
            'cover_image_id' => 'nullable|integer',
            'banner_image_id' => 'nullable|integer',
            'permalink' => 'nullable|string|max:255',
        ], [], ['title' => 'Başlık', 'summary' => 'Özet', 'tag' => 'Etiket', 'published_at' => 'Yayın tarihi']);
    }

    protected function fill(Post $post, Request $request, BlockService $blocks): void
    {
        $post->title = $request->input('title');
        $post->summary = $request->input('summary');
        $post->tag = $request->input('tag') ?: null;
        $post->body_lang = $request->input('body_lang') ?: null;
        $post->show_in_list = $request->boolean('show_in_list', true);
        $post->category_id = null; // blog yazıları kategorisizdir (adres: /blog/{yazı})
        $post->status = $request->input('status') ?: ($post->status ?: 'active');
        $post->cover_image_id = $request->input('cover_image_id') ?: null;
        $post->banner_image_id = $request->input('banner_image_id') ?: null;
        $post->schema = $request->input('schema');
        $post->blocks = $blocks->sanitizeForModule($request->input('blocks_json', '[]'), 'posts');
        if ($request->filled('published_at')) {
            $date = Carbon::parse($request->input('published_at'), \App\Support\Site::TIMEZONE)->utc();
            // Google'a bildirilen tarih: yeni yazıda ya da tarih elle değiştirilince (tasarımla gelen yazıların tarihi gerçek değildir).
            if (! $post->created_at || ! $post->created_at->isSameMinute($date)) {
                $post->published_at = $date;
            }
            $post->created_at = $date;
        } elseif (! $post->exists) {
            $post->published_at = now();
        }
    }

    // Versiyon Yönetimi Metodları
    public function createVersion(Request $request, Post $post): \Illuminate\Http\JsonResponse
    {
        $this->authorize('update', $post);

        try {
            $description = $request->input('description', 'Otomatik yedek');
            
            \Log::info('Creating version for post', [
                'post_id' => $post->id,
                'post_title' => $post->title,
                'blocks' => $post->blocks,
                'description' => $description
            ]);

            $version = $post->createVersion($description);

            \Log::info('Version created successfully', [
                'version_id' => $version->id,
                'version_number' => $version->version_number
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Versiyon başarıyla oluşturuldu',
                'version' => $version
            ]);
        } catch (\Exception $e) {
            \Log::error('Error creating version', [
                'post_id' => $post->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => 'Versiyon oluşturulurken hata: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getVersions(Post $post): \Illuminate\Http\JsonResponse
    {
        $this->authorize('update', $post);

        try {
            $versions = $post->versions()->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'versions' => $versions
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Versiyonlar alınırken hata: ' . $e->getMessage()
            ], 500);
        }
    }

    public function restoreVersion(Request $request, Post $post): \Illuminate\Http\JsonResponse
    {
        $this->authorize('update', $post);

        try {
            $versionId = $request->input('version_id');

            if ($post->restoreVersion($versionId)) {
                return response()->json([
                    'success' => true,
                    'message' => 'Versiyon başarıyla geri yüklendi'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => 'Versiyon bulunamadı'
                ], 404);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Versiyon geri yüklenirken hata: ' . $e->getMessage()
            ], 500);
        }
    }

    public function deleteVersion(Request $request, Post $post): \Illuminate\Http\JsonResponse
    {
        $this->authorize('update', $post);

        try {
            $versionId = $request->input('version_id');
            $version = $post->versions()->find($versionId);

            if (!$version) {
                return response()->json([
                    'success' => false,
                    'error' => 'Versiyon bulunamadı'
                ], 404);
            }

            if ($version->is_active) {
                return response()->json([
                    'success' => false,
                    'error' => 'Aktif versiyon silinemez'
                ], 400);
            }

            $version->delete();

            return response()->json([
                'success' => true,
                'message' => 'Versiyon başarıyla silindi'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Versiyon silinirken hata: ' . $e->getMessage()
            ], 500);
        }
    }

    public function compareVersions(Request $request, Post $post): \Illuminate\Http\JsonResponse
    {
        $this->authorize('update', $post);

        try {
            $version1Id = $request->input('version1_id');
            $version2Id = $request->input('version2_id');

            $version1 = $post->versions()->find($version1Id);
            $version2 = $post->versions()->find($version2Id);

            if (!$version1 || !$version2) {
                return response()->json([
                    'success' => false,
                    'error' => 'Versiyon bulunamadı'
                ], 404);
            }

            $comparison = $version1->compareWith($version2);

            return response()->json([
                'success' => true,
                'comparison' => $comparison,
                'version1' => $version1,
                'version2' => $version2
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Versiyon karşılaştırılırken hata: ' . $e->getMessage()
            ], 500);
        }
    }
}