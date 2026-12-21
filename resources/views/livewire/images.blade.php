<div class="col-md-9 pl-0 pt-0">
    <div class="row mb-3 mt-3 media-sticky-top bg-white p-2">
        <div class="col-md-9">
        </div>
        <div class="col-md-3 search-input">
            <input type="text" class="form-control" placeholder="Search" wire:model="search" />
        </div>
    </div>
    <div class="media-preview">
        @if (count($mediaList) >= 1)
            @foreach ($mediaList as $media)
                <img class="media-img-view" src="{{ Storage::url($media['image']) }}" data-id="{{ $media['id'] }}">
            @endforeach
        @endif
        @if ($hasMorePages && empty($isSearched))
            <div class="col-md-12 text-center">
                <button wire:click='loadMedias' class="btn btn-primary">{{ __('admin.LoadMore') }}</button>
            </div>
        @endif
    </div>
</div>
