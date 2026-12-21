<?php

namespace App\View\Components\Side\Submit;

use Illuminate\View\Component;

class Create extends Component
{
    public $draftUsingStatus;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($draftUsingStatus = null)
    {
        $this->draftUsingStatus = $draftUsingStatus;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.side.submit.create');
    }
}
