<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Allpages extends Model
{
    use HasFactory;

    /** Panel › Ziyaretçi Analitiği › Sayfa Durumları: yayındaki adreslerin son HTTP durum kodları. */
    protected $table = 'all_pages';
}
