<?php

namespace App\View\Components\Modal;

use App\Models\Media;
use Illuminate\View\Component;

class Image extends Component
{
    public $mediaList; 
    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct()
    {
        // Bu bileşenin blade'i (components/modal/image.blade.php) $mediaList'i
        // KULLANMIYOR — görselleri AJAX ile /admin/medias uçlarından çekiyor.
        // Burada tüm medya tablosunu (10.000+ satır, ~2,7 MB) çekmek her
        // düzenleme/oluşturma sayfasına ~70-230 ms ekliyordu. Boş koleksiyon
        // bırakılıyor ki bileşenin genel arayüzü değişmesin.
        $this->mediaList = collect();
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.modal.image');
    }
}
