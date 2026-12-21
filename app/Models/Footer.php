<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Footer extends Model
{
    use HasFactory;
    public $singleVariable = 'footer';

    protected $fillable = [
        'name',
        'value',
        'blocks',
        'language_code'
    ];

    protected $casts = [
        'blocks' => 'array'
    ];
}
