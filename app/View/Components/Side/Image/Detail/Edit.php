<?php

namespace App\View\Components\Side\Image\Detail;

use Illuminate\View\Component;

class Edit extends Component
{
    public $size;
    public $item;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($size, $item)
    {
        $this->size = $size;
        $this->item = $item;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.side.image.detail.edit');
    }
}
