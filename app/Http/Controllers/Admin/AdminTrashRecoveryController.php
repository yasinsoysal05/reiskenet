<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Session;

use App\Models\Page; 
use App\Models\Module; 
use App\Models\Meta; 
use App\Models\Route; 
use App\Models\Language;
use App\Models\Tab;
use App\Models\Trash; 

use App\Traits\AdminSlugTrait;

class AdminTrashRecoveryController extends Controller
{
    protected $redirectTo = "/admin/trashs";

    use AdminSlugTrait;

    public function index()
    {
        $this->authorize('view', Trash::class);

        $language_code = \App\Support\Locales::admin();

        $pages = Page::where('language_code',$language_code)->onlyTrashed()->get();
        // Yalnızca çöp kutusu destekleyen (SoftDeletes) içerik modülleri
        $trash_modules = Module::where('trash',true)->where('status','active')->get()
            ->filter(fn ($module) => ($model = Module::getModel($module->type))
                && in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($model), true))
            ->values();

        return view('admin.trash.list')
            ->with('trash_modules', $trash_modules)
            ->with('pages', $pages);
    }

    public function recover($type, $id) 
    {
        $module = Module::getModel($type);
        $data = $module->onlyTrashed()->findOrFail($id);

        $this->authorize('restore', $data);   

        // if($data->route_id) {
        //     $route = Route::onlyTrashed()->findOrFail($data->route_id);
        //     $route->restore();
        // }

        // Meta kaydı silinmede korunuyor; eski kayıtlarda çöpe gitmişse geri alınır.
        if($data->meta_id && $data->meta_id > 0) {
            Meta::onlyTrashed()->find($data->meta_id)?->restore();
        }

        $data->restore();

        Session::flash('type', $type);

        return redirect($this->redirectTo)->with('success', __('admin.ItemRecovered'));
    }

    public function delete($type, $id)
    {
        $module = Module::getModel($type);
        $data = $module->onlyTrashed()->findOrFail($id);
        
        $this->authorize('forceDelete', $data);
        
        if ($data->trashed()) {
     
            if($data->singleVariable == 'page' || $data->singleVariable == 'category' || $data->singleVariable == 'product') {
                $tabs = Tab::where('type', $data->singleVariable)->where('item_id', $data->id)->get()->pluck('id');
                $data->tabs()->find($tabs)->each(function ($tab, $key) {
                    $tab->delete();
                });
            }
 
            if($data->singleVariable && $data->singleVariable == 'product') {
                if($data->pictures) {
                    $data->pictures()->find($data->pictures->pluck('id'))->each(function ($tab, $key) {
                        $tab->delete();
                    });
                }
            }
        }
        $data->forceDelete();

        Session::flash('type', $type);

        return redirect($this->redirectTo)->with('success', __('admin.ItemDeleted'));
    }
}
