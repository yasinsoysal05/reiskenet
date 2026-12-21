<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

use App\Traits\AdminSlugTrait;
use App\Traits\AdminMetaTrait;

use App\Models\Module;
use App\Models\Language;
use App\Models\Category;

class AdminGeneralController extends Controller
{
  use AdminSlugTrait;
  use AdminMetaTrait;

  protected function order(Request $request)
  {
    $type = $request->type;
    $datas = $request->obj;
    $pagination = $request->pagination;
    $this->orderSave($type, $datas, $pagination);
  }

  protected function orderSave($type, $datas, $pagination)
  {
    $i = 1;
    foreach ($datas as $data) {
      $item = $this->getItem($type, $data);
      if ($item && auth()->user()->can('update', $item)) {
        if ($pagination == null || $pagination == 1) {
          $item->order = $i;
        } else {
          $item->order = $i + (12 * ($pagination - 1));
        }
        $item->save();
      }
      $i++;
    }
  }

  protected function getItem($type, $data)
  {
    $model = Module::getModel($type);

    return $model ? $model::find($data) : null;
  }

  protected function multiDelete(Request $request)
  {
    $type = $request->type;
    $idsArr = $request->ids_arr;
    $model = Module::getModel($type);

    if ($idsArr) {
      if ($model) {
        foreach ($idsArr as $id) {
          $data = $model::find($id);
          if ($data) {
            if ($data->singleVariable == 'contact' || $data->singleVariable == 'subscribe' || $data->singleVariable == 'member' || $data->singleVariable == 'file' || $data->singleVariable == 'tab') {
              $this->authorize('delete', $data);
            } else {
              $this->authorize('archive', $data);
            }
            if ($data->route) {
              $data->route->delete();
            }
            if ($data->meta) {
              $data->meta->delete();
            }
            if ($data->document) {
              $data->fileDelete();
            }
            $data->delete();
          }
        }
      }
    }

    return response()->json(['status' => true, 'message' => __('admin.PageListUpdated')]);
  }

  protected function multiStatus(Request $request)
  {
    $type = $request->type;
    $status = $request->status;
    abort_unless(in_array($status, ['active', 'draft'], true), 422);
    $idsArr = $request->ids_arr;
    $model = Module::getModel($type);
    if ($idsArr) {
      if ($model) {
        foreach ($idsArr as $id) {
          $data = $model::find($id);
          if ($data) {
            $this->authorize('update', $data);
            $data->status = $status;
            $data->save();
          }
        }
      }
    }

    return response()->json(['status' => true, 'message' => __('admin.PageListUpdated')]);
  }
}
