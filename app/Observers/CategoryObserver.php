<?php

namespace App\Observers;

use App\Events\Activity;
use App\Models\Category;
use App\Models\Language;
use App\Traits\AdminMetaTrait;
use App\Traits\AdminSlugTrait;
use Illuminate\Support\Facades\DB;

class CategoryObserver
{
    use AdminSlugTrait;
    use AdminMetaTrait;

    /**
     * Handle the Category "creating" event.
     *
     * @param  \App\Models\Category  $category
     * @return void
     */
    public function creating(Category $category)
    {
        //This process is done according to whether there is a clone process or not.
        if (!$category->language_code) {
            $category->language_code = Language::getLanguageCode();
            $category->user_id = (int) auth()->id();
            $category->order = 1;
            $category->status = request()->input('status') ? request()->input('status') : "draft";
            $category->categoryslug_id = $this->GetSlug("Categoryslug", $category, $category->type);
            $category->meta_id = $this->storeMeta(request());
        }
    }

    /**
     * Handle the Category "created" event.
     *
     * @param  \App\Models\Category  $category
     * @return void
     */
    public function created(Category $category)
    {
        //This process is done according to whether there is a clone process or not.
        if ($category->language_code == Language::getLanguageCode()) {
            $this->assignToSlug("Categoryslug", $category->categoryslug_id, $category->id);
            if ($category->parent) {
                Category::where('language_code', Language::getLanguageCode())
                    ->where('parent_id', $category->parent_id)
                    ->where('type', $category->type)
                    ->where('id', '<>', $category->id)
                    ->update(['order' => DB::raw('`order`+1')]);
            } else {
                Category::where('language_code', Language::getLanguageCode())
                    ->where('type', $category->type)
                    ->where('id', '<>', $category->id)
                    ->update(['order' => DB::raw('`order`+1')]);
            }
        }

        event(new Activity($category, 'created'));
    }

    /**
     * Handle the Category "updated" event.
     *
     * @param  \App\Models\Category  $category
     * @return void
     */
    public function updated(Category $category)
    {
        event(new Activity($category, 'updated'));
    }

    /**
     * Handle the Category "deleted" event.
     *
     * @param  \App\Models\Category  $category
     * @return void
     */
    public function deleted(Category $category)
    {
        // Çöp kutusuna taşımada adres ve SEO kaydı korunur; geri alınınca içerik aynı adreste açılır.
        if (!$category->isForceDeleting()) {
            event(new Activity($category, 'deleted'));

            return;
        }

        if ($category->meta) {
            $category->meta->delete();
        }
        if ($category->categoryslug) {
            $category->categoryslug->delete();
        }
    }

    /**
     * Handle the Category "restored" event.
     *
     * @param  \App\Models\Category  $category
     * @return void
     */
    public function restored(Category $category)
    {
        event(new Activity($category, 'restored'));
    }

    /**
     * Handle the Category "force deleted" event.
     *
     * @param  \App\Models\Category  $category
     * @return void
     */
    public function forceDeleted(Category $category)
    {
        event(new Activity($category, 'permanently_deleted'));
    }
}
