<?php namespace App\Traits;

use Illuminate\Support\Facades\Storage;

use App\Models\Media;

trait AdminMediaTrait
{
    /** Yüklenen dosya için ASCII, çakışmasız ad üretir ("Çatı Makinesi.JPG" → "cati-makinesi.jpg"). */
    private function mediaToSlug($name)
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        // Dosya, adındaki uzantıyla herkese açık klasöre yazılır: yalnızca medya uzantıları kabul edilir (.php, .html… olmaz).
        abort_unless(in_array($extension, \App\Support\MediaProcessor::UPLOAD_TYPES, true), 422, 'Bu dosya türü yüklenemez.');
        $base = \Illuminate\Support\Str::slug(pathinfo($name, PATHINFO_FILENAME)) ?: 'gorsel';
        $dir = 'public/uploads/'.date('Y').'/'.date('m').'/';

        $candidate = $base.'.'.$extension;
        for ($i = 1; Media::where('image', $dir.$candidate)->exists() || \Illuminate\Support\Facades\Storage::exists($dir.$candidate); $i++) {
            if ($i > 200) {
                abort(403, 'Unauthorized action.');
            }
            $candidate = $base.'-'.$i.'.'.$extension;
        }

        return $candidate;
    }

    // Refactor with image instead of request
    private function storeMedia($image) 
    {
        $media = new Media;
        $media->title = \App\Support\MediaProcessor::titleFrom($image->getClientOriginalName());
        if ($image) {
            $media->image = $image->storeAs('public/uploads/'.date("Y")."/".date("m"), $this->mediaToSlug($image->getClientOriginalName()), ['directory_visibility' => 'public']);
        }
        $media->user_id = auth()->user()->id;
        $media->save();

        // Büyük görseli küçült, yönü düzelt, boyut bilgisini ve editör küçük resmini üret.
        \App\Support\MediaProcessor::process($media);

        return $media;
    }
}