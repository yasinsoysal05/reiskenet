<?php

namespace App\View\Components\Side\Submit;

use Illuminate\View\Component;

class Edit extends Component
{
    public $status;
    public $item;
    public $draftUsingStatus;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($status ,$item, $draftUsingStatus = null)
    {
        $this->status = $status;
        $this->item = $item;
        $this->draftUsingStatus = $draftUsingStatus;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.side.submit.edit');
    }
}
