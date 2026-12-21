<?php

namespace App\Observers;

use Illuminate\Support\Facades\Notification;
use App\Models\Post;
use App\Models\User;
use App\Events\Activity;
use App\Models\Language;
use App\Traits\AdminMetaTrait;
use App\Traits\AdminSlugTrait;
use App\Notifications\PostCreated;
use Illuminate\Support\Facades\DB;

class PostObserver
{
    use AdminSlugTrait;
    use AdminMetaTrait;

    /**
     * Handle the Post "creating" event.
     *
     * @param  \App\Models\Post  $post
     * @return void
     */
    public function creating(Post $post)
    {
        //This process is done according to whether there is a clone process or not.
        if (!$post->language_code) {
            $post->language_code = Language::getLanguageCode();
            $post->user_id = (int) auth()->id();
            $post->order = 1;
            $post->type = "post";
            $post->status = request()->input('status');
            $post->postslug_id = $this->GetSlug("Postslug", $post, $post->singleVariable);
            $post->meta_id = $this->storeMeta(request());
        }
    }

    /**
     * Handle the Post "created" event.z
     *
     * @param  \App\Models\Post  $post
     * @return void
     */
    public function created(Post $post)
    {
        //This process is done according to whether there is a clone process or not.
        if ($post->language_code == Language::getLanguageCode()) {
            $this->assignToSlug("Postslug", $post->postslug_id, $post->id);

            if (auth()->user()?->role == "editor" || auth()->user()?->role == "manager") {
                try {
                    // Notification::send(User::GetAllAdminUsers(), new PostCreated($post));
                } catch (\Throwable $th) {
                    //throw $th;
                }
            }

            Post::where('language_code', Language::getLanguageCode())
                ->where('id', '<>', $post->id)
                ->update(['order' => DB::raw('`order`+1')]);
        }

        event(new Activity($post, 'created'));
    }

    /**
     * Handle the Post "updated" event.
     *
     * @param  \App\Models\Post  $post
     * @return void
     */
    public function updated(Post $post)
    {
        event(new Activity($post, 'updated'));
    }

    /**
     * Handle the Post "deleted" event.
     *
     * @param  \App\Models\Post  $post
     * @return void
     */
    public function deleted(Post $post)
    {
        // Çöp kutusuna taşımada adres ve SEO kaydı korunur; geri alınınca içerik aynı adreste açılır.
        if (!$post->isForceDeleting()) {
            event(new Activity($post, 'deleted'));

            return;
        }

        if ($post->meta) {
            $post->meta->delete();
        }
        if ($post->postslug) {
            $post->postslug->delete();
        }
    }

    /**
     * Handle the Post "restored" event.
     *
     * @param  \App\Models\Post  $post
     * @return void
     */
    public function restored(Post $post)
    {
        event(new Activity($post, 'restored'));
    }

    /**
     * Handle the Post "force deleted" event.
     *
     * @param  \App\Models\Post  $post
     * @return void
     */
    public function forceDeleted(Post $post)
    {
        event(new Activity($post, 'permanently_deleted'));
    }
}
