<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Helpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Media\StoreMediaRequest;
use App\Http\Requests\Media\UpdateMediaRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

use App\Traits\AdminMediaTrait;

use App\Models\Media;
use Illuminate\Support\Facades\Session;

class AdminMediaController extends Controller
{
    use AdminMediaTrait;

    protected $redirectTo = "/admin/medias";

    public function index(Request $request)
    {
        $this->authorize('view', Media::class);

        $medias = Media::when($request->input('search'), function ($query, $title) {
            $query->where('title', 'LIKE', '%' . $title . '%');
        })
            ->orderBy('created_at', 'desc')
            ->paginate(28);

        return view('admin.medias.list')->with('medias', $medias);
    }

    public function store(StoreMediaRequest $request)
    {
        $this->storeMedia($request->file('image'));

        return redirect($this->redirectTo)->with('success', __('admin.MediaCreated'));
    }

    public function storeAjax(Request $request)
    {
        $request->validate(['file' => 'required|file|max:51200|mimes:'.implode(',', \App\Support\MediaProcessor::UPLOAD_TYPES)], [], ['file' => 'Dosya']);

        $media = $this->storeMedia($request->file('file'));

        $media->image = str_replace('public/', '/storage/', $media->image);

        return response()->json([
            'id' => $media->id,
            'media' => $media->image
        ]);
    }

    public function edit($id)
    {
        $media = $this->getMediaInfoGetter($id);

        return view('admin.medias.edit')->with('media', $media);
    }

    public function update(UpdateMediaRequest $request, Media $media)
    {
        $this->authorize('update', $media);
        $media->title = $request->input('title');
        $media->description = $request->input('content');
        $media->caption = $request->input('caption');
        $media->alttext = $request->input('alttext');
        $media->save();

        return redirect($this->redirectTo)->with('success', __('admin.MediaUpdated'));
    }

    public function updateAjax(UpdateMediaRequest $request, $id)
    {
        $media = Media::findOrFail($id);
        $this->authorize('update', $media);

        $media->title = $request->input('title');
        $media->description = $request->input('content');
        $media->caption = $request->input('caption');
        $media->alttext = $request->input('alttext');
        $media->save();
        $media = $media->makeHidden(['user_id']);
        return $media;
    }

    public function deleteAjax(Request $request)
    {
        $media = Media::findOrFail($request->data_id);
        $this->authorize('delete', $media);
        $media->delete();

        if ($media) {
            return true;
        } else {
            return false;
        }
    }

    public function destroy(Media $media)
    {
        $this->authorize('delete', $media);
        $media->delete();
        return redirect($this->redirectTo)->with('success', __('admin.MediaDeleted'));
    }

    private function getMediaInfoGetter($id)
    {
        $media = Media::findOrFail($id);
        $resolvedPath = Helpers::resolveStoragePathForDisk($media->image);
        $pathForSize = $resolvedPath ?? ltrim(preg_replace('#^(?:storage/|public/)+#', '', (string) $media->image), '/');
        $absolutePath = Storage::disk('public')->path($pathForSize);
        $dimensions = @getimagesize($absolutePath);
        if (! $dimensions && strtoupper(substr(PHP_OS, 0, 3)) == "WIN") {
            $dimensions = @getimagesize(public_path(Helpers::safeStorageUrl($media->image) ?? ''));
        }

        if ($dimensions && isset($dimensions['3'], $dimensions['mime'])) {
            preg_match_all('/\"(.*?)\"/', $dimensions['3'], $matches, PREG_OFFSET_CAPTURE);
            $media->width = $matches[1][0][0] ?? null;
            $media->height = $matches[1][1][0] ?? null;
            $media->type = $dimensions['mime'];
        }

        try {
            $sizeBytes = Storage::disk('public')->size($pathForSize);
            if ((strlen((string) $sizeBytes)) <= 6) {
                $media->size = number_format(($sizeBytes * 0.001), 0, '.', ' ') . " KB";
            } else {
                $media->size = number_format(($sizeBytes * 0.000001), 1, '.', ' ') . " MB";
            }
        } catch (\Throwable $e) {
            $media->size = null;
        }

        $media->image = Helpers::safeStorageUrl($media->image);
        $media->name = array_slice(explode('/', $media->image), -1)[0];
        if ($media->user) {
            $media->author = $media->user->user_name;
        } else {
            $media->author = '-';
        }

        $media = $media->only(
            [
                'id',
                'title',
                'caption',
                'alttext',
                'description',
                'image',
                'created_at',
                'width',
                'height',
                'type',
                'size',
                'name',
                'author',
            ]
        );
        return ($media);
    }

