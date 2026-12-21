<?php

namespace App\Traits;

use App\Models\Meta;

trait AdminMetaTrait
{
    private function storeMeta($request)
    {
        $meta = new Meta;
        if (!empty($request->input('meta_title')) || !empty($request->input('meta_keywords')) || !empty($request->input('meta_description'))) {
            $meta->title = $request->input('meta_title');
            $meta->description = $request->input('meta_description');
            $meta->keywords = $request->input('meta_keywords');
            $meta->user_id = auth()->id() ?? 0;
            $meta->save();
        } else {
            $meta->id = 0;
        }

        return ($meta->id);
    }

    private function updateMeta($item, $request)
    {
        if (!empty($item->meta_id) || !empty($request->input('meta_title')) || !empty($request->input('meta_keywords')) || !empty($request->input('meta_description'))) {
            // Silinmiş bir meta kaydına bağlıysa yenisi oluşturulur.
            $meta = !empty($item->meta_id) ? (Meta::find($item->meta_id) ?? new Meta) : new Meta;

            $meta->title = $request->input('meta_title');
            $meta->description = $request->input('meta_description');
            $meta->keywords = $request->input('meta_keywords');
            $meta->user_id = auth()->id() ?? 0;
            $meta->save();

            if (!empty($item->meta_id) && empty($meta->title) && empty($meta->description) && empty($meta->keywords)) {
                $meta->delete();
                $meta->id = 0;
            }
            return ($meta->id);
        }
        return (0);
    }
}
