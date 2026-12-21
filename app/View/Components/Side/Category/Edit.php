<?php

namespace App\View\Components\Side\Category;

use Illuminate\View\Component;

class Edit extends Component
{
    public $categories;
    public $type;
    public $item;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($categories, $type, $item)
    {
        $this->categories = $categories;
        $this->type = $type;
        $this->item = $item;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.side.category.edit');
    }
}
