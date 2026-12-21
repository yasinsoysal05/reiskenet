<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Postslug extends Model
{
    use HasFactory;
    
    public function path() 
    {
        return $this->belongsTo(Path::class, 'slug_id' , 'path_type_id')->where('language_code',$this->lang);
    }
}
