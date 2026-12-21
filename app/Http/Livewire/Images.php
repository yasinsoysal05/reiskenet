<?php

namespace App\Http\Livewire;

use App\Models\Media;
use Livewire\Component;
use Illuminate\Support\Collection;

class Images extends Component
{
    public $mediaList;
    public $pageNumber = 1;
    public $hasMorePages;
    public $search;
    protected $queryString = ['search'];
    public $isSearched = false;

    public function mount()
    {
        $this->mediaList = new Collection();
        $this->loadMedias();
    }

    public function loadMedias()
    {
        if($this->isSearched == true) {
            $this->pageNumber = 1;
            $this->mediaList = new Collection();
            $this->isSearched = false;

        }

        $mediaList = Media::orderBy('created_at','desc')->paginate(32, ['*'], 'page', $this->pageNumber);
        $this->pageNumber++;
        $this->hasMorePages = $mediaList->hasMorePages();
        $this->mediaList->push(...$mediaList->items());   
        
    }

    public function render()
    {   
        if(!empty($this->search)) {
            $this->mediaList = Media::where('title', 'like', '%'.$this->search.'%')->orderBy('created_at','desc')->get();
            $this->isSearched = true;
        } else {
            if($this->isSearched == true) {
                
                $this->loadMedias();
            }
        }

        return view('livewire.images');
    }
}
