<?php

namespace App\Observers;

use Illuminate\Support\Facades\Notification;
use App\Models\Page;
use App\Models\User;
use App\Events\Activity;
use App\Models\Language;
use App\Traits\AdminMetaTrait;
use App\Traits\AdminSlugTrait;
use App\Notifications\PageCreated;
use Illuminate\Support\Facades\DB;

class PageObserver
{

    use AdminSlugTrait;
    use AdminMetaTrait;

    /**
     * Handle the Page "created" event.
     *
     * @param  \App\Models\Page  $page
     * @return void
     */
    public function creating(Page $page)
    {
        //This process is done according to whether there is a clone process or not.
        if (!$page->language_code) {
            $page->language_code = Language::getLanguageCode();
            $page->user_id = (int) auth()->id();
            $page->order = 1;
            $page->status = request()->input('status') ? request()->input('status') : "draft";
            $page->pageslug_id = $this->GetSlug("Pageslug", $page, $page->singleVariable);
            $page->meta_id = $this->storeMeta(request());
        }
    }

    /**
     * Handle the Page "created" event.
     *
     * @param  \App\Models\Page  $page
     * @return void
     */
    public function created(Page $page)
    {
        //This process is done according to whether there is a clone process or not.
        if ($page->language_code == Language::getLanguageCode()) {
            $this->assignToSlug("Pageslug", $page->pageslug_id, $page->id);

            if (auth()->user()?->role == "editor" || auth()->user()?->role == "manager") {
                try {
                    // Notification::send(User::getAllAdminUsers(), new PageCreated($page));
                } catch (\Throwable $th) {
                    //throw $th;
                }
            }

            Page::where('language_code', Language::getLanguageCode())
                ->where('id', '<>', $page->id)
                ->update(['order' => DB::raw('`order`+1')]);
        }

        event(new Activity($page, 'created'));

    }

    /**
     * Handle the Page "updated" event.
     *
     * @param  \App\Models\Page  $page
     * @return void
     */
    public function updated(Page $page)
    {
        event(new Activity($page, 'updated'));

    }

    /**
     * Handle the Page "deleted" event.
     *
     * @param  \App\Models\Page  $page
     * @return void
     */
    public function deleted(Page $page)
    {
        // Çöp kutusuna taşımada adres ve SEO kaydı korunur; geri alınınca içerik aynı adreste açılır.
        if (! $page->isForceDeleting()) {
            return;
        }

        if ($page->meta) {
            $page->meta->delete();
        }
        if ($page->pageslug) {
            $page->pageslug->delete();
        }

    }

    /**
     * Handle the Page "restored" event.
     *
     * @param  \App\Models\Page  $page
     * @return void
     */
    public function restored(Page $page)
    {
        event(new Activity($page, 'restored'));
    }

    /**
     * Handle the Page "force deleted" event.
     *
     * @param  \App\Models\Page  $page
     * @return void
     */
    public function forceDeleted(Page $page)
    {
        event(new Activity($page, 'permanently_deleted'));
    }

}
