<?php

namespace App\View\Components\Side\Category;

use Illuminate\View\Component;

class Create extends Component
{
    public $categories;
    public $type;
    
    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($categories, $type)
    {
        $this->categories = $categories;
        $this->type = $type;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.side.category.create');
    }
}
