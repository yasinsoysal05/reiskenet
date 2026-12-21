<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tab extends Model
{
    use HasFactory;
    public $singleVariable = 'tab';

    public function user() 
    {
        return $this->belongsTo(User::class);
    }

    public function sorting() 
    {
        $items = self::where('type', $this->type)->where('id','<>', $this->id)->orderBy('order')->get();
        if(count($items) >= 1) {
            foreach($items as $item) {
                $item->order = $item->order + 1;
                $item->save();
            }
        }
    }
}