    protected function getMediaInfo(Request $request, $id)
    {
        if (!$request->header("x-csrf-token") || $request->header("x-csrf-token") !== Session::token()) {
            abort(403, 'Unauthorized action.');
        }
        // $this->authorize('store', Media::class);
        return ($this->getMediaInfoGetter($id));
    }

    protected function download(Media $media)
    {
        return Storage::download($media->image);
    }

    public function storeAjaxEditor(Request  $request)
    {
        $validator = Validator::make($request->all(), [
            'image-file' => 'required|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ]);
        if ($validator->passes()) {

            $year = date("Y");
            $month = date("m");
            $input = $request->all();

            $_folder = isset($input['folder']) ? $input['folder'] : 'images';
            $folder = $_folder . '/' . $year . '/' . $month . '/';

            $name = md5(time()) . '.' . $request->{'image-file'}->getClientOriginalExtension();
            $uploadedFile = $request->{'image-file'};
            $uploadedFile->storeAs($folder, $name, 'public');


            $image = 'storage/' . $folder . $name;
            $url = url($image);


            return response()->json(['type' => 'OK', 'file' => $image, 'url' => $url]);
        }
        return response()->json(['type' => 'ERR', 'error' => $validator->errors()->all()]);
    }

    /**
     * Yeni Image Modal için Media Listesi
     */
    public function listAjax(Request $request)
    {
        try {
            // Eski resim galerisi yalnızca görselleri listeler (kütüphanede video / PDF de bulunur).
            $query = Media::query()->where(fn ($kind) => $kind->where('mime', 'like', 'image/%')->orWhereNull('mime'));

            // Search functionality
            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('title', 'LIKE', "%{$search}%")
                      ->orWhere('caption', 'LIKE', "%{$search}%")
                      ->orWhere('alttext', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            // Sort functionality
            $sortBy = $request->get('sort', 'created_at_desc');
            switch ($sortBy) {
                case 'created_at_asc':
                    $query->orderBy('created_at', 'asc');
                    break;
                case 'created_at_desc':
                    $query->orderBy('created_at', 'desc');
                    break;
                case 'title_asc':
                    $query->orderBy('title', 'asc');
                    break;
                case 'title_desc':
                    $query->orderBy('title', 'desc');
                    break;
                default:
                    $query->orderBy('created_at', 'desc');
            }

            // Pagination
            $perPage = $request->get('limit', 12);
            $media = $query->paginate($perPage);

            // Transform data for frontend
            $mediaList = $media->getCollection()->map(function($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'caption' => $item->caption,
                    'alttext' => $item->alttext,
                    'description' => $item->description,
                    'image_url' => Helpers::safeStorageUrl($item->image),
                    'image' => $item->image,
                    'created_at' => $item->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $item->updated_at->format('Y-m-d H:i:s'),
                ];
            });

            return response()->json([
                'success' => true,
                'media' => $mediaList,
                'pagination' => [
                    'current_page' => $media->currentPage(),
                    'last_page' => $media->lastPage(),
                    'per_page' => $media->perPage(),
                    'total' => $media->total(),
                    'from' => $media->firstItem(),
                    'to' => $media->lastItem(),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Media listesi yüklenirken hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toplu Silme İşlemi
     */
    public function deleteMultiple(Request $request)
    {
        try {
            $ids = $request->input('ids', []);
            
            if (empty($ids)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silinecek resim seçilmedi'
                ], 400);
            }

            $deletedCount = 0;
            foreach ($ids as $id) {
                $media = Media::find($id);
                if ($media && $request->user()->can('delete', $media)) {
                    // Delete file from storage
                    if (Storage::exists($media->image)) {
                        Storage::delete($media->image);
                    }
                    $media->delete();
                    $deletedCount++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => "{$deletedCount} resim başarıyla silindi",
                'deleted_count' => $deletedCount
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Toplu silme işlemi sırasında hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Tekil Silme İşlemi (AJAX)
     */
    public function deleteAjaxById($id)
    {
        $media = Media::findOrFail($id);
        $this->authorize('delete', $media);

        try {
            // Delete file from storage
            if (Storage::exists($media->image)) {
                Storage::delete($media->image);
            }
            
            $media->delete();

            return response()->json([
                'success' => true,
                'message' => 'Resim başarıyla silindi'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Resim silinirken hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }
}
